<?php

namespace App\Http\Controllers;

use App\Exceptions\ConversionException;
use App\Services\ConversionLimiter;
use App\Services\PythonConverter;
use App\Services\WorkspaceCleaner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BatchConversionController extends Controller
{
    public function convert(Request $request, PythonConverter $converter, ConversionLimiter $limiter, WorkspaceCleaner $cleaner)
    {
        $operations = config('converter.operations');
        $validated = $request->validate([
            'operation' => ['required', 'string', 'in:'.implode(',', array_keys($operations))],
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['required', 'file'],
        ], [
            'operation.in' => '未対応の変換形式です。',
            'files.required' => '変換するファイルを選んでください。',
            'files.max' => '一括変換は 10 ファイルまでです。',
        ]);

        $operationName = $validated['operation'];
        $operation = $operations[$operationName];
        abort_if(($operation['input_mode'] ?? null) === 'text', 422, '一括変換ではファイル入力の変換を選んでください。');
        $request->validate([
            'files.*' => ['required', 'file', 'max:'.($operation['max_upload_kb'] ?? config('converter.max_upload_kb'))],
        ], [
            'files.*.max' => 'ファイルサイズがこの変換の上限を超えています。',
        ]);
        $files = $validated['files'];
        foreach ($files as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            if (! in_array($extension, $operation['input_extensions'], true)) {
                throw ValidationException::withMessages(['files' => '選択した変換に対応しないファイル形式が含まれています。']);
            }
        }

        abort_unless(class_exists(\ZipArchive::class), 503, 'ZIP 作成機能が利用できません。');
        $workDir = $cleaner->root().'/'.Str::uuid();
        File::makeDirectory($workDir, 0700, true);
        $zipPath = $workDir.'/converted.zip';
        $zip = new \ZipArchive;
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            File::deleteDirectory($workDir);
            abort(500, 'ZIP を作成できませんでした。');
        }

        $history = [];
        $zipNames = [];
        try {
            foreach ($files as $index => $file) {
                $sourceExtension = strtolower($file->getClientOriginalExtension());
                $outputExtension = $operation['output_extension'] ?? $sourceExtension;
                $inputPath = $workDir.'/input-'.$index.'.'.$sourceExtension;
                $outputPath = $workDir.'/output-'.$index.'.'.$outputExtension;
                $file->move($workDir, basename($inputPath));
                $limiter->run(fn () => $converter->convert($operationName, $inputPath, $outputPath), $converter->timeoutFor($operationName));

                $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $baseName = trim(preg_replace('/[^\pL\pN._-]+/u', '_', $baseName) ?? 'converted', '._-');
                $baseName = $baseName !== '' ? $baseName : 'converted';
                $zipName = $baseName.'.'.$outputExtension;
                $duplicate = 2;
                while (in_array($zipName, $zipNames, true)) {
                    $zipName = $baseName.'-'.$duplicate.'.'.$outputExtension;
                    $duplicate++;
                }
                $zipNames[] = $zipName;
                if (! $zip->addFile($outputPath, $zipName)) {
                    throw new ConversionException('ZIP に変換結果を追加できませんでした。');
                }
                $history[] = ['name' => $file->getClientOriginalName(), 'output' => $zipName, 'operation' => $operation['label'], 'at' => now()->toIso8601String()];
            }
            $zip->close();
        } catch (ConversionException $exception) {
            $zip->close();
            File::deleteDirectory($workDir);

            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (\Throwable $exception) {
            $zip->close();
            File::deleteDirectory($workDir);
            throw $exception;
        }

        $request->session()->put('converter.history', array_slice(array_merge($history, $request->session()->get('converter.history', [])), 0, 20));

        return response()->streamDownload(function () use ($zipPath, $workDir): void {
            try {
                readfile($zipPath);
            } finally {
                File::deleteDirectory($workDir);
            }
        }, 'converted-files.zip', ['Content-Type' => 'application/zip']);
    }
}
