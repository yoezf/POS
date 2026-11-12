<x-app-layout title="Tanya AI">
    <div class="mx-auto flex min-h-[calc(100dvh-8.5rem)] max-w-3xl flex-col lg:min-h-0"
         x-data="aiChat({ messages: @js($messages), used: {{ $used }}, limit: {{ $limit }}, url: @js(route('ai.ask')), enabled: @js($enabled) })">

        @unless($enabled)
            <div class="rounded-2xl border border-kunyit-200 bg-kunyit-50 p-4 text-sm text-kunyit-900">
                <p class="font-semibold">Asisten AI belum menyala.</p>
                <p class="mt-1">Pemilik perlu memasukkan kunci API dan menyalakannya di
                    @can('settings.manage')<a class="underline font-medium" href="{{ route('settings.edit') }}#ai">Pengaturan usaha, bagian Asisten AI</a>@else Pengaturan usaha, bagian Asisten AI @endcan.</p>
            </div>
        @endunless

        {{-- Conversation --}}
        <div class="flex-1 space-y-4 pb-4" aria-live="polite">
            <template x-if="!messages.length">
                <div class="grid place-items-center py-10 text-center">
                    <span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand-100 text-brand-700"><x-heroicon-o-chat-bubble-left-ellipsis class="h-7 w-7" aria-hidden="true" /></span>
                    <h2 class="mt-4 text-lg font-extrabold">Tanya apa saja soal usaha Anda</h2>
                    <p class="mt-1 max-w-sm text-sm text-stone-600">Angka diambil langsung dari laporan sistem. Asisten hanya membaca, tidak mengubah data.</p>
                </div>
            </template>

            <template x-for="(m, i) in messages" :key="i">
                <div :class="m.role === 'user' ? 'flex justify-end' : ''">
                    <div x-show="m.role === 'user'" class="max-w-[85%] rounded-2xl rounded-br-md bg-brand-700 px-4 py-2.5 text-white" x-text="m.content"></div>
                    <div x-show="m.role === 'assistant'" class="w-full max-w-full space-y-3">
                        <div class="rounded-2xl rounded-tl-md border border-stone-100 bg-white px-4 py-3 shadow-card">
                            <div class="whitespace-pre-line text-[15px] leading-relaxed" x-html="format(m.content)"></div>
                        </div>
                        <template x-for="t in (m.tables || [])" :key="t.title">
                            <div class="overflow-hidden rounded-2xl border border-stone-100 bg-white shadow-card">
                                <p class="px-4 pt-3 text-sm font-semibold" x-text="t.title"></p>
                                <div class="overflow-x-auto">
                                    <table class="mt-2 w-full text-sm">
                                        <thead class="bg-stone-50 text-left text-stone-600"><tr><template x-for="c in t.columns" :key="c"><th class="px-4 py-2 font-medium whitespace-nowrap" x-text="c"></th></template></tr></thead>
                                        <tbody class="divide-y divide-stone-100">
                                            <template x-for="(r, ri) in t.rows" :key="ri"><tr><template x-for="(c, ci) in r" :key="ci"><td class="px-4 py-2 whitespace-nowrap tabular-nums" :class="ci === 0 ? 'font-medium' : ''" x-text="c"></td></template></tr></template>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </template>
                        <div class="flex flex-wrap gap-2" x-show="(m.files || []).length">
                            <template x-for="f in (m.files || [])" :key="f.id">
                                <a :href="f.url" class="inline-flex items-center gap-2 rounded-full bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-md hover:bg-brand-800">
                                    <x-heroicon-o-arrow-down-tray class="h-4 w-4" aria-hidden="true" />
                                    <span x-text="'Unduh ' + (f.format === 'pdf' ? 'PDF' : 'Excel')"></span>
                                    <span class="hidden text-white/70 sm:inline" x-text="f.name"></span>
                                </a>
                            </template>
                        </div>
                        <details x-show="(m.sources || []).length" class="px-1 text-xs text-stone-500">
                            <summary class="cursor-pointer select-none">Sumber angka</summary>
                            <ul class="mt-1 list-disc pl-5"><template x-for="s in m.sources" :key="s"><li x-text="s"></li></template></ul>
                        </details>
                    </div>
                </div>
            </template>

            <div x-show="busy" x-cloak class="flex items-center gap-2 text-sm text-stone-500">
                <span class="h-2 w-2 animate-pulse rounded-full bg-brand-500"></span> Menyiapkan jawaban...
            </div>
            <p x-show="error" x-cloak class="rounded-xl bg-cabai-50 px-4 py-2.5 text-sm text-cabai-700" role="alert" x-text="error"></p>
            <div x-ref="end"></div>
        </div>

        {{-- Input --}}
        <div class="sticky bottom-0 -mx-4 border-t border-stone-200 bg-canvas/95 px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-0 lg:px-0">
            <div class="mb-2 flex gap-2 overflow-x-auto pb-1" x-show="!messages.length">
                @foreach($ideas as $idea)
                    <button type="button" @click="text = @js($idea); send()" :disabled="busy || !enabled"
                            class="shrink-0 rounded-full border border-brand-200 bg-white px-3.5 py-1.5 text-sm text-brand-800 hover:bg-brand-50 disabled:opacity-50">{{ $idea }}</button>
                @endforeach
            </div>
            <form @submit.prevent="send()" class="flex items-end gap-2">
                <label for="ai-text" class="sr-only">Pertanyaan</label>
                <textarea id="ai-text" x-model="text" rows="1" maxlength="2000" placeholder="Tulis pertanyaan Anda..." :disabled="busy || !enabled"
                          @keydown.enter.prevent="if (!$event.shiftKey) send()" x-init="$watch('text', () => { $el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 140) + 'px'; })"
                          class="max-h-36 min-h-[46px] flex-1 resize-none rounded-2xl border-stone-300 bg-white py-3 text-base focus:border-brand-500 focus:ring-brand-500 disabled:bg-stone-100"></textarea>
                <button type="submit" :disabled="busy || !enabled || !text.trim()" aria-label="Kirim"
                        class="grid h-[46px] w-[46px] shrink-0 place-items-center rounded-full bg-brand-700 text-white shadow-md hover:bg-brand-800 disabled:opacity-40">
                    <x-heroicon-o-paper-airplane class="h-5 w-5" aria-hidden="true" />
                </button>
            </form>
            <div class="mt-2 flex items-center justify-between text-xs text-stone-500">
                <span><span x-text="used"></span> dari <span x-text="limit"></span> pertanyaan hari ini</span>
                <form method="POST" action="{{ route('ai.reset') }}">@csrf<button class="underline hover:text-stone-700" x-show="messages.length">Percakapan baru</button></form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('aiChat', (cfg) => ({
                messages: cfg.messages, used: cfg.used, limit: cfg.limit, enabled: cfg.enabled, text: '', busy: false, error: '',
                // The answer is escaped first; only **bold** is turned into markup.
                format(s) {
                    return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
                },
                scroll() { this.$nextTick(() => this.$refs.end?.scrollIntoView({ behavior: 'smooth', block: 'end' })); },
                async send() {
                    const q = this.text.trim();
                    if (!q || this.busy || !this.enabled) return;
                    this.error = ''; this.busy = true;
                    this.messages.push({ role: 'user', content: q });
                    this.text = '';
                    this.scroll();
                    try {
                        const res = await fetch(cfg.url, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                            body: JSON.stringify({ message: q }),
                        });
                        const body = await res.json().catch(() => ({}));
                        if (!res.ok) throw new Error(body.error || body.message || 'Gagal menjawab. Coba lagi.');
                        this.messages.push(body.message);
                        this.used = body.used; this.limit = body.limit;
                    } catch (e) {
                        this.messages.pop();
                        this.text = q;
                        this.error = e.message;
                    } finally { this.busy = false; this.scroll(); }
                },
            }));
        });
    </script>
</x-app-layout>
