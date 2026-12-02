{{--
    Render de mensajes del Asesor IA (compartido por la burbuja y la página).
    Diferencia visualmente: cliente (vos), Asistente IA y Vendedor humano.
    El contenedor (x-ref="cuerpo", fondo, alto, padding) lo pone cada vista.
--}}
<template x-for="m in mensajes" :key="m.key">
    <div>
        {{-- Sistema: píldora centrada --}}
        <div x-show="m.rol === 'sistema'" class="flex justify-center py-1.5">
            <span class="max-w-[85%] rounded-full bg-slate-900/5 px-3 py-1 text-center text-[11px] font-medium text-slate-500 ring-1 ring-slate-900/5" x-text="m.texto"></span>
        </div>

        {{-- Vendedor humano --}}
        <div x-show="m.rol === 'operador'" class="flex items-end gap-2">
            <span class="mb-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#128C4B] text-white shadow-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M15.5 8.5a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0ZM5 19.2a7 7 0 0 1 14 0"/></svg>
            </span>
            <div class="max-w-[82%] rounded-2xl rounded-bl-md bg-[#ECFDF3] px-3.5 py-2 text-sm text-slate-800 shadow-sm ring-1 ring-[#128C4B]/15">
                <span class="mb-0.5 block text-[11px] font-bold text-[#0E7A42]">Vendedor</span>
                <span class="whitespace-pre-wrap" x-text="m.texto"></span>
                <span class="mt-0.5 block text-right text-[10px] text-slate-400" x-text="m.hora"></span>
            </div>
        </div>

        {{-- Cliente (vos) --}}
        <div x-show="m.rol === 'cliente'" class="flex justify-end">
            <div class="max-w-[82%] overflow-hidden rounded-2xl rounded-br-md bg-[#002B56] text-sm text-white shadow-sm">
                <template x-if="m.imagen"><img :src="m.imagen" alt="Tu foto" class="max-h-56 w-full object-cover"></template>
                <div class="px-3.5 py-2">
                    <span x-show="m.texto" class="whitespace-pre-wrap" x-text="m.texto"></span>
                    <span class="mt-0.5 block text-right text-[10px] text-white/55" x-text="m.hora"></span>
                </div>
            </div>
        </div>

        {{-- Asistente IA --}}
        <div x-show="m.rol === 'asistente'" class="flex items-end gap-2">
            <span class="mb-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#002B56] text-white shadow-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none">
                    <circle cx="12" cy="3" r="1.2" fill="currentColor"/>
                    <rect x="11.3" y="3.9" width="1.4" height="2.1" rx=".7" fill="currentColor"/>
                    <rect x="4.5" y="6" width="15" height="10.4" rx="3.6" fill="currentColor"/>
                    <circle cx="9.6" cy="10.8" r="1.35" fill="#fff"/>
                    <circle cx="14.4" cy="10.8" r="1.35" fill="#fff"/>
                    <path d="M9.7 13.6a3 3 0 0 0 4.6 0" stroke="#fff" stroke-width="1.4" stroke-linecap="round"/>
                </svg>
            </span>
            <div class="min-w-0 flex-1 space-y-1.5">
                <div class="max-w-[88%] rounded-2xl rounded-bl-md bg-white px-3.5 py-2 text-sm leading-relaxed text-slate-800 shadow-sm ring-1 ring-slate-200/70">
                    <span class="mb-0.5 block text-[11px] font-bold text-[#002B56]">Asistente IA</span>
                    <span class="whitespace-pre-wrap" x-text="m.texto"></span>
                    <span class="mt-0.5 block text-right text-[10px] text-slate-400" x-show="m.hora" x-text="m.hora"></span>
                </div>

                {{-- Fichas de producto --}}
                <template x-if="m.productos && m.productos.length">
                    <div class="space-y-1.5">
                        <template x-for="p in m.productos" :key="p.codigo">
                            <div class="flex items-stretch gap-2 rounded-xl bg-white p-2.5 shadow-sm ring-1 ring-slate-200/70">
                                <a :href="'/productos/' + encodeURIComponent(p.codigo)" target="_blank" rel="noopener"
                                   class="flex min-w-0 flex-1 items-center gap-3">
                                    <span class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-50 ring-1 ring-slate-100">
                                        <img x-show="p.imagen" :src="p.imagen" alt="" class="h-full w-full object-contain" loading="lazy" onerror="this.style.display='none'">
                                        <svg x-show="!p.imagen" class="h-6 w-6 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="m3 16 5-5a2 2 0 0 1 3 0l5 5m-2-2 1-1a2 2 0 0 1 3 0l3 3M3 5h18v14H3z"/></svg>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[13px] font-bold text-[#002B56]" x-text="p.codigo"></span>
                                        <span class="mt-0.5 block text-[12px] leading-snug text-slate-500" x-text="p.nombre"></span>
                                        <span x-show="p.marca" class="mt-1 inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500" x-text="p.marca"></span>
                                    </span>
                                </a>
                                <button type="button" @click="agregarCarrito(p)" :disabled="p._agregando || p._agregado"
                                        class="flex shrink-0 items-center justify-center gap-1 rounded-lg px-2.5 text-[11px] font-semibold text-white transition"
                                        :class="p._agregado ? 'bg-green-600' : (p._error ? 'bg-red-500' : 'bg-[#002B56] hover:bg-[#0A2249]')"
                                        :aria-label="'Agregar ' + p.codigo + ' al carrito'">
                                    <span x-show="!p._agregando && !p._agregado && !p._error" class="flex flex-col items-center gap-0.5">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l1.6 10.4a1.5 1.5 0 0 0 1.5 1.3h8.3a1.5 1.5 0 0 0 1.5-1.2L20.5 8H6.2M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg>
                                        Agregar
                                    </span>
                                    <span x-show="p._agregando">…</span>
                                    <span x-show="p._agregado" class="flex flex-col items-center gap-0.5">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>
                                        Agregado
                                    </span>
                                    <span x-show="p._error">Reintentá</span>
                                </button>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Like / Dislike --}}
                <template x-if="m.id">
                    <div class="pt-0.5">
                        <div x-show="m.feedback === null && !m.preguntarEsperada" class="flex items-center gap-1">
                            <span class="mr-0.5 text-[11px] text-slate-400">¿Te sirvió?</span>
                            <button type="button" @click="votar(m, 'up')" aria-label="Sí" class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition hover:bg-green-50 hover:text-green-600">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>
                            </button>
                            <button type="button" @click="votar(m, 'down')" aria-label="No" class="flex h-7 w-7 items-center justify-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zm7-13h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17"/></svg>
                            </button>
                        </div>

                        <div x-show="m.preguntarEsperada" class="space-y-1.5">
                            <p class="text-[11px] text-slate-500">¿Cuál era la respuesta esperada? <span class="text-slate-400">(opcional)</span></p>
                            <textarea x-model="m.esperada" rows="2" maxlength="4000" placeholder="Contanos qué esperabas…"
                                      class="w-full resize-none rounded-xl bg-white px-3 py-2 text-xs text-slate-800 ring-1 ring-slate-200 focus:outline-none focus:ring-[#002B56]/50"></textarea>
                            <div class="flex gap-2">
                                <button type="button" @click="enviarDislike(m, true)" class="rounded-full bg-[#002B56] px-3 py-1 text-[11px] font-semibold text-white hover:bg-[#0A2249]">Enviar</button>
                                <button type="button" @click="enviarDislike(m, false)" class="rounded-full px-3 py-1 text-[11px] font-medium text-slate-500 hover:text-slate-700">Omitir</button>
                            </div>
                        </div>

                        <p x-show="m.feedback === 'up'" class="text-[11px] text-slate-400">¡Gracias por tu valoración!</p>
                        <p x-show="m.feedback === 'down'" class="text-[11px] text-slate-400">Gracias, lo vamos a revisar para mejorar.</p>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>

{{-- Escribiendo… --}}
<div x-show="pensando" class="flex items-end gap-2">
    <span class="mb-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#002B56] text-white shadow-sm">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"><rect x="4.5" y="6" width="15" height="10.4" rx="3.6" fill="currentColor"/><circle cx="9.6" cy="10.8" r="1.35" fill="#fff"/><circle cx="14.4" cy="10.8" r="1.35" fill="#fff"/></svg>
    </span>
    <div class="flex items-center gap-1.5 rounded-2xl rounded-bl-md bg-white px-3.5 py-2.5 shadow-sm ring-1 ring-slate-200/70">
        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-[#002B56] [animation-delay:-0.3s]"></span>
        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-[#002B56] [animation-delay:-0.15s]"></span>
        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-[#002B56]"></span>
        <span class="ml-1 text-xs text-slate-400" x-text="pensandoTexto"></span>
    </div>
</div>
