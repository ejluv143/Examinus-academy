{{-- One confirmation card for the whole app, in place of the browser's own boxes.
     Open it from any button:
       @click="$dispatch('confirm-action', { title: 'Remove it?', text: 'This cannot be undone.', confirm: 'Remove', tone: 'danger', icon: 'delete', run: () => $wire.remove() })"
     tone: 'danger' (red, default) or 'primary'. Esc, Cancel or a click outside closes it. --}}
<div x-data="{ show: false, d: {}, open(detail) { this.d = { title: 'Are you sure?', text: '', confirm: 'Confirm', cancel: 'Cancel', tone: 'danger', icon: 'warning', ...detail }; this.show = true; this.$nextTick(() => this.$refs.cancel.focus()); }, go() { const run = this.d.run; this.show = false; run && run(); } }"
     x-on:confirm-action.window="open($event.detail)" x-on:keydown.escape.window="show = false"
     x-show="show" x-cloak class="fixed inset-0 z-[95] flex items-center justify-center px-space-md" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-text">
    <div class="absolute inset-0 bg-inverse-surface/60 backdrop-blur-[2px]" @click="show = false"
         x-show="show" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

    <div class="relative w-full max-w-sm rounded-2xl bg-surface-container-lowest p-space-lg shadow-2xl ring-1 ring-outline-variant/40"
         x-show="show" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-3 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
        <span class="flex h-11 w-11 items-center justify-center rounded-full" :class="d.tone === 'danger' ? 'bg-rose-100 text-rose-700' : 'bg-primary-fixed text-primary'"><span class="material-symbols-outlined text-[24px]" x-text="d.icon"></span></span>
        <h2 id="confirm-title" class="mt-space-md font-heading text-[20px] font-semibold text-on-surface" x-text="d.title"></h2>
        <p id="confirm-text" class="mt-1 font-body-md text-body-md text-secondary" x-text="d.text" x-show="d.text"></p>
        <div class="mt-space-lg flex flex-col-reverse gap-space-sm sm:flex-row sm:justify-end">
            <button type="button" x-ref="cancel" @click="show = false" class="rounded-full px-space-md py-2 font-label-md text-label-md font-semibold text-on-surface ring-1 ring-outline-variant hover:bg-surface-container" x-text="d.cancel"></button>
            <button type="button" @click="go()" class="rounded-full px-space-md py-2 font-label-md text-label-md font-semibold text-white hover:opacity-90" :class="d.tone === 'danger' ? 'bg-rose-700' : 'bg-primary'" x-text="d.confirm"></button>
        </div>
    </div>
</div>
