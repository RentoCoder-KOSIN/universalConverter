@extends('layouts.app')

@section('title', '変換する | Universal Converter')

@section('content')
    @php
        $groups = collect($operations)->groupBy('group', preserveKeys: true);
        $notes = config('converter.group_notes', []);
        $icons = config('converter.group_icons', []);
        $fallbackIcon = 'M6 3h8l4 4v14H6z M14 3v4h4 M9 13h6 M9 17h4';

        // 選択中の変換。入力エラーで戻ってきたときは、直前の選択を保つ。
        $selectedKey = old('operation');
        if (! is_string($selectedKey) || ! array_key_exists($selectedKey, $operations)) {
            $selectedKey = array_key_first($operations);
        }
        $selected = $operations[$selectedKey];
        $selectedLimitKb = $selected['max_upload_kb'] ?? $maxUploadKb;
        $idleText = $errors->any() ? 'ファイルを選び直してください' : 'ファイルを待っています';
    @endphp

    <div class="page-head">
        <h1 class="page-title">ファイルを変換する</h1>
        <p class="page-lead">種類と変換を選んで、ファイルを入れるだけ。結果はそのままダウンロードされます。</p>
    </div>

    <form id="converter-form" class="bench" method="POST" action="{{ route('converter.convert', [], false) }}" enctype="multipart/form-data">
        @csrf

        <div class="flow">
        <nav class="rail" id="rail" aria-label="変換の種類">
            <h2 class="step-title"><span class="step-no" aria-hidden="true">1</span>種類を選ぶ</h2>
            <ul class="rail-list" role="tablist" id="rail-list"></ul>
        </nav>

        <div>
            <h2 class="step-title"><span class="step-no" aria-hidden="true">2</span>変換を選ぶ</h2>
            <div class="choices-panel">
                @foreach ($groups as $group => $items)
                    @php
                        $groupId = 'group-'.$loop->iteration;
                        $isTextGroup = $items->every(fn ($o) => ($o['input_mode'] ?? null) === 'text');
                        $groupLimitKb = $items->max(fn ($o) => $o['max_upload_kb'] ?? $maxUploadKb);
                        $tone = ($loop->iteration - 1) % 6 + 1;
                    @endphp
                    <section class="group" id="{{ $groupId }}" data-group="{{ $group }}" data-tone="{{ $tone }}" aria-labelledby="{{ $groupId }}-name">
                        <div class="group-head">
                            <span class="icon-bubble" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="{{ $icons[$group] ?? $fallbackIcon }}"/></svg></span>
                            <h3 class="group-name" id="{{ $groupId }}-name">{{ $group }}</h3>
                            <span class="pill group-limit">{{ $isTextGroup ? '2,000 文字まで' : '上限 '.number_format($groupLimitKb / 1024, 0).' MB' }}</span>
                        </div>
                        @if (isset($notes[$group]))
                            <p class="group-note">{{ $notes[$group] }}</p>
                        @endif
                        <div class="choices" role="radiogroup" aria-labelledby="{{ $groupId }}-name">
                            @foreach ($items as $key => $operation)
                                <label class="choice">
                                    <input type="radio" name="operation" value="{{ $key }}"
                                           data-label="{{ $operation['label'] }}"
                                           data-accept="{{ implode(',', array_map(fn ($e) => '.'.$e, $operation['input_extensions'])) }}"
                                           data-in="{{ implode(',', $operation['input_extensions']) }}"
                                           data-out="{{ $operation['output_extension'] ?? '' }}"
                                           data-needs-page="{{ $key === 'pdf_page_to_png' ? 'true' : 'false' }}"
                                           data-needs-background="{{ $key === 'image_remove_background' ? 'true' : 'false' }}"
                                           data-input-mode="{{ $operation['input_mode'] ?? 'file' }}"
                                           data-limit-kb="{{ $operation['max_upload_kb'] ?? $maxUploadKb }}"
                                           @checked($key === $selectedKey)
                                           required>
                                    <span class="choice-face">
                                        <span class="choice-name">{{ $operation['label'] }}</span>
                                        <span class="choice-out">{{ $operation['output_extension'] ? '.'.$operation['output_extension'] : '同じ形式' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
        </div>

        <div class="station">
            <div class="station-head">
                <h2 class="step-title"><span class="step-no" aria-hidden="true">3</span>ファイル</h2>
                <div class="state-pill" id="state" role="status">
                    <span class="lamp" aria-hidden="true"></span>
                    <span id="state-text" data-idle="{{ $idleText }}">{{ $idleText }}</span>
                </div>
            </div>

            <div class="readout" aria-live="polite">
                <div class="readout-name" id="readout-name">{{ $selected['label'] }}</div>
                <div class="readout-line">
                    <div class="readout-in" id="readout-in">
                        @foreach ($selected['input_extensions'] as $extension)
                            <span>.{{ $extension }}</span>
                        @endforeach
                    </div>
                    <div class="readout-arrow" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></div>
                    @if ($selected['output_extension'])
                        <div class="readout-out" id="readout-out">.{{ $selected['output_extension'] }}</div>
                    @else
                        <div class="readout-out is-text" id="readout-out">入力と同じ形式</div>
                    @endif
                </div>
            </div>

            <div id="upload-section">
                <div class="dropzone" id="dropzone">
                    <input id="file" type="file" name="file" required aria-label="変換するファイル" aria-describedby="file-hint">
                    <span class="dropzone-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg></span>
                    <span class="dropzone-main" id="dropzone-main">ファイルを選ぶか、ここへドロップ</span>
                    <span class="dropzone-sub" id="dropzone-sub">上限 {{ number_format($selectedLimitKb / 1024, 0) }} MB</span>
                </div>
                <p class="hint" id="file-hint"></p>
            </div>

            <div id="text-input-section" class="page-options" hidden>
                <label for="text">QR コードにする文字・URL</label>
                <textarea id="text" name="text" rows="4" maxlength="2000" placeholder="https://example.com"></textarea>
                <p class="hint">最大 2,000 文字。入力した内容は変換後に保存されません。</p>
            </div>

            <div id="page-options" class="page-options" @if ($selectedKey !== 'pdf_page_to_png') hidden @endif>
                <label for="page">PNG にするページ番号</label>
                <input id="page" name="page" type="number" min="1" max="50" value="{{ old('page', 1) }}"
                       @if ($selectedKey === 'pdf_page_to_png') required @endif>
                <p class="hint">1〜50 の整数を指定してください。PDF のページ数を超える番号は指定できません。</p>
            </div>

            <div id="background-options" class="page-options" @if ($selectedKey !== 'image_remove_background') hidden @endif>
                <label for="background-tolerance">背景色の許容範囲 <output id="background-tolerance-value">32</output></label>
                <input id="background-tolerance" name="tolerance" type="range" min="0" max="100" value="32">
                <p class="hint">画像の四隅から背景色を推定します。単色やシンプルな背景に適しています。範囲を上げると、似た色も透明になります。</p>
            </div>

            @if ($errors->any())
                <div class="alert" role="alert">
                    <strong>変換できませんでした</strong>
                    @foreach ($errors->all() as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <button id="submit" class="button" type="submit">変換してダウンロード</button>
            <div class="working-bar" aria-hidden="true"></div>
            <p class="status" id="status" role="status"></p>

            <p class="limits">
                <strong>1 ファイルの上限</strong><br>
                @foreach ($groups as $group => $items)
                    @if ($items->every(fn ($o) => ($o['input_mode'] ?? null) === 'text'))
                        {{ $group }} 2,000 文字まで{{ $loop->last ? '' : '、' }}
                    @else
                        {{ $group }} {{ number_format($items->max(fn ($o) => $o['max_upload_kb'] ?? $maxUploadKb) / 1024, 0) }} MB{{ $loop->last ? '' : '、' }}
                    @endif
                @endforeach
                <br>形式ごとの制限は <a href="{{ url('/') }}">対応形式</a> のページにあります。混み合っているときは、しばらく待ってからもう一度お試しください。
            </p>
        </div>
    </form>

    <section class="tool-panel" aria-labelledby="inspector-title">
        <div class="tool-panel-head">
            <div><p class="tool-eyebrow">SMART CONVERT</p><h2 id="inspector-title">Universal Inspector</h2><p>ファイルを選ぶと形式や特徴を調べ、変換候補を提案します。</p></div>
            <button class="button secondary" id="analyze-file" data-url="{{ route('converter.inspect', [], false) }}" type="button">選択中のファイルを解析</button>
        </div>
        <div id="inspector-result" class="inspector-result" aria-live="polite"><p>変換画面でファイルを選ぶと、ここに解析結果が表示されます。</p></div>
        <div class="recommendations" id="recommendations"></div>
    </section>

    <section class="tool-panel" aria-labelledby="batch-title">
        <div class="tool-panel-head"><div><p class="tool-eyebrow">BATCH</p><h2 id="batch-title">一括変換</h2><p>同じ形式のファイルを最大 10 件まとめて変換し、ZIP で受け取れます。</p></div></div>
        <form id="batch-form" method="POST" action="{{ route('converter.batch', [], false) }}" enctype="multipart/form-data">
            @csrf
            <div class="tool-controls">
                <label>変換形式<select name="operation" id="batch-operation">
                    @foreach ($operations as $key => $operation)
                        @if (($operation['input_mode'] ?? null) !== 'text')
                            <option value="{{ $key }}">{{ $operation['label'] }}</option>
                        @endif
                    @endforeach
                </select></label>
                <label>ファイル（最大 10 件）<input type="file" name="files[]" id="batch-files" multiple required></label>
                <button class="button" id="batch-submit" type="submit">まとめて変換して ZIP を保存</button>
            </div>
            <p class="status" id="batch-status" role="status"></p>
        </form>
    </section>

    <section class="tool-panel" aria-labelledby="lab-title">
        <div class="tool-panel-head"><div><p class="tool-eyebrow">CONVERSION LAB</p><h2 id="lab-title">Conversion Lab</h2><p>画像変換の出力品質やサイズを調整します。プレビューで変換前後を比べられます。</p></div></div>
        <div class="tool-controls lab-controls">
            <label>品質 <output id="quality-value">90</output><input id="quality" name="quality" form="converter-form" type="range" min="10" max="100" value="90"></label>
            <label>幅（px）<input id="image-width" name="width" form="converter-form" type="number" min="1" max="10000" placeholder="元のサイズ"></label>
            <label>高さ（px）<input id="image-height" name="height" form="converter-form" type="number" min="1" max="10000" placeholder="元のサイズ"></label>
            <label>色空間<select id="color-space" name="color_space" form="converter-form"><option value="RGB">カラー</option><option value="grayscale">グレースケール</option></select></label>
            <label class="check-label"><input id="preserve-transparency" name="preserve_transparency" form="converter-form" type="checkbox" value="1" checked> 透明度を維持</label>
        </div>
        <div class="preset-controls">
            <label>設定プリセット<select id="preset-select"><option value="">プリセットを選択</option></select></label>
            <button type="button" class="button secondary" id="save-preset">現在の設定を保存</button>
            <button type="button" class="button secondary" id="favorite-operation">この変換をお気に入りに追加</button>
        </div>
        <div class="favorite-list" id="favorite-list" aria-label="お気に入りの変換"></div>
        <div class="comparison" id="comparison" hidden>
            <figure><figcaption>変換前</figcaption><img id="preview-before" alt="変換前のプレビュー"></figure>
            <figure><figcaption>変換後</figcaption><img id="preview-after" alt="変換後のプレビュー"></figure>
        </div>
        <h3 class="history-title">最近の変換</h3>
        <ol id="conversion-history" class="history-list"><li>変換履歴はこのブラウザーのセッション内に保存されます。</li></ol>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            document.documentElement.classList.add('js');

            const form = document.getElementById('converter-form');
            const radios = Array.from(form.querySelectorAll('input[name="operation"]'));
            const groups = Array.from(form.querySelectorAll('.group'));
            const railList = document.getElementById('rail-list');
            const file = document.getElementById('file');
            const zone = document.getElementById('dropzone');
            const zoneMain = document.getElementById('dropzone-main');
            const zoneSub = document.getElementById('dropzone-sub');
            const hint = document.getElementById('file-hint');
            const readName = document.getElementById('readout-name');
            const readIn = document.getElementById('readout-in');
            const readOut = document.getElementById('readout-out');
            const state = document.getElementById('state');
            const stateText = document.getElementById('state-text');
            const submit = document.getElementById('submit');
            const status = document.getElementById('status');
            const pageOptions = document.getElementById('page-options');
            const pageInput = document.getElementById('page');
            const backgroundOptions = document.getElementById('background-options');
            const backgroundTolerance = document.getElementById('background-tolerance');
            const backgroundToleranceValue = document.getElementById('background-tolerance-value');
            const textInput = document.getElementById('text');
            const textInputSection = document.getElementById('text-input-section');
            const uploadSection = document.getElementById('upload-section');
            const analyzeButton = document.getElementById('analyze-file');
            const inspectorResult = document.getElementById('inspector-result');
            const recommendations = document.getElementById('recommendations');
            const quality = document.getElementById('quality');
            const qualityValue = document.getElementById('quality-value');
            const comparison = document.getElementById('comparison');
            let beforeUrl = null;
            let afterUrl = null;

            const idleMain = zoneMain.textContent;
            const idleState = stateText.dataset.idle;
            let working = false;

            function current() {
                return form.querySelector('input[name="operation"]:checked');
            }

            function formatSize(bytes) {
                return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
            }

            function setState(kind, text) {
                state.className = 'state-pill' + (kind ? ' is-' + kind : '');
                stateText.textContent = text;
            }

            // ---- 1. 種類（タブ）----

            const tabs = groups.map(function (group, index) {
                const item = document.createElement('li');
                item.setAttribute('role', 'presentation');

                const tab = document.createElement('button');
                tab.type = 'button';
                tab.className = 'rail-tab';
                tab.id = group.id + '-tab';
                tab.setAttribute('role', 'tab');
                tab.setAttribute('aria-controls', group.id);

                const name = document.createElement('span');
                name.textContent = group.dataset.group;
                const count = document.createElement('span');
                count.className = 'rail-count';
                count.textContent = group.querySelectorAll('input[name="operation"]').length;
                const icon = group.querySelector('.icon-bubble').cloneNode(true);
                tab.dataset.tone = group.dataset.tone;
                name.className = 'rail-name';
                count.textContent = count.textContent + ' 件';
                tab.append(icon, name, count);

                tab.addEventListener('click', function () { showGroup(index, false); });
                tab.addEventListener('keydown', function (event) {
                    const keys = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 };
                    if (event.key in keys) {
                        event.preventDefault();
                        showGroup((index + keys[event.key] + groups.length) % groups.length, true);
                    }
                });

                group.setAttribute('role', 'tabpanel');
                group.setAttribute('aria-labelledby', tab.id);

                item.append(tab);
                railList.append(item);
                return tab;
            });

            function showGroup(active, focusTab) {
                groups.forEach(function (group, index) {
                    group.hidden = index !== active;
                    tabs[index].setAttribute('aria-selected', index === active ? 'true' : 'false');
                    tabs[index].tabIndex = index === active ? 0 : -1;
                });

                if (focusTab) {
                    tabs[active].focus();
                }
            }

            function markChoice() {
                const op = current();
                tabs.forEach(function (tab, index) {
                    tab.classList.toggle('has-choice', !!op && groups[index].contains(op));
                });
            }

            // ---- 3. ファイル ----

            // 選んだファイルが、いまの変換に合っているかを知らせる（最終的な判定はサーバーが行う）
            function checkFile() {
                const op = current();
                hint.textContent = '';
                hint.classList.remove('is-warn');

                if (op.dataset.inputMode === 'text') {
                    const hasText = textInput.value.trim().length > 0;
                    submit.disabled = working || !hasText;
                    if (hasText && !working) {
                        setState('ready', '変換できます');
                    } else if (!working) {
                        setState('', idleState);
                    }
                    return;
                }

                if (!file.files.length) {
                    submit.disabled = true;
                    if (!working) { setState('', idleState); }
                    return;
                }

                submit.disabled = working;

                const chosen = file.files[0];
                const extension = chosen.name.includes('.') ? chosen.name.split('.').pop().toLowerCase() : '';
                const allowed = op.dataset.in.split(',');
                const limitKb = Number(op.dataset.limitKb);

                if (!allowed.includes(extension)) {
                    hint.textContent = op.dataset.label + ' で選べるのは ' + allowed.map(function (e) { return '.' + e; }).join(' ') + ' です。';
                    hint.classList.add('is-warn');
                    if (!working) { setState('warn', 'ファイルを確認してください'); }
                } else if (chosen.size > limitKb * 1024) {
                    hint.textContent = 'ファイルが大きすぎます（上限 ' + Math.round(limitKb / 1024) + ' MB）。';
                    hint.classList.add('is-warn');
                    if (!working) { setState('warn', 'ファイルを確認してください'); }
                } else if (!working) {
                    const format = chosen.name.split('.').pop().toLowerCase();
                    if (op.dataset.out === 'jpg' && ['png', 'webp', 'gif', 'heic', 'heif'].includes(format)) {
                        hint.textContent = 'JPEG は透明度を保持できないため、透明部分は白背景になります。';
                        hint.classList.add('is-warn');
                        setState('warn', '変換時の注意があります');
                    } else if (format === 'gif' && op.dataset.out && op.dataset.out !== 'gif') {
                        hint.textContent = 'アニメーション GIF は先頭フレームだけを変換します。';
                        hint.classList.add('is-warn');
                        setState('warn', '変換時の注意があります');
                    } else {
                        setState('ready', '変換できます');
                    }
                }
            }

            function sync() {
                const op = current();
                if (!op) {
                    return;
                }

                // 変換の種類に合わせて、選べるファイルの拡張子を絞る
                file.accept = op.dataset.accept;
                const usesText = op.dataset.inputMode === 'text';
                uploadSection.hidden = usesText;
                textInputSection.hidden = !usesText;
                file.required = !usesText;
                textInput.required = usesText;
                const needsPage = op.dataset.needsPage === 'true';
                pageOptions.hidden = !needsPage;
                pageInput.required = needsPage;
                backgroundOptions.hidden = op.dataset.needsBackground !== 'true';

                readName.textContent = op.dataset.label;
                readIn.replaceChildren.apply(readIn, op.dataset.in.split(',').map(function (e) {
                    const chip = document.createElement('span');
                    chip.textContent = '.' + e;
                    return chip;
                }));

                if (op.dataset.out) {
                    readOut.textContent = '.' + op.dataset.out;
                    readOut.classList.remove('is-text');
                } else {
                    readOut.textContent = '入力と同じ形式';
                    readOut.classList.add('is-text');
                }

                zoneSub.textContent = file.files.length
                    ? formatSize(file.files[0].size)
                    : '上限 ' + Math.round(Number(op.dataset.limitKb) / 1024) + ' MB';

                markChoice();
                checkFile();
            }

            radios.forEach(function (radio) { radio.addEventListener('change', sync); });
            textInput.addEventListener('input', checkFile);
            backgroundTolerance.addEventListener('input', function () {
                backgroundToleranceValue.value = backgroundTolerance.value;
            });

            file.addEventListener('change', function () {
                const has = file.files.length > 0;
                zone.classList.toggle('has-file', has);
                zoneMain.textContent = has ? file.files[0].name : idleMain;
                sync();
                if (has) { inspectSelectedFile(); }
            });

            ['dragenter', 'dragover'].forEach(function (name) {
                zone.addEventListener(name, function () { zone.classList.add('is-over'); });
            });
            ['dragleave', 'drop'].forEach(function (name) {
                zone.addEventListener(name, function () { zone.classList.remove('is-over'); });
            });
            zone.addEventListener('dragover', function (event) { event.preventDefault(); });
            zone.addEventListener('drop', function (event) {
                event.preventDefault();
                const dropped = event.dataTransfer && event.dataTransfer.files;
                if (!dropped || !dropped.length) { return; }
                const transfer = new DataTransfer(); transfer.items.add(dropped[0]); file.files = transfer.files;
                file.dispatchEvent(new Event('change', { bubbles: true }));
            });

            function setWorking(message) {
                working = true;
                submit.disabled = true;
                form.classList.add('is-working');
                setState('work', '処理しています');
                status.textContent = message;
            }

            function finishWorking() {
                working = false;
                submit.disabled = false;
                form.classList.remove('is-working');
                checkFile();
            }

            function showError(message) {
                finishWorking();
                setState('warn', '変換できませんでした');
                status.textContent = message;
            }

            async function pollTask(statusUrl, downloadUrl) {
                while (working) {
                    await new Promise(function (resolve) { setTimeout(resolve, 1200); });

                    const response = await fetch(statusUrl, { headers: { Accept: 'application/json' } });
                    if (!response.ok) {
                        throw new Error('処理状況を確認できませんでした。ページを再読み込みしてください。');
                    }

                    const task = await response.json();
                    if (task.status === 'completed') {
                        status.textContent = '完了しました。ダウンロードを開始します。';
                        window.location.assign(downloadUrl);
                        setTimeout(finishWorking, 1500);
                        return;
                    }

                    if (task.status === 'failed') {
                        showError(task.message || '変換に失敗しました。ファイルを選び直して、もう一度お試しください。');
                        return;
                    }

                    status.textContent = task.status === 'queued'
                        ? '変換の順番を待っています。準備ができ次第、自動で開始します。'
                        : '変換しています。音声の長さによって数分かかる場合があります。この画面を開いたままお待ちください。';
                }
            }

            // 二重送信を防ぎ、長い処理もページを移動せず状態を表示する
            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (working) { return; }

                setWorking('入力内容を送信しています。変換が終わるとダウンロードが始まります。');

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: { Accept: 'application/json' },
                    });

                    if (response.status === 202) {
                        const task = await response.json();
                        status.textContent = '変換を受け付けました。順番が来るまでこの画面でお待ちください。';
                        await pollTask(task.status_url, task.download_url);
                        return;
                    }

                    if (!response.ok) {
                        const payload = await response.json().catch(function () { return {}; });
                        const errors = payload.errors ? Object.values(payload.errors).flat() : [];
                        throw new Error(errors[0] || payload.message || '変換に失敗しました。ファイルや設定を確認してください。');
                    }

                    const blob = await response.blob();
                    if (file.files[0] && file.files[0].type.startsWith('image/') && blob.type.startsWith('image/')) {
                        if (beforeUrl) { URL.revokeObjectURL(beforeUrl); }
                        if (afterUrl) { URL.revokeObjectURL(afterUrl); }
                        beforeUrl = URL.createObjectURL(file.files[0]);
                        afterUrl = URL.createObjectURL(blob);
                        document.getElementById('preview-before').src = beforeUrl;
                        document.getElementById('preview-after').src = afterUrl;
                        comparison.hidden = false;
                    }
                    const disposition = response.headers.get('Content-Disposition') || '';
                    const utf8Name = disposition.match(/filename\*=UTF-8''([^;]+)/i);
                    const plainName = disposition.match(/filename="?([^";]+)"?/i);
                    const filename = utf8Name
                        ? decodeURIComponent(utf8Name[1])
                        : (plainName ? plainName[1] : 'converted');
                    const link = document.createElement('a');
                    const objectUrl = URL.createObjectURL(blob);
                    link.href = objectUrl;
                    link.download = filename;
                    document.body.append(link);
                    link.click();
                    link.remove();
                    setTimeout(function () { URL.revokeObjectURL(objectUrl); }, 1000);
                    setState('ready', '変換が完了しました');
                    status.textContent = 'ダウンロードを開始しました。続けて別のファイルも変換できます。';
                    loadHistory();
                    finishWorking();
                } catch (error) {
                    showError(error instanceof Error ? error.message : '通信に失敗しました。接続を確認して、もう一度お試しください。');
                }

            });

            async function inspectSelectedFile() {
                if (!file.files.length) { return; }
                const data = new FormData();
                data.append('file', file.files[0]);
                data.append('_token', form.querySelector('input[name="_token"]').value);
                inspectorResult.textContent = 'ファイルを解析しています…';
                try {
                    const response = await fetch(analyzeButton.dataset.url, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
                    const result = await response.json();
                    if (!response.ok) { throw new Error(result.message || 'ファイルを解析できませんでした。'); }
                    renderAnalysis(result);
                } catch (error) {
                    inspectorResult.textContent = error instanceof Error ? error.message : '解析に失敗しました。';
                }
            }

            function renderAnalysis(result) {
                inspectorResult.replaceChildren();
                const facts = [
                    ['実際の形式', result.detected_format], ['MIME Type', result.mime], ['サイズ', result.size_label],
                    ['解像度', result.details.resolution], ['文字コード', result.encoding], ['SHA-256', result.sha256],
                    ['JSON', result.details.json_valid === true ? '有効' : (result.details.json_valid === false ? '形式エラー: ' + result.details.error : null)],
                    ['JSON 構造', result.details.structure ? JSON.stringify(result.details.structure) : null],
                    ['CSV 列数', result.details.columns], ['CSV 見出し', result.details.headers ? result.details.headers.join(' / ') : null],
                    ['CSV データ型（先頭行）', result.details.sample_types ? result.details.sample_types.join(' / ') : null],
                ].filter(function (fact) { return fact[1] !== undefined && fact[1] !== null; });
                const list = document.createElement('dl');
                list.className = 'inspector-facts';
                facts.forEach(function (fact) {
                    const term = document.createElement('dt'); term.textContent = fact[0];
                    const detail = document.createElement('dd'); detail.textContent = String(fact[1]);
                    list.append(term, detail);
                });
                inspectorResult.append(list);
                if (result.warnings.length) {
                    result.warnings.forEach(function (warning) { const item = document.createElement('p'); item.className = 'tool-warning'; item.textContent = warning; inspectorResult.append(item); });
                }
                recommendations.replaceChildren();
                if (!result.recommendations.length) {
                    recommendations.textContent = 'この形式に対応する変換はありません。解析結果を確認できます。';
                    return;
                }
                const heading = document.createElement('strong'); heading.textContent = 'このファイルの変換候補'; recommendations.append(heading);
                result.recommendations.forEach(function (recommendation) {
                    const button = document.createElement('button');
                    button.type = 'button'; button.className = 'recommendation';
                    button.textContent = (recommendation.recommended ? 'おすすめ · ' : '') + recommendation.label;
                    button.addEventListener('click', function () {
                        const radio = radios.find(function (item) { return item.value === recommendation.key; });
                        if (radio) { radio.checked = true; radio.dispatchEvent(new Event('change', { bubbles: true })); window.scrollTo({ top: form.offsetTop, behavior: 'smooth' }); }
                    });
                    recommendations.append(button);
                });
                const best = result.recommendations.find(function (item) { return item.recommended; }) || result.recommendations[0];
                const suggested = radios.find(function (item) { return item.value === best.key; });
                if (suggested && !file.dataset.userSelectedOperation) {
                    file.dataset.smartSelecting = 'true';
                    suggested.checked = true;
                    suggested.dispatchEvent(new Event('change', { bubbles: true }));
                    file.dataset.smartSuggested = 'true';
                    delete file.dataset.smartSelecting;
                }
            }

            radios.forEach(function (radio) { radio.addEventListener('change', function () { if (!file.dataset.smartSelecting) { file.dataset.userSelectedOperation = 'true'; } }); });
            analyzeButton.addEventListener('click', inspectSelectedFile);
            quality.addEventListener('input', function () { qualityValue.value = quality.value; qualityValue.textContent = quality.value; });

            const batchForm = document.getElementById('batch-form');
            const batchFiles = document.getElementById('batch-files');
            const batchStatus = document.getElementById('batch-status');
            batchForm.addEventListener('submit', async function (event) {
                event.preventDefault();
                const submitButton = document.getElementById('batch-submit');
                submitButton.disabled = true;
                batchStatus.textContent = 'ファイルをまとめて変換しています…';
                try {
                    const response = await fetch(batchForm.action, { method: 'POST', body: new FormData(batchForm), headers: { Accept: 'application/zip, application/json' } });
                    if (!response.ok) { const payload = await response.json().catch(function () { return {}; }); throw new Error(payload.message || (payload.errors ? Object.values(payload.errors).flat()[0] : '一括変換に失敗しました。')); }
                    const blob = await response.blob();
                    const url = URL.createObjectURL(blob); const link = document.createElement('a'); link.href = url; link.download = 'converted-files.zip'; link.click(); setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
                    batchStatus.textContent = '変換が完了しました。ZIP をダウンロードしました。';
                    batchForm.reset(); loadHistory();
                } catch (error) { batchStatus.textContent = error instanceof Error ? error.message : '一括変換に失敗しました。'; }
                finally { submitButton.disabled = false; }
            });

            async function loadHistory() {
                const history = document.getElementById('conversion-history');
                try {
                    const response = await fetch('{{ route('converter.history', [], false) }}', { headers: { Accept: 'application/json' } });
                    const entries = await response.json();
                    history.replaceChildren();
                    if (!entries.length) { const empty = document.createElement('li'); empty.textContent = 'まだ変換履歴はありません。'; history.append(empty); return; }
                    entries.forEach(function (entry) { const item = document.createElement('li'); item.textContent = entry.name + ' → ' + entry.operation + ' (' + new Date(entry.at).toLocaleString('ja-JP') + ')'; history.append(item); });
                } catch (_) { /* 履歴が取得できない場合も変換操作は継続できる */ }
            }
            loadHistory();

            const presetSelect = document.getElementById('preset-select');
            const favoriteList = document.getElementById('favorite-list');
            function readSaved(key) { try { return JSON.parse(localStorage.getItem(key) || '[]'); } catch (_) { return []; } }
            function renderSaved() {
                presetSelect.querySelectorAll('option:not(:first-child)').forEach(function (option) { option.remove(); });
                readSaved('converter-presets').forEach(function (preset, index) { const option = document.createElement('option'); option.value = String(index); option.textContent = preset.name; presetSelect.append(option); });
                favoriteList.replaceChildren();
                readSaved('converter-favorites').forEach(function (key) {
                    const radio = radios.find(function (item) { return item.value === key; });
                    if (!radio) { return; }
                    const button = document.createElement('button'); button.type = 'button'; button.className = 'recommendation'; button.textContent = '★ ' + radio.dataset.label;
                    button.addEventListener('click', function () { radio.checked = true; radio.dispatchEvent(new Event('change', { bubbles: true })); }); favoriteList.append(button);
                });
            }
            document.getElementById('save-preset').addEventListener('click', function () {
                const name = window.prompt('プリセット名を入力してください'); if (!name || !name.trim()) { return; }
                const presets = readSaved('converter-presets'); presets.unshift({ name: name.trim(), quality: quality.value, width: document.getElementById('image-width').value, height: document.getElementById('image-height').value, transparency: document.getElementById('preserve-transparency').checked, colorSpace: document.getElementById('color-space').value });
                localStorage.setItem('converter-presets', JSON.stringify(presets.slice(0, 20))); renderSaved(); presetSelect.value = '0'; presetSelect.dispatchEvent(new Event('change'));
            });
            presetSelect.addEventListener('change', function () {
                const preset = readSaved('converter-presets')[Number(presetSelect.value)]; if (!preset) { return; }
                quality.value = preset.quality; quality.dispatchEvent(new Event('input')); document.getElementById('image-width').value = preset.width; document.getElementById('image-height').value = preset.height; document.getElementById('preserve-transparency').checked = preset.transparency; document.getElementById('color-space').value = preset.colorSpace || 'RGB';
            });
            document.getElementById('favorite-operation').addEventListener('click', function () {
                const key = current().value; const favorites = readSaved('converter-favorites');
                if (!favorites.includes(key)) { favorites.unshift(key); localStorage.setItem('converter-favorites', JSON.stringify(favorites.slice(0, 12))); }
                renderSaved();
            });
            renderSaved();

            const selected = current();
            const start = selected ? groups.findIndex(function (group) { return group.contains(selected); }) : 0;
            showGroup(Math.max(start, 0), false);
            sync();
        })();
    </script>
@endpush
