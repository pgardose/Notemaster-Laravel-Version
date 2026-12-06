<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="is-authenticated" content="{{ Auth::check() ? 'true' : 'false' }}">
    <meta name="description" content="NoteMaster AI — Turn your notes into clarity.">
    <title>NoteMaster AI</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans:    ['Inter', 'sans-serif'],
                        display: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50:  '#F5F3FF',
                            100: '#EDE9FE',
                            400: '#A78BFA',
                            500: '#8B5CF6',
                            600: '#7C3AED',
                            700: '#6D28D9',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        /* ── Design tokens ─────────────────────────── */
        :root {
            --surface:      #F8F7FF;
            --surface-card: #FFFFFF;
            --border:       #E8E5F0;
            --text-1:       #1A1433;
            --text-2:       #52506A;
            --text-3:       #9B98B0;
            --violet-600:   #7C3AED;
            --violet-700:   #6D28D9;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--surface);
            color: var(--text-1);
            -webkit-font-smoothing: antialiased;
        }

        /* ── App shell ─────────────────────────────── */
        .app-shell    { display: flex; height: 100dvh; overflow: hidden; }
        .sidebar      { width: 256px; flex-shrink: 0; display: flex; flex-direction: column; overflow: hidden;
                        background: linear-gradient(175deg, #0F0A1E 0%, #1A103A 60%, #13092E 100%); }
        .main-panel   { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        .main-content { flex: 1; overflow-y: auto; }

        /* ── Sidebar specifics ─────────────────────── */
        .sidebar-brand {
            border-bottom: 1px solid rgba(255,255,255,0.07);
        }

        .sidebar-label {
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.10em;
            text-transform: uppercase;
            color: rgba(255,255,255,0.25);
        }

        .sidebar-new-btn {
            background: rgba(124,58,237,0.9);
            border: 1px solid rgba(167,139,250,0.3);
            color: #fff;
            transition: all 0.15s ease;
        }
        .sidebar-new-btn:hover {
            background: #7C3AED;
            border-color: rgba(167,139,250,0.5);
            box-shadow: 0 0 20px rgba(124,58,237,0.4);
        }

        .sidebar-note-item {
            border-left: 2px solid transparent;
            border-radius: 0.5rem;
            transition: all 0.15s ease;
            cursor: pointer;
        }
        .sidebar-note-item:hover {
            background: rgba(255,255,255,0.07);
            border-left-color: #8B5CF6;
        }
        .sidebar-note-item .note-title {
            color: rgba(255,255,255,0.75);
            font-size: 0.8125rem;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sidebar-note-item .note-date {
            color: rgba(255,255,255,0.3);
            font-size: 0.7rem;
        }

        /* ── Sidebar user area ─────────────────────── */
        .sidebar-user {
            border-top: 1px solid rgba(255,255,255,0.07);
        }
        .sidebar-user-btn {
            border-radius: 0.75rem;
            transition: background 0.15s;
        }
        .sidebar-user-btn:hover { background: rgba(255,255,255,0.07); }

        /* ── Top nav bar ───────────────────────────── */
        .topbar {
            height: 52px;
            background: var(--surface-card);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            gap: 0.5rem;
            flex-shrink: 0;
        }
        .topbar-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.375rem 0.875rem;
            border-radius: 0.625rem;
            font-size: 0.8125rem;
            font-weight: 500;
            transition: all 0.15s;
            color: var(--text-2);
        }
        .topbar-btn:hover { background: var(--surface); color: var(--text-1); }
        .topbar-btn.active { background: #EDE9FE; color: #6D28D9; font-weight: 600; }

        /* ── Cards ─────────────────────────────────── */
        .nm-card {
            background: var(--surface-card);
            border: 1px solid var(--border);
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(26,20,51,0.06);
        }

        /* ── Tab switcher ──────────────────────────── */
        .tab-rail  { background: #F1EFF9; border-radius: 0.75rem; padding: 0.25rem; display: inline-flex; }
        .tab-item  { padding: 0.4rem 1rem; border-radius: 0.5rem; font-size: 0.8125rem; font-weight: 500;
                     color: var(--text-3); transition: all 0.15s; cursor: pointer; display: inline-flex; align-items: center; gap: 0.375rem; }
        .tab-item.active { background: #fff; color: var(--text-1); font-weight: 600; box-shadow: 0 1px 4px rgba(26,20,51,0.1); }

        /* ── Textarea ──────────────────────────────── */
        .nm-textarea {
            width: 100%;
            resize: none;
            border: 1.5px solid var(--border);
            border-radius: 0.875rem;
            background: #FAFAFE;
            padding: 1rem 1.125rem;
            font-size: 0.875rem;
            color: var(--text-1);
            line-height: 1.7;
            transition: border-color 0.15s, box-shadow 0.15s;
            outline: none;
            font-family: 'Inter', sans-serif;
        }
        .nm-textarea::placeholder { color: var(--text-3); }
        .nm-textarea:focus {
            border-color: #8B5CF6;
            box-shadow: 0 0 0 3px rgba(139,92,246,0.12);
        }

        /* ── Primary button ────────────────────────── */
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            background: var(--violet-600);
            color: #fff;
            font-weight: 600;
            font-size: 0.875rem;
            border-radius: 0.875rem;
            border: none;
            cursor: pointer;
            transition: all 0.15s;
            box-shadow: 0 2px 8px rgba(124,58,237,0.3);
        }
        .btn-primary:hover {
            background: var(--violet-700);
            box-shadow: 0 4px 16px rgba(124,58,237,0.4);
            transform: translateY(-1px);
        }
        .btn-primary:active { transform: translateY(0) scale(0.98); }
        .btn-primary:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }

        /* ── Secondary / ghost ─────────────────────── */
        .btn-ghost {
            display: inline-flex; align-items: center; gap: 0.5rem;
            padding: 0.625rem 1rem;
            border: 1.5px solid var(--border);
            border-radius: 0.75rem;
            font-size: 0.8125rem; font-weight: 500;
            color: var(--text-2);
            background: var(--surface-card);
            cursor: pointer; transition: all 0.15s;
        }
        .btn-ghost:hover { border-color: #C4B5FD; color: var(--text-1); background: #F5F3FF; }

        .btn-icon {
            width: 2.5rem; height: 2.5rem;
            display: inline-flex; align-items: center; justify-content: center;
            border: 1.5px solid var(--border);
            border-radius: 0.75rem;
            color: var(--text-3);
            background: var(--surface-card);
            cursor: pointer; transition: all 0.15s;
        }
        .btn-icon:hover { border-color: #C4B5FD; color: #7C3AED; background: #F5F3FF; }

        /* ── File drop zone ────────────────────────── */
        .drop-zone {
            border: 2px dashed var(--border);
            border-radius: 0.875rem;
            background: #FAFAFE;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 0.5rem; padding: 3.5rem 1.5rem;
            cursor: pointer; transition: all 0.2s;
        }
        .drop-zone:hover { border-color: #8B5CF6; background: #F5F3FF; }
        .drop-zone:hover .drop-icon { color: #7C3AED; }
        .drop-icon { color: var(--text-3); transition: color 0.2s; }

        /* ── Output panel headers ──────────────────── */
        .panel-hdr-original { background: #F8F7FF; border-bottom: 1px solid var(--border); }
        .panel-hdr-summary  { background: #EDE9FE; border-bottom: 1px solid #DDD6FE; }

        /* ── Note cards (grid) ─────────────────────── */
        .note-card {
            background: var(--surface-card);
            border: 1.5px solid var(--border);
            border-radius: 1rem;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .note-card:hover {
            border-color: #A78BFA;
            box-shadow: 0 6px 24px rgba(124,58,237,0.12);
            transform: translateY(-2px);
        }

        /* ── Spinner ───────────────────────────────── */
        .spinner {
            width: 40px; height: 40px;
            border: 3px solid #EDE9FE;
            border-top-color: #7C3AED;
            border-radius: 50%;
            animation: spin 0.75s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ── Scrollbar ─────────────────────────────── */
        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #DDD6FE; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #A78BFA; }
        .panel-scroll { scrollbar-width: thin; scrollbar-color: #DDD6FE transparent; }

        /* ── Quiz progress bar ─────────────────────── */
        #quizProgressBar { background: var(--violet-600); }

        /* ── Chat drawer ───────────────────────────── */
        #chatDrawer { transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1); }

        /* ── Misc ──────────────────────────────────── */
        .gradient-text {
            background: linear-gradient(135deg, #7C3AED 0%, #A855F7 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        input[type="search"]::-webkit-search-cancel-button { display: none; }
    </style>
</head>
<body>

<div class="app-shell">

    {{-- ════════════════════════════════════════
         SIDEBAR — dark indigo gradient
    ════════════════════════════════════════ --}}
    <aside class="sidebar">

        {{-- Brand --}}
        <div class="sidebar-brand px-4 py-3.5 flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 shadow-lg"
                 style="background: linear-gradient(135deg, #7C3AED, #A855F7);">
                <i data-lucide="brain-circuit" class="w-4 h-4 text-white"></i>
            </div>
            <span class="font-display font-bold text-[15px] tracking-tight text-white">
                NoteMaster <span class="gradient-text">AI</span>
            </span>
        </div>

        {{-- New Note --}}
        <div class="px-3 pt-3 pb-1">
            <button id="newNoteBtn"
                    class="sidebar-new-btn w-full flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-sm font-semibold">
                <i data-lucide="plus" class="w-4 h-4"></i>New Note
            </button>
        </div>

        {{-- History --}}
        <div class="px-4 pt-4 pb-1.5">
            <p class="sidebar-label">History</p>
        </div>

        <div id="sidebarNotesList" class="flex-1 overflow-y-auto px-3 space-y-0.5 panel-scroll">
            @auth
                <div id="sidebarLoading" class="flex items-center justify-center py-10">
                    <div class="spinner" style="width:20px;height:20px;border-width:2px;border-color:rgba(255,255,255,0.15);border-top-color:#8B5CF6;"></div>
                </div>
            @else
                <div class="text-center py-10 px-3">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center mx-auto mb-3"
                         style="background: rgba(255,255,255,0.06);">
                        <i data-lucide="lock" class="w-5 h-5" style="color:rgba(255,255,255,0.25);"></i>
                    </div>
                    <p class="text-xs leading-relaxed mb-3" style="color:rgba(255,255,255,0.35);">Sign in to save and view your note history</p>
                    <a href="/login" class="inline-block text-xs font-semibold px-3 py-1.5 rounded-lg text-white transition"
                       style="background:rgba(124,58,237,0.7);">Sign in</a>
                </div>
            @endauth
        </div>

        {{-- User area --}}
        <div class="sidebar-user px-3 py-3">
            @auth
                <div class="relative" id="userMenuWrapper">
                    <button id="userMenuBtn"
                            class="sidebar-user-btn w-full flex items-center gap-3 px-3 py-2.5 text-left">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-bold text-white shrink-0"
                             style="background: linear-gradient(135deg, #7C3AED, #A855F7);">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[13px] font-medium truncate" style="color:rgba(255,255,255,0.85);">{{ Auth::user()->name }}</p>
                            <p class="text-[11px] truncate" style="color:rgba(255,255,255,0.35);">{{ Auth::user()->email }}</p>
                        </div>
                        <i data-lucide="chevrons-up-down" class="w-3.5 h-3.5 shrink-0" style="color:rgba(255,255,255,0.3);"></i>
                    </button>

                    <div id="userMenu" class="hidden absolute bottom-full left-0 right-0 mb-2 bg-white border rounded-xl py-1.5 shadow-2xl z-50"
                         style="border-color: #E8E5F0; box-shadow: 0 20px 40px rgba(0,0,0,0.3);">
                        <div class="px-4 py-2.5 border-b mb-1" style="border-color: #F0EEF8;">
                            <p class="text-xs font-semibold text-slate-700 truncate">{{ Auth::user()->name }}</p>
                        </div>
                        <a href="/profile" class="flex items-center gap-2 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition">
                            <i data-lucide="user" class="w-3.5 h-3.5 text-slate-400"></i>Profile
                        </a>
                        <div class="border-t my-1" style="border-color: #F0EEF8;"></div>
                        <form method="POST" action="/logout">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-500 hover:bg-red-50 transition">
                                <i data-lucide="log-out" class="w-3.5 h-3.5"></i>Sign out
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="flex gap-2">
                    <a href="/login"
                       class="flex-1 text-center text-xs py-2 rounded-lg transition font-medium"
                       style="color:rgba(255,255,255,0.6); border:1px solid rgba(255,255,255,0.12);">Sign in</a>
                    <a href="/register"
                       class="flex-1 text-center text-xs py-2 rounded-lg font-semibold transition text-white"
                       style="background:rgba(124,58,237,0.85); border:1px solid rgba(167,139,250,0.3);">Sign up</a>
                </div>
            @endauth
        </div>

    </aside>


    {{-- ════════════════════════════════════════
         MAIN PANEL
    ════════════════════════════════════════ --}}
    <div class="main-panel">

        {{-- Top bar --}}
        <nav class="topbar">
            <button id="newNoteBtnTop" class="topbar-btn active">
                <i data-lucide="plus-circle" class="w-3.5 h-3.5"></i>New Note
            </button>
            <button id="myNotesBtnTop" class="topbar-btn">
                <i data-lucide="folder" class="w-3.5 h-3.5"></i>My Notes
            </button>

            <div class="flex-1"></div>

            @guest
                <span class="text-xs mr-2" style="color: var(--text-3);">Not saved in guest mode</span>
                <a href="/login" class="btn-ghost text-xs py-1.5 px-3">Sign in</a>
                <a href="/register" class="btn-primary text-xs py-1.5 px-3" style="box-shadow:none;">Sign up free</a>
            @endguest
            @auth
                <span class="text-xs" style="color: var(--text-3);">
                    Signed in as <span class="font-medium" style="color:var(--text-2);">{{ Auth::user()->name }}</span>
                </span>
            @endauth
        </nav>

        {{-- Flash messages --}}
        @if(session('success'))
            <div class="mx-6 mt-4 p-3 rounded-xl flex items-center gap-2.5 text-sm text-emerald-700"
                 style="background:#ECFDF5; border:1px solid #A7F3D0;">
                <i data-lucide="circle-check" class="w-4 h-4 text-emerald-500 shrink-0"></i>
                {{ session('success') }}
            </div>
        @endif

        {{-- ── Main content ── --}}
        <div class="main-content panel-scroll px-6 py-6" style="background: var(--surface);">
            <div class="max-w-5xl mx-auto">


            {{-- ══ NEW NOTE SECTION ══════════════════════════════════════ --}}
            <section id="newNoteSection">

                @guest
                <div class="mb-5 p-4 rounded-2xl flex items-start gap-3"
                     style="background:#F0EEFE; border:1px solid #DDD6FE;">
                    <i data-lucide="info" class="w-4 h-4 shrink-0 mt-0.5" style="color:#7C3AED;"></i>
                    <div>
                        <p class="text-sm font-medium" style="color:#5B21B6;">Using NoteMaster as a guest</p>
                        <p class="text-xs mt-0.5" style="color:#7C3AED;">Summaries won't be saved.
                            <a href="/register" class="underline hover:opacity-80 font-semibold">Create a free account</a> to keep your notes.
                        </p>
                    </div>
                </div>
                @endguest

                {{-- Input card --}}
                <div class="nm-card p-6 mb-5">
                    <div class="flex items-center justify-between mb-5">
                        <h2 class="font-display font-bold text-xl" style="color:var(--text-1);">Summarize Notes</h2>

                        {{-- Tab switcher --}}
                        <div class="tab-rail">
                            <button id="textTabBtn" class="tab-item active">
                                <i data-lucide="type" class="w-3.5 h-3.5"></i>Text
                            </button>
                            <button id="fileTabBtn" class="tab-item">
                                <i data-lucide="file-up" class="w-3.5 h-3.5"></i>File
                            </button>
                        </div>
                    </div>

                    {{-- Text input --}}
                    <div id="textInput">
                        <textarea id="notesInput" rows="8"
                                  placeholder="Paste your study notes here…"
                                  class="nm-textarea"></textarea>
                        <div class="flex justify-end mt-1.5">
                            <span class="text-xs" style="color:var(--text-3);">
                                <span id="charCounter">0</span> / 50,000
                            </span>
                        </div>
                    </div>

                    {{-- File input --}}
                    <div id="fileInput" class="hidden">
                        <label class="drop-zone group">
                            <i data-lucide="upload-cloud" class="w-10 h-10 drop-icon"></i>
                            <span class="text-sm font-medium" style="color:var(--text-2);">Click to upload PDF or TXT</span>
                            <span class="text-xs" style="color:var(--text-3);">Up to 16 MB</span>
                            <input type="file" id="fileUpload" class="hidden" accept=".pdf,.txt">
                        </label>
                        <p id="fileName" class="text-sm text-center mt-3" style="color:var(--text-2);"></p>
                    </div>

                    <button id="summarizeBtn" class="btn-primary w-full mt-4">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                        Summarize with AI
                    </button>
                </div>

                {{-- Loading --}}
                <div id="loading" class="hidden nm-card p-14 flex flex-col items-center gap-4">
                    <div class="spinner"></div>
                    <p class="text-sm font-medium" style="color:var(--text-2);">Analyzing your notes…</p>
                </div>

                {{-- Error --}}
                <div id="errorSection" class="hidden p-4 rounded-2xl flex items-start gap-3 mb-4"
                     style="background:#FEF2F2; border:1px solid #FECACA;">
                    <i data-lucide="alert-circle" class="w-4 h-4 text-red-400 shrink-0 mt-0.5"></i>
                    <p id="errorMessage" class="text-red-600 text-sm"></p>
                </div>

                {{-- Output --}}
                <div id="outputSection" class="hidden mt-5">

                    {{-- View toggle --}}
                    <div class="tab-rail mb-4">
                        <button id="sideBySideBtn" class="tab-item active">
                            <i data-lucide="columns-2" class="w-3.5 h-3.5"></i>Side by Side
                        </button>
                        <button id="summaryOnlyBtn" class="tab-item">
                            <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>Summary Only
                        </button>
                    </div>

                    {{-- Content panels --}}
                    <div class="flex gap-4">
                        <div id="originalPanel" class="flex-1 nm-card overflow-hidden">
                            <div class="panel-hdr-original flex items-center gap-2 px-5 py-3">
                                <i data-lucide="file-text" class="w-4 h-4" style="color:var(--text-3);"></i>
                                <span class="text-sm font-semibold" style="color:var(--text-2);">Original Text</span>
                            </div>
                            <div id="originalPanelText"
                                 class="p-5 text-sm leading-relaxed whitespace-pre-wrap panel-scroll overflow-y-auto max-h-96"
                                 style="color:var(--text-2);"></div>
                        </div>

                        <div id="summaryPanel" class="flex-1 nm-card overflow-hidden">
                            <div class="panel-hdr-summary flex items-center gap-2 px-5 py-3">
                                <i data-lucide="sparkles" class="w-4 h-4" style="color:#7C3AED;"></i>
                                <span class="text-sm font-semibold" style="color:#6D28D9;">AI Summary</span>
                            </div>
                            <div id="summaryPanelText"
                                 class="p-5 text-sm leading-relaxed panel-scroll overflow-y-auto max-h-96"
                                 style="color:var(--text-1);"></div>
                        </div>
                    </div>

                    {{-- Action row --}}
                    <div class="flex items-center gap-2.5 mt-4">
                        @auth
                        <button id="saveNoteBtn"
                                class="flex-1 inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                                       text-sm font-semibold text-white transition-all
                                       bg-emerald-500 hover:bg-emerald-600 shadow-sm hover:shadow-emerald-200 hover:-translate-y-0.5">
                            <i data-lucide="bookmark" class="w-4 h-4"></i>Save Note
                        </button>
                        @endauth
                        <button id="copyBtn" class="btn-icon" title="Copy summary">
                            <i data-lucide="copy" class="w-4 h-4"></i>
                        </button>
                        <button id="aiChatBtn" class="btn-primary px-5 py-2.5" style="border-radius:0.75rem;">
                            <i data-lucide="message-circle" class="w-4 h-4"></i>AI Chat
                        </button>
                    </div>

                    {{-- Save form --}}
                    @auth
                    <div id="saveForm" class="hidden mt-4 nm-card p-5">
                        <label class="block text-sm font-semibold mb-2" style="color:var(--text-2);">Note title</label>
                        <input type="text" id="noteTitleInput" placeholder="e.g. Chapter 4 — Cell Biology"
                               class="w-full rounded-xl px-4 py-2.5 text-sm outline-none transition"
                               style="border:1.5px solid var(--border); background:#FAFAFE; color:var(--text-1);"
                               onfocus="this.style.borderColor='#8B5CF6'; this.style.boxShadow='0 0 0 3px rgba(139,92,246,0.12)'"
                               onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none'">
                        <button id="confirmSaveBtn"
                                class="btn-primary w-full mt-3">
                            <i data-lucide="save" class="w-4 h-4"></i>Save to my notes
                        </button>
                    </div>
                    @endauth

                    {{-- Tags --}}
                    @auth
                    <div id="tagSection" class="hidden mt-4 nm-card p-5">
                        <h3 class="text-sm font-semibold mb-3" style="color:var(--text-2);">Add Tags</h3>
                        <div class="flex gap-2">
                            <select id="tagSelect"
                                    class="flex-1 rounded-xl px-3 py-2 text-sm outline-none transition"
                                    style="border:1.5px solid var(--border); background:#fff; color:var(--text-2);">
                                <option value="">Select a tag…</option>
                            </select>
                            <button id="addTagBtn" class="btn-primary px-4 py-2" style="border-radius:0.75rem; font-size:0.8125rem; box-shadow:none;">Add</button>
                            <button id="newTagBtn" class="btn-ghost px-4 py-2" style="font-size:0.8125rem;">+ New</button>
                        </div>
                        <div id="selectedTags" class="flex flex-wrap gap-2 mt-3"></div>
                    </div>
                    @endauth
                </div>

            </section>


            {{-- ══ MY NOTES SECTION ══════════════════════════════════════ --}}
            <section id="myNotesSection" class="hidden">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                    <h2 class="font-display font-bold text-2xl" style="color:var(--text-1);">My Notes</h2>
                    <div class="flex gap-3">
                        <div class="relative">
                            <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2" style="color:var(--text-3);"></i>
                            <input type="text" id="searchInput" placeholder="Search notes…"
                                   class="rounded-xl py-2 pl-9 pr-4 text-sm outline-none transition"
                                   style="border:1.5px solid var(--border); background:#fff; color:var(--text-1); width:200px;"
                                   onfocus="this.style.borderColor='#8B5CF6'; this.style.boxShadow='0 0 0 3px rgba(139,92,246,0.1)'"
                                   onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none'">
                        </div>
                        <select id="tagFilter"
                                class="rounded-xl px-4 py-2 text-sm outline-none"
                                style="border:1.5px solid var(--border); background:#fff; color:var(--text-2);">
                            <option value="">All Tags</option>
                        </select>
                    </div>
                </div>

                @guest
                <div class="nm-card p-14 text-center">
                    <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-5"
                         style="background:#F5F3FF;">
                        <i data-lucide="lock" class="w-7 h-7" style="color:#A78BFA;"></i>
                    </div>
                    <h3 class="text-xl font-bold mb-2" style="color:var(--text-1);">Notes aren't saved for guests</h3>
                    <p class="mb-6 max-w-xs mx-auto" style="color:var(--text-3);">Create a free account to permanently save and organize your AI summaries.</p>
                    <div class="flex gap-3 justify-center">
                        <a href="/register" class="btn-primary px-6">Sign up free</a>
                        <a href="/login" class="btn-ghost px-6">Sign in</a>
                    </div>
                </div>
                @endguest

                @auth
                    <div id="notesGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
                    <div id="emptyState" class="hidden text-center py-20">
                        <div class="w-20 h-20 rounded-2xl flex items-center justify-center mx-auto mb-5"
                             style="background:#F5F3FF;">
                            <i data-lucide="library" class="w-9 h-9" style="color:#A78BFA;"></i>
                        </div>
                        <h3 class="text-xl font-bold mb-2" style="color:var(--text-1);">No notes yet</h3>
                        <p style="color:var(--text-3);">Summarize your first set of notes to get started.</p>
                        <button onclick="showNewNoteSection()"
                                class="mt-5 text-sm font-semibold transition"
                                style="color:#7C3AED;">
                            Create your first note →
                        </button>
                    </div>
                @endauth
            </section>


            </div>
        </div>{{-- end main-content --}}
    </div>{{-- end main-panel --}}
</div>{{-- end app-shell --}}


{{-- ══════════════════════════════════════════
     NOTE DETAIL MODAL
══════════════════════════════════════════ --}}
<div id="noteModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4"
     style="background:rgba(15,10,30,0.55); backdrop-filter:blur(6px);">
    <div class="bg-white rounded-2xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden"
         style="border:1px solid #E8E5F0; box-shadow:0 40px 80px rgba(15,10,30,0.3);">

        {{-- Modal header --}}
        <div class="flex items-start justify-between px-6 py-5 shrink-0" style="border-bottom:1px solid var(--border);">
            <div>
                <h2 id="modalTitle" class="text-xl font-bold" style="color:var(--text-1); font-family:'Plus Jakarta Sans',sans-serif;"></h2>
                <div id="modalTags" class="flex flex-wrap gap-2 mt-2"></div>
            </div>
            <div class="flex items-center gap-1.5 ml-4 shrink-0">
                <button id="deleteNoteBtn" class="btn-icon w-9 h-9 hover:border-red-200 hover:bg-red-50 hover:text-red-500"
                        title="Delete note">
                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                </button>
                <button id="closeModal" class="btn-icon w-9 h-9" title="Close">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        {{-- View toggle --}}
        <div class="px-6 py-3 shrink-0" style="background:#F8F7FF; border-bottom:1px solid var(--border);">
            <div class="tab-rail">
                <button id="modalSideBySideBtn" class="tab-item active">
                    <i data-lucide="columns-2" class="w-3.5 h-3.5"></i>Side by Side
                </button>
                <button id="modalSummaryOnlyBtn" class="tab-item">
                    <i data-lucide="check-circle" class="w-3.5 h-3.5"></i>Summary Only
                </button>
            </div>
        </div>

        {{-- Content panels --}}
        <div class="flex gap-4 p-5 flex-1 min-h-0" style="background:#F8F7FF;">
            <div id="modalOriginalPanel" class="flex-1 flex flex-col nm-card overflow-hidden min-h-0">
                <div class="panel-hdr-original flex items-center gap-2 px-5 py-3 shrink-0">
                    <i data-lucide="file-text" class="w-4 h-4" style="color:var(--text-3);"></i>
                    <span class="text-sm font-semibold" style="color:var(--text-2);">Original Text</span>
                </div>
                <div id="modalOriginalText"
                     class="p-5 text-sm leading-relaxed whitespace-pre-wrap panel-scroll overflow-y-auto flex-1"
                     style="color:var(--text-2);"></div>
            </div>

            <div class="flex-1 flex flex-col nm-card overflow-hidden min-h-0">
                <div class="panel-hdr-summary flex items-center gap-2 px-5 py-3 shrink-0">
                    <i data-lucide="sparkles" class="w-4 h-4" style="color:#7C3AED;"></i>
                    <span class="text-sm font-semibold" style="color:#6D28D9;">AI Summary</span>
                </div>
                <div id="modalSummaryContent"
                     class="p-5 text-sm leading-relaxed panel-scroll overflow-y-auto flex-1"
                     style="color:var(--text-1);"></div>
            </div>
        </div>

        {{-- Quiz container --}}
        <div id="quizContainer"
             class="hidden flex-col flex-1 min-h-0 px-5 pb-5 pt-4 gap-4 overflow-y-auto panel-scroll"
             style="background:#F8F7FF;">

            <div class="flex items-center justify-between">
                <div>
                    <p id="quizProgress" class="text-sm font-semibold" style="color:var(--text-1);">Question 1 of 5</p>
                    <div class="mt-1.5 h-1.5 w-48 rounded-full overflow-hidden" style="background:#EDE9FE;">
                        <div id="quizProgressBar" class="h-full rounded-full transition-all duration-300" style="width:0%;"></div>
                    </div>
                </div>
                <button id="closeQuizBtn" class="btn-ghost text-xs py-1.5">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>Back to Note
                </button>
            </div>

            <div id="quizQuestionCard" class="nm-card p-6 flex flex-col gap-5">
                <p id="quizQuestionText" class="font-semibold text-lg leading-relaxed" style="color:var(--text-1);"></p>
                <div id="quizOptions" class="flex flex-col gap-3"></div>
                <div class="flex justify-end">
                    <button id="quizNextBtn" class="hidden btn-primary px-5 py-2.5" style="border-radius:0.75rem;">
                        Next <i data-lucide="arrow-right" class="w-4 h-4 inline ml-1"></i>
                    </button>
                </div>
            </div>

            <div id="quizScoreCard" class="hidden nm-card p-10 flex flex-col items-center gap-3 text-center">
                <div id="quizScoreIcon" class="text-5xl"></div>
                <p id="quizScoreText" class="text-2xl font-bold mt-1" style="color:var(--text-1); font-family:'Plus Jakarta Sans',sans-serif;"></p>
                <p id="quizScoreSubtext" class="text-sm" style="color:var(--text-3);"></p>
                <div class="flex gap-3 mt-5">
                    <button id="quizRetryBtn" class="btn-primary px-5 py-2.5" style="border-radius:0.75rem;">
                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>Try Again
                    </button>
                    <button id="quizExitBtn" class="btn-ghost px-5 py-2.5">
                        <i data-lucide="file-text" class="w-4 h-4"></i>Back to Note
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal footer --}}
        <div class="flex items-center gap-3 px-5 py-4 shrink-0" style="border-top:1px solid var(--border); background:#fff;">
            <button id="modalCopyBtn" class="btn-icon" title="Copy summary">
                <i data-lucide="copy" class="w-4 h-4"></i>
            </button>

            <div id="modalQuizChatBtns" class="flex items-center gap-2.5 ml-auto">
                <button id="generateQuizBtn" class="btn-primary px-5 py-2.5" style="border-radius:0.75rem;">
                    <i id="quizBtnIcon" data-lucide="list-checks" class="w-4 h-4"></i>
                    <svg id="quizBtnSpinner" class="hidden w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span id="quizBtnLabel">Generate Quiz</span>
                </button>

                <button id="modalAiChatBtn" class="btn-primary px-5 py-2.5" style="border-radius:0.75rem; background:#4F46E5;">
                    <i data-lucide="message-circle" class="w-4 h-4"></i>AI Chat
                </button>
            </div>

            <button id="closeModalBtn" class="btn-ghost px-5 py-2.5">Close</button>
        </div>
    </div>
</div>


{{-- ══════════════════════════════════════════
     CREATE TAG MODAL
══════════════════════════════════════════ --}}
<div id="createTagModal" class="hidden fixed inset-0 z-50 flex items-center justify-center"
     style="background:rgba(15,10,30,0.55); backdrop-filter:blur(6px);">
    <div class="bg-white rounded-2xl p-7 max-w-sm w-full mx-4"
         style="border:1px solid #E8E5F0; box-shadow:0 30px 60px rgba(15,10,30,0.3);">

        <h3 class="text-xl font-bold mb-5" style="color:var(--text-1); font-family:'Plus Jakarta Sans',sans-serif;">New Tag</h3>

        <div class="space-y-4">
            <div>
                <label class="block text-sm font-medium mb-1.5" style="color:var(--text-2);">Name</label>
                <input type="text" id="newTagName" placeholder="e.g. Biology, Chapter 4"
                       class="w-full rounded-xl px-4 py-2.5 text-sm outline-none transition"
                       style="border:1.5px solid var(--border); background:#FAFAFE;"
                       onfocus="this.style.borderColor='#8B5CF6'; this.style.boxShadow='0 0 0 3px rgba(139,92,246,0.12)'"
                       onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none'">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1.5" style="color:var(--text-2);">Color</label>
                <div class="flex gap-2">
                    <input type="color" id="newTagColor" value="#7C3AED"
                           class="w-12 h-10 rounded-lg cursor-pointer" style="border:1px solid var(--border);">
                    <input type="text" id="newTagColorHex" value="#7C3AED"
                           class="flex-1 rounded-xl px-4 py-2 text-sm font-mono outline-none"
                           style="border:1.5px solid var(--border); background:#FAFAFE;">
                </div>
            </div>
        </div>

        <div class="flex gap-3 mt-6">
            <button id="cancelTagBtn" class="btn-ghost flex-1 justify-center">Cancel</button>
            <button id="createTagBtn" class="btn-primary flex-1">Create tag</button>
        </div>
    </div>
</div>


{{-- ══════════════════════════════════════════
     AI CHAT DRAWER
══════════════════════════════════════════ --}}
<div id="chatDrawerOverlay" class="hidden fixed inset-0 z-[60]"
     style="background:rgba(15,10,30,0.4); backdrop-filter:blur(4px);"></div>

<div id="chatDrawer"
     class="fixed top-0 right-0 bottom-0 z-[70] w-full max-w-md flex flex-col bg-white translate-x-full"
     style="border-left:1px solid var(--border); box-shadow:-20px 0 60px rgba(15,10,30,0.15);">

    {{-- Drawer header --}}
    <div class="flex items-center justify-between px-5 py-4 shrink-0" style="border-bottom:1px solid var(--border);">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl flex items-center justify-center"
                 style="background:linear-gradient(135deg,#7C3AED,#A855F7);">
                <i data-lucide="sparkles" class="w-4 h-4 text-white"></i>
            </div>
            <span id="chatDrawerTitle" class="font-semibold text-sm" style="color:var(--text-1);">Ask AI</span>
        </div>
        <button id="chatDrawerClose" class="btn-icon w-8 h-8">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    </div>

    {{-- Messages --}}
    <div id="drawerMessages" class="flex-1 overflow-y-auto p-5 panel-scroll" style="background:var(--surface);">
        <p class="text-sm text-center py-10" style="color:var(--text-3);">Ask anything about your summary!</p>
    </div>

    {{-- Input --}}
    <div class="p-4 shrink-0" style="border-top:1px solid var(--border); background:#fff;">
        <div class="flex gap-2 items-end rounded-xl px-3 py-2 transition"
             style="border:1.5px solid var(--border); background:#FAFAFE;"
             onfocusin="this.style.borderColor='#8B5CF6'; this.style.boxShadow='0 0 0 3px rgba(139,92,246,0.1)'"
             onfocusout="this.style.borderColor='var(--border)'; this.style.boxShadow='none'">
            <textarea id="drawerChatInput" rows="1"
                      placeholder="Ask a question…"
                      class="flex-1 bg-transparent text-sm placeholder-slate-400 resize-none focus:outline-none py-1.5 px-1 panel-scroll"
                      style="color:var(--text-1); max-height:8rem; overflow-y:auto;"
                      oninput="this.style.height='auto';this.style.height=this.scrollHeight+'px'"></textarea>
            <button id="drawerSendBtn"
                    class="w-9 h-9 rounded-xl flex items-center justify-center text-white shrink-0 transition-all disabled:opacity-50"
                    style="background:#7C3AED;">
                <i data-lucide="send" class="w-4 h-4"></i>
            </button>
        </div>
        <p class="text-xs text-center mt-2" style="color:var(--text-3);">Enter to send · Shift+Enter for new line</p>
    </div>
</div>


<script src="{{ asset('js/script.js') }}"></script>
<script>
    // User menu toggle
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userMenu    = document.getElementById('userMenu');
    if (userMenuBtn && userMenu) {
        userMenuBtn.addEventListener('click', () => userMenu.classList.toggle('hidden'));
        document.addEventListener('click', (e) => {
            if (!document.getElementById('userMenuWrapper')?.contains(e.target))
                userMenu.classList.add('hidden');
        });
    }

    // Top bar buttons
    document.getElementById('newNoteBtnTop')?.addEventListener('click', showNewNoteSection);
    document.getElementById('myNotesBtnTop')?.addEventListener('click', showMyNotesSection);

    // Lucide icons
    if (typeof lucide !== 'undefined') lucide.createIcons();
</script>
</body>
</html>