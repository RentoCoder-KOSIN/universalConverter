@extends('layouts.app')

@section('title', 'Universal Converter')

@section('content')
    @php
        $groups = collect($operations)->groupBy('group', preserveKeys: true);

        // 形式ごとの制限・注意は config/converter.php の group_notes
        $notes = config('converter.group_notes', []);
        $icons = config('converter.group_icons', []);
        $fallbackIcon = 'M6 3h8l4 4v14H6z M14 3v4h4 M9 13h6 M9 17h4';
    @endphp

    <section class="hero">
        <h1>ファイルの形式を、<br>かんたんに変えよう。</h1>
        <p>ファイルを解析して変換候補を提案。一括変換や画像の品質調整、変換前後の比較にも対応します。</p>
        <a class="button" href="{{ route('converter.index') }}">変換をはじめる</a>
    </section>

    <aside class="install-guide" aria-labelledby="install-guide-title">
        <span class="install-guide-icon" aria-hidden="true">＋</span>
        <div>
            <h2 id="install-guide-title">ホーム画面に追加</h2>
            <p>iPhone・iPadではSafariでこのページを開き、共有ボタンから「ホーム画面に追加」を選ぶと、専用アイコンからすぐに使えます。</p>
        </div>
    </aside>

    <section class="spec" aria-label="対応している変換">
        @foreach ($groups as $group => $items)
            @php
                $isTextGroup = $items->every(fn ($o) => ($o['input_mode'] ?? null) === 'text');
            @endphp
            <article class="spec-card" data-tone="{{ ($loop->iteration - 1) % 6 + 1 }}">
                <header>
                    <span class="icon-bubble" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="{{ $icons[$group] ?? $fallbackIcon }}"/></svg></span>
                    <h2>{{ $group }}</h2>
                    <span class="pill">{{ $isTextGroup ? '2,000 文字まで' : '上限 '.number_format($items->max(fn ($o) => $o['max_upload_kb'] ?? $maxUploadKb) / 1024, 0).' MB' }}</span>
                </header>
                <ul>
                    @foreach ($items as $operation)
                        <li>{{ $operation['label'] }}</li>
                    @endforeach
                </ul>
                @if (isset($notes[$group]))
                    <p class="note">{{ $notes[$group] }}</p>
                @endif
            </article>
        @endforeach
    </section>

    <p class="promise">
        同時に処理できる数には限りがあります。混み合っているときは、しばらく待ってからもう一度お試しください。
    </p>
@endsection
