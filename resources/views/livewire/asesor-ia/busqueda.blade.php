@extends('layouts.admin')

@section('content')
<div class="animate-fadeIn space-y-6" x-data="revisorBusqueda()">

    <h2 class="text-xl font-semibold text-slate-800">Asesor IA</h2>
    <p class="-mt-4 text-sm text-slate-500">Mirá qué devuelve el catálogo para una consulta, sin llamar al modelo. Es la misma búsqueda que usa el asistente: sirve para entender por qué aparece (o no) una pieza y afinar la consulta.</p>

    @include('partials.asesor-tabs')

    {{-- Consulta --}}
    <div class="space-y-3 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <label class="f-label" for="consulta">Consulta a revisar</label>
        <textarea id="consulta" x-model="consulta" rows="2" maxlength="2000"
                  @keydown.enter.meta.prevent="buscar()" @keydown.enter.ctrl.prevent="buscar()"
                  placeholder="Ej.: necesito un filtro de aceite para gol 2015"
                  class="w-full resize-none rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>

        <div class="flex flex-wrap gap-1.5">
            @foreach(['Filtro de aceite Corsa', 'Pastillas de freno Gol Trend', 'WO130.0903', 'amortiguador hilux'] as $ejemplo)
                <button type="button" @click="buscar(@js($ejemplo))" :disabled="cargando"
                        class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs text-slate-600 transition hover:border-[#002B56]/40 hover:bg-white disabled:opacity-50">{{ $ejemplo }}</button>
            @endforeach
        </div>

        <div class="flex items-center gap-3">
            <button type="button" @click="buscar()" :disabled="!consulta.trim() || cargando" class="btn btn-primary disabled:opacity-50">
                <span x-show="!cargando">Buscar</span>
                <span x-show="cargando">Buscando…</span>
            </button>
            <span class="text-xs text-slate-400">También: Ctrl/⌘ + Enter</span>
        </div>
    </div>

    <div x-show="error" x-cloak class="alert-error" x-text="error"></div>

    {{-- Resultado --}}
    <template x-if="resultado">
        <div class="space-y-4">

            {{-- Términos usados --}}
            <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="sec-label">Términos usados en la búsqueda</span>
                    <span class="text-xs text-slate-500" x-text="resultado.productos.length + (resultado.productos.length === 1 ? ' resultado' : ' resultados')"></span>
                </div>
                <p class="-mt-1 mb-2 text-xs text-slate-400">Se sacan cortesías, conectores y años (el catálogo no tiene años). La búsqueda exige que todas las palabras coincidan.</p>
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="t in terminosLista()" :key="t">
                        <span class="rounded-md bg-[#002B56]/5 px-2 py-1 text-xs font-semibold text-[#002B56] ring-1 ring-[#002B56]/10" x-text="t"></span>
                    </template>
                    <span x-show="!terminosLista().length" class="text-xs text-slate-400">La consulta quedó vacía tras limpiarla.</span>
                </div>
            </div>

            {{-- Resultados --}}
            <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
                <span class="sec-label">Coincidencias en el catálogo</span>
                <template x-if="resultado.productos.length">
                    <div class="mt-2 space-y-1.5">
                        <template x-for="(p, i) in resultado.productos" :key="p.codigo">
                            <a :href="'/productos/' + encodeURIComponent(p.codigo)" target="_blank" rel="noopener"
                               class="group flex items-center gap-3 rounded-xl border border-slate-100 bg-white p-2.5 transition hover:border-[#002B56]/30 hover:bg-slate-50">
                                <span class="w-5 shrink-0 text-center text-xs font-semibold text-slate-300" x-text="i + 1"></span>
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
                <p x-show="!resultado.productos.length" class="py-4 text-center text-sm text-slate-400">No hubo coincidencias. Probá con menos palabras o con el código exacto.</p>
            </div>
        </div>
    </template>
</div>

<script>
    function revisorBusqueda() {
        return {
            consulta: '',
            cargando: false,
            error: '',
            resultado: null,
            terminosLista() {
                return this.resultado && this.resultado.terminos ? this.resultado.terminos.split(/\s+/).filter(Boolean) : [];
            },
            async buscar(texto) {
                const q = (texto ?? this.consulta).trim();
                if (!q || this.cargando) return;
                if (texto) { this.consulta = texto; }
                this.cargando = true;
                this.error = '';
                this.resultado = null;
                try {
                    const res = await fetch('{{ route('admin.asesor.busqueda.buscar') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                        body: JSON.stringify({ mensaje: q }),
                    });
                    if (!res.ok) { throw new Error('No se pudo hacer la búsqueda.'); }
                    this.resultado = await res.json();
                } catch (e) {
                    this.error = e.message || 'Hubo un error al buscar.';
                } finally {
                    this.cargando = false;
                }
            },
        };
    }
</script>
@endsection
