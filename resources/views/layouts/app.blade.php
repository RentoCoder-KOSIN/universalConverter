<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#6f57e8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="ファイル変換">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/apple-touch-icon.png') }}">
    <script>
        (() => {
            const theme = localStorage.getItem('converter-theme');
            if (theme === 'light' || theme === 'dark') {
                document.documentElement.dataset.theme = theme;
            }
        })();
    </script>
    <title>@yield('title', 'Universal Converter')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Zen+Maru+Gothic:wght@400;500;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ @filemtime(public_path('css/site.css')) }}">
</head>
<body>
    <a class="skip-link" href="#main">本文へ移動</a>

    <header class="site-header">
        <div class="wrap">
            <a class="wordmark" href="{{ url('/') }}">
                <span class="logo-mark" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h13M13 4l4 4-4 4M20 16H7M11 12l-4 4 4 4"/></svg>
                </span>
                Universal Converter
            </a>
            <nav class="site-nav" aria-label="メイン">
                <a href="{{ url('/') }}" @if (request()->is('/')) aria-current="page" @endif>対応形式</a>
                <a href="{{ url('/converter') }}" @if (request()->is('converter')) aria-current="page" @endif>変換・解析する</a>
            </nav>
            <button class="theme-toggle" id="theme-toggle" type="button" aria-label="ダークモードに切り替え" aria-pressed="false">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M20.5 15.5A8.5 8.5 0 0 1 8.5 3.5 8.5 8.5 0 1 0 20.5 15.5Z"/></svg>
                <span>ダーク</span>
            </button>
        </div>
    </header>

    <main id="main">
        <div class="wrap">
            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="wrap">アップロードしたファイルと変換結果は処理後に削除されます。履歴にはファイル名と変換内容のみをセッション内に一時保存します。</div>
    </footer>

    @stack('scripts')
    <script>
        (() => {
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('{{ asset('sw.js') }}').catch((error) => {
                        console.error('Service worker registration failed:', error);
                    });
                });
            }

            const button = document.getElementById('theme-toggle');
            const media = window.matchMedia('(prefers-color-scheme: dark)');
            const isDark = () => document.documentElement.dataset.theme
                ? document.documentElement.dataset.theme === 'dark'
                : media.matches;
            const update = () => {
                const dark = isDark();
                button.setAttribute('aria-pressed', String(dark));
                button.querySelector('span').textContent = dark ? 'ライト' : 'ダーク';
                button.setAttribute('aria-label', dark ? 'ライトモードに切り替え' : 'ダークモードに切り替え');
            };
            button.addEventListener('click', () => {
                const theme = isDark() ? 'light' : 'dark';
                document.documentElement.dataset.theme = theme;
                localStorage.setItem('converter-theme', theme);
                update();
            });
            media.addEventListener('change', update);
            update();
        })();
    </script>
</body>
</html>
