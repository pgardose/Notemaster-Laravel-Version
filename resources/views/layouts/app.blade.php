<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'NoteMaster AI') }}</title>

    <!-- Plus Jakarta Sans (display) + Inter (body) -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|inter:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* ── Design tokens ─────────────────────────────────────────── */
        :root {
            /* Brand */
            --violet-50:  #F5F3FF;
            --violet-100: #EDE9FE;
            --violet-500: #8B5CF6;
            --violet-600: #7C3AED;
            --violet-700: #6D28D9;

            /* Sidebar gradient */
            --sidebar-from: #0F0A1E;
            --sidebar-to:   #1E1040;

            /* Neutral */
            --surface:    #F8F7FF;
            --surface-2:  #FFFFFF;
            --border:     #E8E5F0;
            --text-1:     #1A1433;
            --text-2:     #52506A;
            --text-3:     #9B98B0;

            /* Font stacks */
            --font-display: 'Plus Jakarta Sans', sans-serif;
            --font-body:    'Inter', sans-serif;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: var(--font-body);
            background: var(--surface);
            color: var(--text-1);
            -webkit-font-smoothing: antialiased;
        }

        [x-cloak] { display: none !important; }

        /* ── Toast ──────────────────────────────────────────────────── */
        .toast {
            --tw-shadow: 0 20px 40px -8px rgba(15, 10, 30, 0.22);
            animation: toastIn 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) both;
        }
        @keyframes toastIn {
            from { opacity: 0; transform: translateY(12px) scale(0.96); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .toast-out {
            animation: toastOut 0.4s ease-in both;
        }
        @keyframes toastOut {
            to { opacity: 0; transform: translateY(8px); }
        }
    </style>
</head>
<body>

@includeWhen(isset($showNav), 'layouts.navigation')

<main>{{ $slot }}</main>

{{-- ── Toast ───────────────────────────────────────────────────────────── --}}
@if (session('success') || session('error') || session('info'))
<div
    id="nm-toast"
    role="alert"
    aria-live="assertive"
    class="toast fixed bottom-6 right-6 z-50 flex items-start gap-3 w-80 rounded-2xl border shadow-[var(--tw-shadow)] px-4 py-3.5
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
        onclick="(function(){const t=document.getElementById('nm-toast');t.classList.add('toast-out');setTimeout(()=>t.remove(),400);})()"
        class="shrink-0 -mr-1 rounded-lg p-1 opacity-50 hover:opacity-100 hover:bg-black/5 transition"
        aria-label="Dismiss"
    >
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
    </button>
</div>

<script>
(function () {
    const t = document.getElementById('nm-toast');
    if (!t) return;
    setTimeout(() => {
        t.classList.add('toast-out');
        setTimeout(() => t.remove(), 400);
    }, 4200);
})();
</script>
@endif

</body>
</html>