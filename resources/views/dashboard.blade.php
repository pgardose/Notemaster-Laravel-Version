{{--
  NoteMaster AI — Dashboard (Breeze layout version)
  FILE LOCATION: resources/views/dashboard.blade.php
  Extends: resources/views/layouts/notemaster.blade.php
--}}

<x-notemaster-layout>
    <x-slot name="heading">New Note</x-slot>

    <style>
        :root {
            --violet-600: #7C3AED;
            --violet-700: #6D28D9;
            --surface:    #F8F7FF;
            --border:     #E8E5F0;
            --text-1:     #1A1433;
            --text-2:     #52506A;
            --text-3:     #9B98B0;
        }

        .nm-card {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 1rem;
            box-shadow: 0 1px 3px rgba(26,20,51,0.06);
        }

        .nm-textarea {
            width: 100%; resize: none;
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

        .tab-rail  { background: #F1EFF9; border-radius: 0.75rem; padding: 0.25rem; display: inline-flex; }
        .tab-item  { padding: 0.4rem 1rem; border-radius: 0.5rem; font-size: 0.8125rem; font-weight: 500;
                     color: var(--text-3); transition: all 0.15s; cursor: pointer; display: inline-flex; align-items: center; gap: 0.375rem; border: none; background: none; }
        .tab-item.active { background: #fff; color: var(--text-1); font-weight: 600; box-shadow: 0 1px 4px rgba(26,20,51,0.1); }

        .btn-primary {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            background: var(--violet-600);
            color: #fff; font-weight: 600; font-size: 0.875rem;
            border-radius: 0.875rem; border: none; cursor: pointer;
            transition: all 0.15s;
            box-shadow: 0 2px 8px rgba(124,58,237,0.3);
        }
        .btn-primary:hover { background: var(--violet-700); box-shadow: 0 4px 16px rgba(124,58,237,0.4); transform: translateY(-1px); }
        .btn-primary:active { transform: translateY(0) scale(0.98); }
        .btn-primary:disabled { opacity: 0.55; cursor: not-allowed; transform: none; }

        .btn-ghost {
            display: inline-flex; align-items: center; gap: 0.5rem;
            padding: 0.625rem 1rem;
            border: 1.5px solid var(--border); border-radius: 0.75rem;
            font-size: 0.8125rem; font-weight: 500;
            color: var(--text-2); background: #fff;
            cursor: pointer; transition: all 0.15s;
        }
        .btn-ghost:hover { border-color: #C4B5FD; color: var(--text-1); background: #F5F3FF; }

        .drop-zone {
            border: 2px dashed var(--border); border-radius: 0.875rem;
            background: #FAFAFE;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 0.5rem; padding: 3.5rem 1.5rem; cursor: pointer; transition: all 0.2s;
        }
        .drop-zone:hover { border-color: #8B5CF6; background: #F5F3FF; }
        .drop-zone:hover .drop-icon { color: #7C3AED; }
        .drop-icon { color: var(--text-3); transition: color 0.2s; }

        .panel-hdr-original { background: #F8F7FF; border-bottom: 1px solid var(--border); }
        .panel-hdr-summary  { background: #EDE9FE; border-bottom: 1px solid #DDD6FE; }

        ::-webkit-scrollbar { width: 5px; }
        ::-webkit-scrollbar-thumb { background: #DDD6FE; border-radius: 10px; }
    </style>

    <div class="max-w-4xl mx-auto px-6 py-8">

        {{-- Welcome banner --}}
        @if (session('greeting') || Auth::user()->wasRecentlyCreated ?? false)
        <div class="mb-6 rounded-xl flex items-center gap-2.5 px-4 py-3 text-sm font-medium"
             style="background:#ECFDF5; border:1px solid #A7F3D0; color:#065F46;">
            <svg class="w-4 h-4 shrink-0 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            {{ session('greeting', 'Welcome to NoteMaster AI!') }}
        </div>
        @endif

        {{-- ── Summarize Card ──────────────────────────────────────────── --}}
        <div class="nm-card overflow-hidden">

            {{-- Card header --}}
            <div class="flex items-center justify-between px-6 pt-5 pb-4">
                <h2 class="text-base font-semibold" style="color:var(--text-1);">Summarize Notes</h2>

                {{-- Tab switcher --}}
                <div x-data="{ tab: '{{ old('input_type', 'text') }}' }">
                    <div class="tab-rail">
                        <button type="button" @click="tab = 'text'"
                                :class="tab === 'text' ? 'active' : ''"
                                class="tab-item focus-visible:ring-2 focus-visible:ring-violet-500 focus:outline-none">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7" />
                            </svg>
                            Text
                        </button>
                        <button type="button" @click="tab = 'file'"
                                :class="tab === 'file' ? 'active' : ''"
                                class="tab-item focus-visible:ring-2 focus-visible:ring-violet-500 focus:outline-none">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                            File
                        </button>
                    </div>

                    {{-- Form --}}
                    <form method="POST" action="{{ route('notes.summarize') }}" enctype="multipart/form-data"
                          class="px-6 pb-5">
                        @csrf

                        {{-- Text tab --}}
                        <div x-show="tab === 'text'" x-transition>
                            <textarea
                                name="notes_text" rows="7" maxlength="50000"
                                placeholder="Paste your study notes here…"
                                class="nm-textarea mt-4"
                                x-ref="textarea"
                                @input="charCount = $el.value.length"
                            >{{ old('notes_text') }}</textarea>
                            <div class="mt-1.5 text-right text-xs" style="color:var(--text-3);">
                                <span x-text="charCount ?? {{ strlen(old('notes_text', '')) }}">{{ strlen(old('notes_text', '')) }}</span> / 50,000
                            </div>
                        </div>

                        {{-- File tab --}}
                        <div x-show="tab === 'file'" x-transition x-cloak>
                            <label class="drop-zone group mt-4">
                                <svg class="w-8 h-8 drop-icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                                </svg>
                                <span class="text-sm font-medium" style="color:var(--text-2);">Click to upload a PDF or .txt file</span>
                                <span class="text-xs" style="color:var(--text-3);">Max 10 MB</span>
                                <input type="file" name="notes_file" accept=".pdf,.txt" class="sr-only">
                            </label>
                        </div>

                        <input type="hidden" name="input_type" :value="tab">

                        <button type="submit" class="btn-primary w-full mt-4">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                            </svg>
                            Summarize with AI
                        </button>
                    </form>
                </div>
            </div>
        </div>


        {{-- ── Summary output card (shown after summarize) ──────────────── --}}
        @isset($summary)
        <div class="nm-card mt-6 overflow-hidden">

            {{-- Output header --}}
            <div class="flex items-center justify-between px-6 pt-5 pb-4">
                <div>
                    <h2 class="text-base font-semibold" style="color:var(--text-1);">
                        {{ $noteTitle ?? 'Summary' }}
                    </h2>
                    <p class="text-xs mt-0.5" style="color:var(--text-3);">Generated just now</p>
                </div>

                {{-- View toggle --}}
                <div x-data="{ view: 'split' }" class="flex flex-col items-end gap-3">
                    <div class="tab-rail">
                        <button type="button" @click="view = 'split'"
                                :class="view === 'split' ? 'active' : ''"
                                class="tab-item">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125Z" />
                            </svg>
                            Side by Side
                        </button>
                        <button type="button" @click="view = 'summary'"
                                :class="view === 'summary' ? 'active' : ''"
                                class="tab-item">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            Summary Only
                        </button>
                    </div>

                    {{-- Content panels --}}
                    <div class="flex gap-4 w-full px-6 pb-5">
                        {{-- Original --}}
                        <div x-show="view === 'split'" x-transition class="flex-1 nm-card overflow-hidden">
                            <div class="panel-hdr-original flex items-center gap-2 px-5 py-3">
                                <svg class="w-4 h-4" style="color:var(--text-3);" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                                <span class="text-sm font-semibold" style="color:var(--text-2);">Original Text</span>
                            </div>
                            <div class="p-5 text-sm leading-relaxed overflow-y-auto max-h-80 whitespace-pre-wrap"
                                 style="color:var(--text-2);">{{ $original }}</div>
                        </div>

                        {{-- Summary --}}
                        <div class="flex-1 nm-card overflow-hidden">
                            <div class="panel-hdr-summary flex items-center gap-2 px-5 py-3">
                                <svg class="w-4 h-4" style="color:#7C3AED;" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                                </svg>
                                <span class="text-sm font-semibold" style="color:#6D28D9;">AI Summary</span>
                            </div>
                            <div class="p-5 text-sm leading-relaxed overflow-y-auto max-h-80"
                                 style="color:var(--text-1);">{{ $summary }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Action row --}}
            <div class="flex items-center gap-3 px-6 pb-5 border-t pt-4" style="border-color:var(--border);">
                {{-- Save form --}}
                @isset($savedNote)
                    <span class="text-sm font-medium text-emerald-600 flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        Saved
                    </span>
                @else
                    <form method="POST" action="{{ route('notes.store') }}" class="flex items-center gap-2 flex-1">
                        @csrf
                        <input type="hidden" name="summary"  value="{{ $summary }}">
                        <input type="hidden" name="original" value="{{ $original }}">
                        <input type="text" name="title"
                               placeholder="Note title…"
                               value="{{ old('title', $noteTitle) }}"
                               class="flex-1 rounded-xl px-4 py-2.5 text-sm outline-none transition"
                               style="border:1.5px solid var(--border); background:#FAFAFE;"
                               onfocus="this.style.borderColor='#8B5CF6'; this.style.boxShadow='0 0 0 3px rgba(139,92,246,0.12)'"
                               onblur="this.style.borderColor='var(--border)'; this.style.boxShadow='none'">
                        <button type="submit" class="btn-primary px-4 py-2.5 shrink-0" style="font-size:0.8125rem; border-radius:0.75rem; box-shadow:none;">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z" />
                            </svg>
                            Save
                        </button>
                    </form>
                @endisset

                {{-- AI Chat --}}
                <button
                    type="button"
                    @click="$dispatch('open-ai-chat')"
                    class="btn-ghost shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                    </svg>
                    AI Chat
                </button>
            </div>

            {{-- Tags section --}}
            <div class="px-6 pb-6 border-t pt-4" style="border-color:var(--border);">
                <p class="text-xs font-semibold uppercase tracking-wider mb-3" style="color:var(--text-3);">Add Tags</p>
                <div class="flex items-center gap-2">
                    <select name="tag_id"
                            class="flex-1 rounded-xl px-3 py-2.5 text-sm outline-none transition"
                            style="border:1.5px solid var(--border); background:#fff; color:var(--text-2);">
                        <option value="">Select a tag…</option>
                        @foreach ($tags ?? [] as $tag)
                            <option value="{{ $tag->id }}">{{ $tag->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn-primary px-4 py-2 shrink-0"
                            style="border-radius:0.75rem; font-size:0.8125rem; box-shadow:none;">Add</button>
                    <button type="button" class="btn-ghost px-4 py-2 shrink-0" style="font-size:0.8125rem;">+ New</button>
                </div>
            </div>
        </div>
        @endisset

    </div>

    {{-- ── AI Chat Drawer ──────────────────────────────────────────────── --}}
    @push('modals')
    <div
        x-data="{ open: false }"
        @open-ai-chat.window="open = true"
        @keydown.escape.window="open = false"
        x-cloak
    >
        {{-- Backdrop --}}
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="open = false"
            class="fixed inset-0 z-40"
            style="background:rgba(15,10,30,0.45); backdrop-filter:blur(4px);"
            aria-hidden="true"
        ></div>

        {{-- Slide-out panel --}}
        <aside
            x-show="open"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="translate-x-full opacity-0"
            x-transition:enter-end="translate-x-0 opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-x-0 opacity-100"
            x-transition:leave-end="translate-x-full opacity-0"
            class="fixed right-0 top-0 z-50 flex h-full w-96 flex-col bg-white"
            style="border-left:1px solid #E8E5F0; box-shadow:-20px 0 60px rgba(15,10,30,0.15);"
            role="dialog" aria-modal="true" aria-label="Ask AI"
        >
            {{-- Header --}}
            <header class="flex items-center justify-between px-5 py-4 shrink-0"
                    style="border-bottom:1px solid #E8E5F0;">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl flex items-center justify-center"
                         style="background:linear-gradient(135deg,#7C3AED,#A855F7);">
                        <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                        </svg>
                    </div>
                    <h2 class="text-sm font-semibold" style="color:#1A1433;">Ask AI</h2>
                </div>
                <button @click="open = false"
                        class="w-8 h-8 flex items-center justify-center rounded-lg transition"
                        style="color:#9B98B0;"
                        aria-label="Close"
                        onmouseover="this.style.background='#F8F7FF'; this.style.color='#52506A';"
                        onmouseout="this.style.background=''; this.style.color='#9B98B0';">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </header>

            {{-- Messages --}}
            <div id="ai-chat-messages"
                 class="flex-1 overflow-y-auto px-5 py-4 space-y-4 text-sm"
                 style="background:#F8F7FF; color:#52506A;">
                <p class="text-center pt-8 text-sm" style="color:#9B98B0;">Ask anything about your summary!</p>
            </div>

            {{-- Input --}}
            <div class="shrink-0 px-4 py-3" style="border-top:1px solid #E8E5F0; background:#fff;">
                <div class="flex items-end gap-2 rounded-xl px-3 py-2 transition"
                     style="border:1.5px solid #E8E5F0; background:#FAFAFE;"
                     onfocusin="this.style.borderColor='#8B5CF6'; this.style.boxShadow='0 0 0 3px rgba(139,92,246,0.1)'"
                     onfocusout="this.style.borderColor='#E8E5F0'; this.style.boxShadow='none'">
                    <textarea
                        id="ai-chat-input" rows="1"
                        placeholder="Ask a question…"
                        class="flex-1 resize-none bg-transparent text-sm focus:outline-none leading-relaxed"
                        style="min-height:1.5rem; max-height:8rem; color:#1A1433;"
                        oninput="this.style.height='auto';this.style.height=this.scrollHeight+'px'"
                    ></textarea>
                    <button
                        onclick="/* wire to AJAX send handler */"
                        class="shrink-0 flex items-center justify-center h-8 w-8 rounded-lg text-white transition active:scale-95"
                        style="background:#7C3AED;"
                        aria-label="Send"
                        onmouseover="this.style.background='#6D28D9'"
                        onmouseout="this.style.background='#7C3AED'"
                    >
                        <svg class="w-4 h-4 rotate-90" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                        </svg>
                    </button>
                </div>
                <p class="mt-1.5 text-center text-xs" style="color:#9B98B0;">Enter to send · Shift+Enter for new line</p>
            </div>
        </aside>
    </div>
    @endpush

</x-notemaster-layout>