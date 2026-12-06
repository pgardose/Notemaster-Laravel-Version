

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'NoteMaster AI') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --color-brand:       #7C3AED;
            --color-brand-light: #EDE9FE;
            --color-brand-dark:  #6D28D9;
        }
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="antialiased bg-slate-50 text-slate-900 h-screen overflow-hidden">

{{-- ═══════════════════════════════════════════════════════════
     APP SHELL — fixed sidebar + scrollable main content
═══════════════════════════════════════════════════════════ --}}
<div class="flex h-screen">

    {{-- ─────────────────────────────────────────────────────
         SIDEBAR
         Variables expected from the controller / view composer:
           $notes      — Auth user's notes collection (for history)
           $activeNote — currently open Note model (optional)
    ───────────────────────────────────────────────────────── --}}
    <aside class="flex flex-col w-56 shrink-0 bg-white border-r border-slate-100 h-full">

        {{-- Logo --}}
        <div class="flex items-center gap-2.5 px-4 h-14 border-b border-slate-100 shrink-0">
            {{-- Sparkle mark --}}
            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-violet-600">
                <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                </svg>
            </span>
            <span class="text-sm font-bold tracking-tight text-slate-900">
                NoteMaster <span class="text-violet-600">AI</span>
            </span>
        </div>

        {{-- New Note button --}}
        <div class="px-3 pt-3 pb-2 shrink-0">
            <a
                href="{{ route('dashboard') }}"
                class="flex items-center justify-center gap-2 w-full rounded-lg bg-violet-600 px-3 py-2
                       text-sm font-semibold text-white hover:bg-violet-700 active:scale-[.98] transition
                       focus:outline-none focus-visible:ring-2 focus-visible:ring-violet-500"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                New Note
            </a>
        </div>

        {{-- Top nav links --}}
        <div class="px-3 pb-1 shrink-0">
            <a
                href="{{ route('notes.index') }}"
                class="flex items-center gap-2.5 rounded-lg px-2 py-2 text-sm transition-colors
                       {{ request()->routeIs('notes.index')
                           ? 'bg-violet-50 text-violet-700 font-medium'
                           : 'text-slate-600 hover:bg-violet-50 hover:text-violet-700' }}"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                </svg>
                My Notes
            </a>
        </div>

        {{-- History divider --}}
        <p class="px-5 pt-2 pb-1 text-[10px] font-semibold uppercase tracking-widest text-slate-400 shrink-0">
            History
        </p>

        {{-- ── Note history list ──────────────────────────────
             $notes is passed from your controller or a View Composer.
             Example in controller:
               $notes = auth()->user()->notes()->latest()->get();
             Or bind globally in AppServiceProvider:
               View::composer('layouts.notemaster', fn($v) =>
                   $v->with('notes', auth()->user()->notes()->latest()->get())
               );
        ─────────────────────────────────────────────────────── --}}
        <nav class="flex-1 overflow-y-auto px-3 pb-4 space-y-0.5" aria-label="Note history">
            @forelse ($notes ?? [] as $note)
                <a
                    href="{{ route('notes.show', $note) }}"
                    title="{{ $note->title }}"
                    class="group flex items-start gap-2.5 rounded-lg px-2 py-2 text-sm transition-colors
                           {{ isset($activeNote) && $activeNote->id === $note->id
                               ? 'bg-violet-50 text-violet-700 font-medium'
                               : 'text-slate-600 hover:bg-violet-50 hover:text-violet-700' }}"
                >
                    {{-- Doc icon --}}
                    <svg class="mt-0.5 w-4 h-4 shrink-0 text-slate-400 group-hover:text-violet-400 transition-colors"
                         fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate leading-snug">{{ $note->title }}</span>
                        <span class="block text-xs text-slate-400 mt-0.5">
                            {{ $note->created_at->format('n/j/Y') }}
                        </span>
                    </span>
                </a>
            @empty
                <p class="px-2 py-3 text-xs text-slate-400 text-center">No notes yet.</p>
            @endforelse
        </nav>

        {{-- ── User profile footer ─────────────────────────── --}}
        <div
            x-data="{ open: false }"
            class="shrink-0 border-t border-slate-100 px-3 py-3"
        >
            <button
                @click="open = !open"
                class="flex w-full items-center gap-2.5 rounded-lg px-2 py-2
                       hover:bg-slate-50 transition text-left"
            >
                {{-- Avatar initials --}}
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-violet-600 text-xs font-bold text-white">
                    {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium text-slate-800 truncate">{{ Auth::user()->name }}</span>
                    <span class="block text-xs text-slate-400 truncate">{{ Auth::user()->email }}</span>
                </span>
                <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-150"
                     :class="open ? 'rotate-180' : ''"
                     fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
            </button>

            {{-- Dropdown --}}
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-100"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-75"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                @click.outside="open = false"
                x-cloak
                class="mt-1 rounded-xl border border-slate-100 bg-white shadow-lg overflow-hidden"
            >
                <a
                    href="{{ route('profile.edit') }}"
                    class="flex items-center gap-2 px-3 py-2 text-sm text-slate-600 hover:bg-violet-50 hover:text-violet-700 transition"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                    </svg>
                    Profile
                </a>
                <div class="border-t border-slate-100"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center gap-2 px-3 py-2 text-sm text-red-600 hover:bg-red-50 transition"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                        Log Out
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- ─────────────────────────────────────────────────────
         MAIN CONTENT AREA
    ───────────────────────────────────────────────────────── --}}
    <div class="flex flex-col flex-1 overflow-hidden">

        {{-- Top bar --}}
        <header class="flex items-center justify-between h-14 px-6 bg-white border-b border-slate-100 shrink-0">
            {{-- Left: page title or breadcrumb --}}
            <div class="flex items-center gap-2">
                @isset($heading)
                    <h1 class="text-sm font-semibold text-slate-800">{{ $heading }}</h1>
                @endisset
            </div>

            {{-- Right: nav actions --}}
            <div class="flex items-center gap-2">
                <a
                    href="{{ route('notes.index') }}"
                    class="flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium text-slate-600
                           hover:bg-slate-100 hover:text-slate-800 transition
                           {{ request()->routeIs('notes.index') ? 'bg-slate-100 text-slate-800' : '' }}"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                    </svg>
                    My Notes
                </a>

                <a
                    href="{{ route('dashboard') }}"
                    class="flex items-center gap-1.5 rounded-lg bg-violet-600 px-3 py-1.5 text-sm font-semibold text-white
                           hover:bg-violet-700 active:scale-[.98] transition"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    New Note
                </a>

                {{-- Flash greeting (welcome / welcome back) --}}
                @if (session('greeting'))
                    <span class="hidden sm:inline text-xs text-emerald-600 font-medium bg-emerald-50 rounded-full px-2.5 py-1">
                        {{ session('greeting') }}
                    </span>
                @endif
            </div>
        </header>

        {{-- Scrollable page content --}}
        <main class="flex-1 overflow-y-auto">
            {{ $slot }}
        </main>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════════════
     TOAST — lives here so it works on ALL note pages
