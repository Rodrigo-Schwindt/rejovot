@extends('layouts.admin')

@section('content')
<div class="animate-fadeIn space-y-6" x-data="probadorIA()">

    <h2 class="text-xl font-semibold text-slate-800">Asesor IA</h2>
    <p class="-mt-4 text-sm text-slate-500">Probá cómo responde el asistente a una consulta, como si fueras un cliente. Usa el prompt y el catálogo reales; no guarda la conversación ni cuenta como atención.</p>

    @include('partials.asesor-tabs')

    {{-- Consulta --}}
    <div class="space-y-3 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <label class="f-label" for="consulta">Consulta de prueba</label>
        <textarea id="consulta" x-model="consulta" rows="2" maxlength="2000"
                  @keydown.enter.meta.prevent="probar()" @keydown.enter.ctrl.prevent="probar()"
                  placeholder="Ej.: filtro de aceite para corsa 1.4"
                  class="w-full resize-none rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>

        <div class="flex flex-wrap gap-1.5">
            @foreach(['Filtro de aceite para Corsa 1.4', 'Pastillas de freno Gol Trend', 'Amortiguador delantero Hilux', '4321.0050'] as $ejemplo)
                <button type="button" @click="probar(@js($ejemplo))" :disabled="cargando"
                        class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs text-slate-600 transition hover:border-[#002B56]/40 hover:bg-white disabled:opacity-50">{{ $ejemplo }}</button>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <button type="button" @click="probar()" :disabled="!consulta.trim() || cargando" class="btn btn-primary disabled:opacity-50">
                <span x-show="!cargando">Probar</span>
                <span x-show="cargando">Probando…</span>
            </button>
            <span class="text-xs text-slate-400">También: Ctrl/⌘ + Enter</span>
        </div>
    </div>

    <div x-show="error" x-cloak class="alert-error" x-text="error"></div>

    {{-- Resultado --}}
    <template x-if="resultado">
        <div class="space-y-4">

            {{-- Confianza --}}
            <div class="space-y-2 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="sec-label">Confianza</span>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                          :class="resultado.confirma ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'"
                          x-text="resultado.confirma ? 'Confirma la pieza' : 'No confirma — la ofrece como posible o pide más datos'"></span>
                </div>
                <div class="relative mt-1 h-3 w-full rounded-full bg-slate-200">
                    <div class="absolute inset-y-0 left-0 rounded-full transition-all"
                         :class="resultado.confirma ? 'bg-green-500' : 'bg-amber-500'"
                         :style="'width:' + pct(resultado.confianza) + '%'"></div>
                    <div class="absolute -inset-y-1 w-0.5 bg-slate-700" :style="'left:' + pct(resultado.umbral) + '%'"></div>
                </div>
                <div class="flex justify-between text-xs text-slate-500">
                    <span>Confianza de la respuesta: <strong class="text-slate-700" x-text="pct(resultado.confianza) + '%'"></strong></span>
                    <span>Umbral para confirmar: <strong class="text-slate-700" x-text="pct(resultado.umbral) + '%'"></strong></span>
                </div>
            </div>

            {{-- Respuesta --}}
            <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                <span class="sec-label">Respuesta del asistente</span>
                <p class="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-slate-800" x-text="resultado.texto"></p>
            </div>

            {{-- Productos encontrados --}}
            <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                <div class="mb-2 flex items-center justify-between">
                    <span class="sec-label">Productos encontrados en el catálogo</span>
                    <span class="text-xs text-slate-500" x-text="resultado.productos.length + (resultado.productos.length === 1 ? ' resultado' : ' resultados')"></span>
                </div>
                <template x-if="resultado.productos.length">
                    <div class="space-y-1.5">
                        <template x-for="p in resultado.productos" :key="p.codigo">
                            <a :href="'/productos/' + encodeURIComponent(p.codigo)" target="_blank" rel="noopener"
                               class="group flex items-center gap-3 rounded-xl border border-slate-100 bg-white p-2.5 transition hover:border-[#002B56]/30 hover:bg-slate-50">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-50 ring-1 ring-slate-100">
                                    <img x-show="p.imagen" :src="p.imagen" alt="" class="h-full w-full object-contain" loading="lazy" onerror="this.style.display='none'">
                                    <svg x-show="!p.imagen" class="h-5 w-5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="m3 16 5-5a2 2 0 0 1 3 0l5 5m-2-2 1-1a2 2 0 0 1 3 0l3 3M3 5h18v14H3z"/></svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[13px] font-bold text-[#002B56]" x-text="p.codigo"></span>
                                    <span class="mt-0.5 block text-[12px] leading-snug text-slate-500" x-text="p.nombre"></span>
                                    <span class="mt-1 flex flex-wrap gap-1">
                                        <span x-show="p.marca" class="inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-500" x-text="p.marca"></span>
                                        <span x-show="p.oem" class="inline-block rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-600" x-text="'OEM ' + p.oem"></span>
                                    </span>
                                </span>
                            </a>
                        </template>
                    </div>
                </template>
                <p x-show="!resultado.productos.length" class="py-4 text-center text-sm text-slate-400">No hubo coincidencias en el catálogo para esta consulta.</p>
            </div>
        </div>
    </template>
</div>

<script>
    function probadorIA() {
        return {
            consulta: '',
            cargando: false,
            error: '',
            resultado: null,
            pct(v) { return Math.round((Number(v) || 0) * 100); },
            async probar(texto) {
                const q = (texto ?? this.consulta).trim();
                if (!q || this.cargando) return;
                if (texto) { this.consulta = texto; }
                this.cargando = true;
                this.error = '';
                this.resultado = null;
                try {
                    const res = await fetch('{{ route('admin.asesor.probar.responder') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        body: JSON.stringify({ mensaje: q }),
                    });
                    if (!res.ok) { throw new Error('No se pudo probar. Revisá que la API key esté cargada en Configuración.'); }
                    this.resultado = await res.json();
                } catch (e) {
                    this.error = e.message || 'Hubo un error al probar la respuesta.';
                } finally {
                    this.cargando = false;
                }
            },
        };
    }
</script>
@endsection
