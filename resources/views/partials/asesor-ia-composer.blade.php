{{--
    Barra de entrada del Asesor IA (compartida por la burbuja y la página).
    Cámara + atajo "hablar con un vendedor" + texto + enviar.
--}}
<div class="border-t border-slate-200/70 bg-white px-3 py-2.5">
    <input type="file" accept="image/*" x-ref="file" class="hidden" @change="enviarFoto($event.target.files[0])">

    <div x-show="modo === 'ia'" class="mb-1.5 flex justify-center">
        <button type="button" @click="enviar('Quiero hablar con un vendedor')" :disabled="pensando"
                class="inline-flex items-center gap-1.5 rounded-full border border-[#128C4B]/30 bg-[#ECFDF3] px-3 py-1 text-[11px] font-semibold text-[#0E7A42] transition hover:bg-[#d8f7e5] disabled:opacity-40">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M15.5 8.5a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0ZM5 19.2a7 7 0 0 1 14 0"/></svg>
            Prefiero hablar con un vendedor
        </button>
    </div>

    <div class="flex items-end gap-2 rounded-2xl bg-slate-100 p-1.5 ring-1 ring-slate-200 focus-within:ring-2 focus-within:ring-[#002B56]/40">
        <button type="button" @click="$refs.file.click()" :disabled="pensando" aria-label="Mandar una foto de la pieza"
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-200 hover:text-slate-700 disabled:opacity-40">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 0 1 2-2h1.4l.9-1.4a1 1 0 0 1 .84-.46h5.74a1 1 0 0 1 .84.46L16.6 7H18a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9Z"/><circle cx="11.5" cy="12.5" r="3"/></svg>
        </button>
        <textarea x-model="draft" @keydown.enter.prevent="enviar()" rows="1" maxlength="2000"
                  :placeholder="modo === 'ia' ? 'Escribí código, pieza y vehículo…' : 'Escribile al vendedor…'"
                  class="max-h-32 min-h-[24px] flex-1 resize-none bg-transparent px-2 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none"></textarea>
        <button type="button" @click="enviar()" :disabled="!draft.trim() || pensando" aria-label="Enviar"
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#002B56] text-white transition hover:bg-[#0A2249] disabled:opacity-40">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </div>
</div>