═══════════════════════════════════════════════════════════ --}}
@if (session('success') || session('error') || session('info'))
<div
    id="toast-notification"
    role="alert"
    aria-live="assertive"
    class="fixed bottom-6 right-6 z-50 flex items-start gap-3 w-80 rounded-xl border shadow-2xl px-4 py-3.5
           transition-all duration-500 ease-out
           {{ session('error')
               ? 'bg-red-50 border-red-200 text-red-800'
               : (session('info')
                   ? 'bg-blue-50 border-blue-200 text-blue-800'
                   : 'bg-white border-violet-100 text-slate-800') }}"
>
    <span class="mt-0.5 shrink-0">
        @if (session('error'))
            <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
            </svg>
        @else
            <svg class="w-5 h-5 text-violet-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
        @endif
    </span>
    <p class="flex-1 text-sm font-medium leading-snug">
        {{ session('error') ?? session('info') ?? session('success') }}
    </p>
    <button
        onclick="document.getElementById('toast-notification').remove()"
        class="shrink-0 -mr-1 rounded-md p-1 text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition"
        aria-label="Dismiss"
    >
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
    </button>
</div>
<script>
(function () {
    const t = document.getElementById('toast-notification');
    if (!t) return;
    setTimeout(() => {
        t.style.opacity = '0';
        t.style.transform = 'translateY(8px)';
        setTimeout(() => t.remove(), 500);
    }, 4000);
})();
</script>
@endif

{{-- Extra stacks for page-specific modals / drawers --}}
@stack('modals')
@stack('scripts')

</body>
</html>
