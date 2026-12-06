<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'NoteMaster AI') }}</title>

    <!-- Plus Jakarta Sans + Inter -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:600,700,800|inter:400,500,600&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --violet-600: #7C3AED;
            --sidebar-from: #0F0A1E;
            --sidebar-to:   #1E1040;
        }
        body {
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        /* Animated ambient orbs */
        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.18;
            animation: drift 14s ease-in-out infinite alternate;
        }
        .orb-1 { width: 520px; height: 520px; background: #7C3AED; top: -120px; left: -180px; animation-duration: 16s; }
        .orb-2 { width: 380px; height: 380px; background: #4F46E5; bottom: -80px; right: -100px; animation-duration: 20s; animation-delay: -6s; }
        .orb-3 { width: 280px; height: 280px; background: #A855F7; top: 40%; left: 30%; animation-duration: 18s; animation-delay: -3s; }

        @keyframes drift {
            0%   { transform: translate(0, 0) scale(1); }
            100% { transform: translate(24px, -18px) scale(1.06); }
        }

        /* Card entrance */
        .auth-card {
            animation: cardIn 0.5s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        @keyframes cardIn {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="min-h-screen text-slate-900 antialiased overflow-hidden">

    {{-- Deep dark background with gradient --}}
    <div class="fixed inset-0 -z-10" style="background: linear-gradient(135deg, #0F0A1E 0%, #1A103A 50%, #0D0A24 100%);">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <div class="min-h-screen flex flex-col lg:flex-row">

        {{-- ── Left branding panel (desktop) ─────────────────────────── --}}
        <div class="hidden lg:flex lg:w-[480px] xl:w-[560px] flex-col justify-between p-12 shrink-0">

            {{-- Wordmark --}}
            <a href="/" class="flex items-center gap-3 group">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                     style="background: linear-gradient(135deg, #7C3AED, #A855F7);">
                    <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                    </svg>
                </div>
                <span class="text-white font-bold text-lg tracking-tight" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                    NoteMaster <span style="color: #A78BFA;">AI</span>
                </span>
            </a>

            {{-- Hero copy --}}
            <div class="py-16">
                <h1 class="text-white text-4xl xl:text-5xl font-extrabold leading-tight tracking-tight mb-6"
                    style="font-family: 'Plus Jakarta Sans', sans-serif;">
                    Turn dense notes<br>into clear understanding.
                </h1>
                <p class="text-white/50 text-lg leading-relaxed max-w-sm">
                    Paste your study notes. Get an AI-powered summary in seconds. Quiz yourself on what matters.
                </p>

                {{-- Feature pills --}}
                <div class="flex flex-wrap gap-3 mt-10">
                    @foreach(['AI Summaries', 'Smart Quizzes', 'Note History', 'PDF Support'] as $f)
                    <span class="inline-flex items-center gap-1.5 text-sm font-medium px-3 py-1.5 rounded-full"
                          style="background: rgba(124,58,237,0.18); color: #C4B5FD; border: 1px solid rgba(124,58,237,0.3);">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                        {{ $f }}
                    </span>
                    @endforeach
                </div>
            </div>

            {{-- Footer note --}}
            <p class="text-white/25 text-xs">© {{ date('Y') }} NoteMaster AI. Built for students.</p>
        </div>

        {{-- ── Auth card ────────────────────────────────────────────── --}}
        <div class="flex-1 flex flex-col items-center justify-center p-6 sm:p-10">

            {{-- Mobile wordmark --}}
            <a href="/" class="lg:hidden flex items-center gap-2.5 mb-8">
                <div class="w-8 h-8 rounded-xl flex items-center justify-center"
                     style="background: linear-gradient(135deg, #7C3AED, #A855F7);">
                    <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                    </svg>
                </div>
                <span class="text-white font-bold text-base" style="font-family: 'Plus Jakarta Sans', sans-serif;">
                    NoteMaster <span style="color: #A78BFA;">AI</span>
                </span>
            </a>

            <div class="auth-card w-full max-w-md bg-white rounded-2xl shadow-2xl shadow-black/30 overflow-hidden">
                {{ $slot }}
            </div>
        </div>
    </div>

</body>
</html>