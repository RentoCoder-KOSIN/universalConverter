<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FileInspectorController extends Controller
{
    public function inspect(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:'.config('converter.max_upload_kb')],
        ]);
        $file = $validated['file'];
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        $analysis = [
            'name' => $file->getClientOriginalName(),
            'extension' => $extension ?: 'なし',
            'mime' => $mime,
            'size' => $file->getSize(),
            'size_label' => $this->formatSize((int) $file->getSize()),
            'sha256' => hash_file('sha256', $path),
            'details' => [],
            'warnings' => [],
        ];
        $expectedMime = [
            'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp', 'gif' => 'image/gif', 'bmp' => 'image/bmp',
            'pdf' => 'application/pdf', 'json' => 'application/json', 'xml' => 'application/xml',
            'zip' => 'application/zip',
        ][$extension] ?? null;
        $formatMismatch = $expectedMime !== null && $mime !== $expectedMime && ! ($extension === 'xml' && $mime === 'text/xml');
        if ($formatMismatch) {
            $analysis['warnings'][] = '拡張子から予想した形式とファイル内容の MIME Type が異なります。変換候補を出す前に内容を確認してください。';
        }

        if (str_starts_with($mime, 'image/')) {
            $dimensions = @getimagesize($path);
            if (is_array($dimensions)) {
                $analysis['details'] = ['width' => $dimensions[0], 'height' => $dimensions[1], 'resolution' => $dimensions[0].' × '.$dimensions[1].' px'];
            }
        } elseif ($mime === 'application/json' || $extension === 'json') {
            $decoded = json_decode(file_get_contents($path) ?: '', true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $analysis['details'] = ['json_valid' => true, 'root_type' => get_debug_type($decoded), 'top_level_items' => is_array($decoded) ? count($decoded) : 0, 'keys' => is_array($decoded) && ! array_is_list($decoded) ? array_slice(array_keys($decoded), 0, 30) : [], 'structure' => $this->jsonStructure($decoded)];
            } else {
                $analysis['details'] = ['json_valid' => false, 'error' => json_last_error_msg()];
                $analysis['warnings'][] = 'JSON として読み込めません。変換前に構文を確認してください。';
            }
        } elseif ($extension === 'csv' || str_contains($mime, 'csv')) {
            $handle = fopen($path, 'rb');
            $headers = $handle !== false ? fgetcsv($handle, separator: ',', enclosure: '"', escape: '') : false;
            $firstRow = $handle !== false ? fgetcsv($handle, separator: ',', enclosure: '"', escape: '') : false;
            if ($handle !== false) {
                fclose($handle);
            }
            $analysis['details'] = ['columns' => is_array($headers) ? count($headers) : 0, 'headers' => is_array($headers) ? array_slice($headers, 0, 30) : [], 'sample_types' => is_array($firstRow) ? array_map(fn ($value) => $this->guessType((string) $value), $firstRow) : []];
        }

        if (str_starts_with($mime, 'text/') || in_array($extension, ['json', 'yaml', 'yml', 'toml', 'csv', 'txt', 'xml'], true)) {
            $contents = file_get_contents($path, false, null, 0, 65536) ?: '';
            $analysis['encoding'] = mb_detect_encoding($contents, ['UTF-8', 'UTF-16', 'SJIS-win', 'EUC-JP', 'ASCII'], true) ?: '判定できません';
        }

        $analysis['detected_format'] = $this->detectFormat($mime, $extension);
        $analysis['recommendations'] = collect(config('converter.operations'))
            ->when($formatMismatch, fn ($operations) => $operations->take(0))
            ->filter(fn (array $operation) => in_array($extension, $operation['input_extensions'] ?? [], true)
                && $file->getSize() <= ($operation['max_upload_kb'] ?? config('converter.max_upload_kb')) * 1024)
            ->map(fn (array $operation, string $key) => ['key' => $key, 'label' => $operation['label'], 'output' => $operation['output_extension'] ?? $extension, 'recommended' => in_array($key, ['image_compress_webp', 'json_format', 'csv_to_json'], true)])
            ->values()->all();

        return response()->json($analysis);
    }

    private function detectFormat(string $mime, string $extension): string
    {
        $known = ['image/jpeg' => 'JPEG 画像', 'image/png' => 'PNG 画像', 'image/webp' => 'WebP 画像', 'application/pdf' => 'PDF 文書', 'application/json' => 'JSON データ', 'text/csv' => 'CSV データ', 'application/zip' => 'ZIP アーカイブ', 'audio/mpeg' => 'MP3 音声', 'video/mp4' => 'MP4 動画'];

        return $known[$mime] ?? ($extension !== '' ? strtoupper($extension).'（MIME: '.$mime.'）' : '不明（MIME: '.$mime.'）');
    }

    private function guessType(string $value): string
    {
        if ($value === '') {
            return '空';
        }
        if (filter_var($value, FILTER_VALIDATE_INT) !== false) {
            return '整数';
        }
        if (is_numeric($value)) {
            return '数値';
        }
        if (in_array(strtolower($value), ['true', 'false'], true)) {
            return '真偽値';
        }

        return '文字列';
    }

    private function jsonStructure(mixed $value, int $depth = 0): mixed
    {
        if ($depth >= 5) {
            return '…';
        }
        if (! is_array($value)) {
            return get_debug_type($value);
        }
        if (array_is_list($value)) {
            return ['array' => count($value), 'item' => isset($value[0]) ? $this->jsonStructure($value[0], $depth + 1) : 'empty'];
        }

        $structure = [];
        foreach (array_slice($value, 0, 30, true) as $key => $item) {
            $structure[(string) $key] = $this->jsonStructure($item, $depth + 1);
        }

        return $structure;
    }

    private function formatSize(int $bytes): string
    {
        return $bytes >= 1048576 ? number_format($bytes / 1048576, 1).' MB' : max(1, (int) ceil($bytes / 1024)).' KB';
    }
}
