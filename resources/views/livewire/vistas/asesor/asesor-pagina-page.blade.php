<div class="bg-slate-50">
    <div class="mx-auto max-w-6xl px-4 py-6 sm:py-8">

        <div x-data="asesorChat()" x-init="abrir()" x-cloak
             class="grid gap-6 lg:grid-cols-[22rem_minmax(0,1fr)] lg:items-start">

            {{-- Panel lateral (solo escritorio): para qué sirve + atajos --}}
            <aside class="hidden flex-col gap-4 lg:flex lg:sticky lg:top-6">
                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full text-white" style="background: linear-gradient(135deg, #002B56 0%, #0A2249 100%);">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="3" r="1.2" fill="currentColor"/><rect x="11.3" y="3.9" width="1.4" height="2.1" rx=".7" fill="currentColor"/>
                                <rect x="4.5" y="6" width="15" height="10.4" rx="3.6" fill="currentColor"/><circle cx="9.6" cy="10.8" r="1.35" fill="#fff"/><circle cx="14.4" cy="10.8" r="1.35" fill="#fff"/><path d="M9.7 13.6a3 3 0 0 0 4.6 0" stroke="#fff" stroke-width="1.4" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <div>
                            <p class="text-base font-bold text-[#002B56]">Asesor de repuestos</p>
                            <p class="text-xs text-slate-500">Catálogo Rejovot · en línea</p>
                        </div>
                    </div>
                    <p class="mt-3 text-sm leading-relaxed text-slate-500">
                        Decime el código, la pieza y el vehículo. Busco en el catálogo y nunca invento: precio y stock te los confirma un vendedor.
                    </p>
                </div>

                <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                    <p class="text-sm font-semibold text-slate-700">Probá preguntando</p>
                    <div class="mt-3 space-y-2">
                        @foreach([
                            'Filtro de aceite para Corsa 1.4',
                            'Pastillas de freno Gol Trend',
                            'Amortiguador delantero Hilux',
                            'Código 4321.0050',
                        ] as $ejemplo)
                            <button type="button" @click="enviar(@js($ejemplo))" :disabled="pensando"
                                    class="flex w-full items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left text-sm text-slate-700 transition hover:border-[#002B56]/40 hover:bg-white disabled:opacity-50">
                                <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.3-4.3M11 18a7 7 0 1 1 0-14 7 7 0 0 1 0 14Z"/></svg>
                                <span>{{ $ejemplo }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-2xl p-5 text-white shadow-sm" style="background: linear-gradient(135deg, #002B56 0%, #0A2249 100%);">
                    <div class="flex items-center gap-2">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 0 1 2-2h1.4l.9-1.4a1 1 0 0 1 .84-.46h5.74a1 1 0 0 1 .84.46L16.6 7H18a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9Z"/><circle cx="11.5" cy="12.5" r="3"/></svg>
                        <p class="font-semibold">¿No sabés el código?</p>
                    </div>
                    <p class="mt-1.5 text-sm text-white/70">Sacale una foto a la pieza o a la etiqueta y la identifico.</p>
                    <button type="button" @click="$refs.file.click()" :disabled="pensando"
                            class="mt-3 inline-flex items-center gap-2 rounded-lg bg-white/15 px-3 py-1.5 text-sm font-semibold text-white transition hover:bg-white/25 disabled:opacity-50">
                        Subir una foto
                    </button>
                </div>
            </aside>

            {{-- Chat --}}
            <div class="flex h-[82vh] min-h-[560px] flex-col overflow-hidden rounded-2xl bg-white shadow-[0_12px_48px_rgba(0,43,86,.18)] ring-1 ring-slate-200 lg:h-[calc(100vh-7rem)] lg:max-h-[860px]">

                {{-- Encabezado --}}
                <div class="flex items-center gap-3 px-5 py-4 text-white" style="background: linear-gradient(135deg, #002B56 0%, #0A2249 100%);">
                    <div class="relative shrink-0">
                        <div class="flex h-11 w-11 items-center justify-center rounded-full bg-white shadow-sm">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="2.7" r="1.35" fill="#002B56"/>
                                <rect x="11.25" y="3.7" width="1.5" height="2.3" rx=".75" fill="#002B56"/>
                                <rect x="3.5" y="5.9" width="17" height="11.8" rx="4.4" fill="#002B56"/>
                                <rect x="1.2" y="9.9" width="1.8" height="4.2" rx=".9" fill="#002B56"/>
                                <rect x="21" y="9.9" width="1.8" height="4.2" rx=".9" fill="#002B56"/>
                                <circle cx="9.3" cy="11.3" r="1.5" fill="#fff"/>
                                <circle cx="14.7" cy="11.3" r="1.5" fill="#fff"/>
                                <path d="M9.4 14.5a3.4 3.4 0 0 0 5.2 0" stroke="#fff" stroke-width="1.5" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-[#0A2249] bg-[#22c55e]"></span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[17px] font-bold leading-tight" x-text="modo === 'ia' ? 'Asesor Rejovot' : 'Vendedor de Rejovot'">Asesor Rejovot</p>
                        <p class="text-[12.5px] leading-tight text-white/70" x-text="modo === 'ia' ? 'Buscá repuestos por código, pieza o vehículo · en línea' : 'Te atiende una persona del equipo'">Buscá repuestos por código, pieza o vehículo · en línea</p>
                    </div>
                </div>

                {{-- Mensajes --}}
                <div x-ref="cuerpo" class="flex-1 space-y-2.5 overflow-y-auto px-4 py-5"
                     style="background-color:#EEF1F5; background-image: radial-gradient(rgba(0,43,86,.05) 1px, transparent 0); background-size: 18px 18px;">
                    @include('partials.asesor-ia-mensajes')
                </div>

                {{-- Entrada --}}
                @include('partials.asesor-ia-composer')
            </div>
        </div>

        <p class="mt-3 text-center text-xs text-slate-400 lg:text-right">
            El asistente responde con el catálogo de Rejovot. Precio y stock te los confirma un vendedor.
        </p>
    </div>
</div>
