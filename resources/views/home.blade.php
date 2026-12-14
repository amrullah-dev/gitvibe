@extends('layout')

@section('content')
    <section class="pt-10 pb-16 text-center sm:pt-16">
        <span class="inline-flex items-center gap-2 rounded-full border border-emerald-400/20 bg-emerald-400/5 px-3 py-1 font-mono text-xs text-emerald-300">
            <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-emerald-400"></span>
            GitHub Developer Persona Card Generator
        </span>

        <h1 class="mx-auto mt-6 max-w-2xl text-4xl font-extrabold tracking-tight sm:text-6xl">
            Seberapa <span class="bg-gradient-to-r from-emerald-300 to-emerald-500 bg-clip-text text-transparent">kalong</span>
            kamu di GitHub?
        </h1>
        <p class="mx-auto mt-5 max-w-xl text-zinc-400">
            Masukkan username GitHub, dapatkan persona developer, skor vibe, dan roasting tipis-tipis.
            Download kartunya, pamerkan di README atau story.
        </p>

        <form action="{{ route('search') }}" method="POST" class="mx-auto mt-10 flex max-w-md flex-col gap-3 sm:flex-row">
            @csrf
            <label for="username" class="sr-only">Username GitHub</label>
            <div class="relative flex-1">
                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 font-mono text-zinc-500">@</span>
                <input id="username" name="username" type="text" required autofocus autocomplete="off" spellcheck="false"
                       value="{{ old('username') }}" placeholder="torvalds" maxlength="60"
                       class="w-full rounded-xl border border-zinc-800 bg-zinc-900/80 py-3 pl-9 pr-4 font-mono text-zinc-100 placeholder-zinc-600 outline-none transition focus:border-emerald-400/60 focus:ring-4 focus:ring-emerald-400/10">
            </div>
            <button type="submit"
                    class="rounded-xl bg-emerald-400 px-6 py-3 font-semibold text-zinc-950 transition hover:bg-emerald-300 active:scale-[0.98]">
                Cek Vibe ⚡
            </button>
        </form>
        @error('username')
            <p class="mt-3 text-sm text-red-400">{{ $message }}</p>
        @enderror
    </section>

    <section>
        <div class="mb-4 flex items-end justify-between">
            <h2 class="font-mono text-sm uppercase tracking-widest text-zinc-500">Baru saja dicek</h2>
            <span class="font-mono text-xs text-zinc-600">{{ $recent->count() }} profil</span>
        </div>

        @if ($recent->isEmpty())
            <div class="rounded-2xl border border-dashed border-zinc-800 p-10 text-center text-sm text-zinc-500">
                Belum ada yang dicek. Jadilah yang pertama!
            </div>
        @else
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($recent as $check)
                    <a href="{{ route('result', $check->username) }}"
                       class="group flex items-center gap-3 rounded-2xl border border-zinc-800 bg-zinc-900/60 p-4 transition hover:-translate-y-0.5 hover:border-emerald-400/40">
                        <img src="{{ $check->avatar_url }}" alt="" loading="lazy"
                             class="h-11 w-11 shrink-0 rounded-full bg-zinc-800 ring-2 ring-zinc-800 group-hover:ring-emerald-400/50">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $check->name ?: $check->username }}</p>
                            <p class="truncate text-xs text-emerald-300/80">{{ $check->persona_title }}</p>
                        </div>
                        <span class="font-mono text-lg font-bold text-zinc-300">{{ $check->overall_score }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
@endsection
