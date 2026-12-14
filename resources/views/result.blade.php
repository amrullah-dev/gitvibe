@extends('layout')

@section('title', ($user['name'] ?? $user['login']) . ' — ' . $analysis['persona']['title'] . ' · GitVibe')

@php
    $metricMeta = [
        'hype' => ['label' => 'Hype', 'hint' => 'followers + stars', 'icon' => '🔥'],
        'grind' => ['label' => 'Grind', 'hint' => 'repo & aktivitas', 'icon' => '⚙️'],
        'nocturnal' => ['label' => 'Nocturnal', 'hint' => 'push 22:00–04:00 WIB', 'icon' => '🌙'],
        'hygiene' => ['label' => 'Hygiene', 'hint' => 'repo ber-deskripsi', 'icon' => '🧼'],
    ];
    $formatNumber = fn (int $n) => $n >= 1000 ? round($n / 1000, 1) . 'k' : (string) $n;
@endphp

@section('content')
    <div class="flex flex-col items-center gap-8 pt-4 lg:flex-row lg:items-start lg:justify-center">
        {{-- Card to export --}}
        <div id="persona-card" class="w-full max-w-[420px] overflow-hidden rounded-3xl border border-zinc-800 bg-zinc-950">
            <div class="relative bg-gradient-to-br from-emerald-500/25 via-zinc-900 to-zinc-950 px-6 pb-6 pt-8">
                <div class="absolute right-5 top-5 text-right">
                    <p class="font-mono text-[10px] uppercase tracking-widest text-zinc-400">Vibe Score</p>
                    <p class="font-mono text-4xl font-black text-emerald-300">{{ $analysis['overall'] }}</p>
                </div>

                <img src="{{ route('avatar', $user['login']) }}" alt="Avatar {{ $user['login'] }}"
                     class="h-20 w-20 rounded-2xl border-2 border-emerald-400/60 bg-zinc-800 object-cover">

                <h1 class="mt-4 text-2xl font-bold leading-tight">{{ $user['name'] ?? $user['login'] }}</h1>
                <p class="font-mono text-sm text-zinc-400">{{ '@' . $user['login'] }}</p>

                <span class="mt-4 inline-flex items-center gap-2 rounded-full bg-emerald-400 px-3 py-1 text-sm font-bold text-zinc-950">
                    <span>{{ $analysis['persona']['emoji'] }}</span>{{ $analysis['persona']['title'] }}
                </span>
            </div>

            <div class="px-6">
                <blockquote class="relative rounded-2xl border border-zinc-800 bg-zinc-900 p-4 text-sm italic leading-relaxed text-zinc-300">
                    <span class="absolute -top-3 left-3 font-serif text-4xl leading-none text-emerald-400">“</span>
                    {{ $analysis['persona']['tagline'] }}
                </blockquote>
            </div>

            <div class="space-y-3 px-6 pt-6">
                @foreach ($metricMeta as $key => $meta)
                    @php($value = $analysis['metrics'][$key])
                    <div>
                        <div class="mb-1 flex items-baseline justify-between text-xs">
                            <span class="font-semibold text-zinc-200">{{ $meta['icon'] }} {{ $meta['label'] }}
                                <span class="font-normal text-zinc-500">· {{ $meta['hint'] }}</span></span>
                            <span class="font-mono font-bold text-emerald-300">{{ $value }}</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-zinc-800">
                            <div class="h-full rounded-full bg-gradient-to-r from-emerald-600 to-emerald-300"
                                 style="width: {{ $value }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mx-6 mt-6 grid grid-cols-3 divide-x divide-zinc-800 rounded-2xl border border-zinc-800 bg-zinc-900/60 text-center">
                <div class="px-2 py-3">
                    <p class="font-mono text-lg font-bold">{{ $formatNumber($analysis['stats']['repos']) }}</p>
                    <p class="text-[10px] uppercase tracking-widest text-zinc-500">Repos</p>
                </div>
                <div class="px-2 py-3">
                    <p class="font-mono text-lg font-bold">{{ $formatNumber($analysis['stats']['stars']) }}</p>
                    <p class="text-[10px] uppercase tracking-widest text-zinc-500">Stars</p>
                </div>
                <div class="px-2 py-3">
                    <p class="truncate font-mono text-lg font-bold">{{ $analysis['top_language'] ?? '—' }}</p>
                    <p class="text-[10px] uppercase tracking-widest text-zinc-500">Top Lang</p>
                </div>
            </div>

            <div class="flex items-center justify-between px-6 py-5 font-mono text-[11px] text-zinc-600">
                <span>{{ $analysis['language_count'] }} bahasa · {{ $formatNumber($analysis['stats']['followers']) }} followers</span>
                <span class="text-emerald-400/70">⚡ gitvibe.app</span>
            </div>
        </div>

        {{-- Actions --}}
        <aside class="w-full max-w-[420px] space-y-3 lg:max-w-xs">
            <button id="download-btn" type="button"
                    class="w-full rounded-xl bg-emerald-400 px-5 py-3 font-semibold text-zinc-950 transition hover:bg-emerald-300 disabled:cursor-wait disabled:opacity-60">
                Download Kartu (PNG)
            </button>
            <a href="https://github.com/{{ $user['login'] }}" target="_blank" rel="noopener"
               class="block w-full rounded-xl border border-zinc-800 px-5 py-3 text-center text-sm text-zinc-300 transition hover:border-emerald-400/40">
                Lihat profil GitHub ↗
            </a>
            <a href="{{ route('home') }}"
               class="block w-full rounded-xl border border-zinc-800 px-5 py-3 text-center text-sm text-zinc-300 transition hover:border-emerald-400/40">
                ← Cek username lain
            </a>
            <p id="download-error" class="hidden text-sm text-red-400"></p>
            <p class="pt-2 text-xs leading-relaxed text-zinc-500">
                Data diambil dari API publik GitHub dan di-cache 1 jam. Nocturnal dihitung dari waktu push
                15 repo terakhir dalam zona waktu WIB.
            </p>
        </aside>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html-to-image/1.11.11/html-to-image.min.js"></script>
    <script>
        document.getElementById('download-btn').addEventListener('click', async (event) => {
            const button = event.currentTarget;
            const errorEl = document.getElementById('download-error');
            const card = document.getElementById('persona-card');
            const label = button.textContent;

            button.disabled = true;
            button.textContent = 'Menyiapkan gambar…';
            errorEl.classList.add('hidden');

            try {
                const dataUrl = await htmlToImage.toPng(card, { pixelRatio: 2, backgroundColor: '#09090b' });
                const link = document.createElement('a');
                link.download = @json('gitvibe-' . $user['login'] . '.png');
                link.href = dataUrl;
                link.click();
            } catch (error) {
                console.error(error);
                errorEl.textContent = 'Gagal membuat gambar. Coba refresh halaman lalu ulangi.';
                errorEl.classList.remove('hidden');
            } finally {
                button.disabled = false;
                button.textContent = label;
            }
        });
    </script>
@endpush
