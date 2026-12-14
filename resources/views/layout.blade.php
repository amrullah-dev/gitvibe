<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'GitVibe — GitHub Developer Persona Card')</title>
    <meta name="description" content="Cek vibe akun GitHub kamu: persona, skor, dan roasting tipis-tipis dalam satu kartu yang bisa diunduh.">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>⚡</text></svg>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['ui-sans-serif', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
                        mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Consolas', 'monospace'],
                    },
                },
            },
        };
    </script>
    <style>
        .grid-bg {
            background-image:
                linear-gradient(to right, rgb(39 39 42 / 0.35) 1px, transparent 1px),
                linear-gradient(to bottom, rgb(39 39 42 / 0.35) 1px, transparent 1px);
            background-size: 32px 32px;
        }
    </style>
    @stack('head')
</head>
<body class="min-h-screen bg-zinc-950 text-zinc-100 font-sans antialiased selection:bg-emerald-400/30">
    <div class="pointer-events-none fixed inset-0 grid-bg [mask-image:radial-gradient(ellipse_at_top,black,transparent_70%)]"></div>
    <div class="pointer-events-none fixed -top-40 left-1/2 h-80 w-[40rem] -translate-x-1/2 rounded-full bg-emerald-500/10 blur-3xl"></div>

    <div class="relative mx-auto flex min-h-screen max-w-5xl flex-col px-5">
        <header class="flex items-center justify-between py-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-mono text-lg font-bold tracking-tight">
                <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-400 text-zinc-950">⚡</span>
                git<span class="text-emerald-400">vibe</span>
            </a>
            <a href="https://github.com" target="_blank" rel="noopener"
               class="font-mono text-xs text-zinc-500 transition hover:text-emerald-400">
                powered by GitHub API
            </a>
        </header>

        @if (session('error'))
            <div class="mb-6 rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300" role="alert">
                {{ session('error') }}
            </div>
        @endif

        <main class="flex-1">
            @yield('content')
        </main>

        <footer class="py-10 text-center font-mono text-xs text-zinc-600">
            GitVibe · dibuat untuk lucu-lucuan, bukan penilaian kinerja 😉
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
