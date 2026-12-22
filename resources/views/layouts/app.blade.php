<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'DropIn — Kirim Teks & File Sementara')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style type="text/tailwindcss">
        @theme {
            --font-sans: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased flex flex-col">
    <header class="border-b border-slate-200/80 bg-white/90 backdrop-blur sticky top-0 z-20">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                <img src="{{ asset('images/logo.png') }}" alt="DropIn Logo" class="h-9 w-9 object-contain">
                <div>
                    <span class="text-lg font-bold tracking-tight text-slate-900">DropIn</span>
                    <span class="hidden sm:inline-block ml-2 text-xs font-medium text-slate-500">Transfer Cepat Tanpa Login</span>
                </div>
            </a>

            <span class="inline-flex items-center gap-1.5 rounded bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 border border-emerald-200/80">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                Penyimpanan Privat
            </span>
        </div>
    </header>

    <main class="flex-1 mx-auto w-full max-w-4xl px-4 sm:px-6 py-6 sm:py-10">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200/80 bg-white py-5 text-center text-xs text-slate-500">
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            DropIn &mdash; Data otomatis kedaluwarsa &amp; terhapus permanen setelah masa berlaku habis.
        </div>
    </footer>

    <script>
        window.dropInCopyText = async function (text, buttonEl, defaultLabel) {
            const setCopied = () => {
                if (!buttonEl) return;
                const labelEl = buttonEl.querySelector('[data-copy-label]') || buttonEl;
                const original = defaultLabel || labelEl.textContent;
                labelEl.textContent = 'Tersalin!';
                buttonEl.classList.add('ring-2', 'ring-emerald-500');
                setTimeout(() => {
                    labelEl.textContent = original;
                    buttonEl.classList.remove('ring-2', 'ring-emerald-500');
                }, 1800);
            };

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    await navigator.clipboard.writeText(text);
                    setCopied();
                    return;
                }
            } catch (_) {}

            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand('copy');
                setCopied();
            } finally {
                document.body.removeChild(textarea);
            }
        };
    </script>
    @stack('scripts')
</body>
</html>
