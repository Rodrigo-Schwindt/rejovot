@extends('layouts.admin')

@section('content')
<div class="animate-fadeIn space-y-6">

    <h2 class="text-xl font-semibold text-slate-800">Asesor IA</h2>
    <p class="-mt-4 text-sm text-slate-500">Cómo viene funcionando el asistente: volumen de consultas, cuánto deriva a un vendedor, qué tan seguro responde y dónde falla.</p>

    @include('partials.asesor-tabs')

    {{-- Métricas --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @php($cards = [
            ['Conversaciones', $metricas['conversaciones'], 'en total'],
            ['Consultas', $metricas['consultas'], 'mensajes de clientes'],
            ['Respuestas', $metricas['respuestas'], 'del asistente'],
            ['Derivadas', $metricas['atendidasHumano'], $metricas['tasaDerivacion'].'% de las conversaciones'],
            ['Esperando', $metricas['esperando'], 'un vendedor ahora'],
        ])
        @foreach($cards as [$titulo, $valor, $nota])
            <div class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm">
                <p class="text-2xl font-bold text-[#002B56]">{{ number_format($valor, 0, ',', '.') }}</p>
                <p class="mt-0.5 text-sm font-medium text-slate-700">{{ $titulo }}</p>
                <p class="text-xs text-slate-400">{{ $nota }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        {{-- Confianza --}}
        <div class="space-y-3 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="sec-label">Confianza de las respuestas</span>
                <span class="text-xs text-slate-400">umbral {{ $confianza['umbral'] }}%</span>
            </div>
            @if($confianza['total'] > 0)
                <p class="text-3xl font-bold text-[#002B56]">{{ $confianza['media'] }}%<span class="ml-1 text-sm font-medium text-slate-400">promedio</span></p>
                <div class="flex h-3 overflow-hidden rounded-full bg-slate-200">
                    <div class="bg-green-500" style="width: {{ $confianza['pctAltas'] }}%"></div>
                    <div class="bg-amber-400" style="width: {{ 100 - $confianza['pctAltas'] }}%"></div>
                </div>
                <div class="flex justify-between text-xs">
                    <span class="text-slate-600"><span class="font-semibold text-green-600">{{ $confianza['altas'] }}</span> con confianza alta</span>
                    <span class="text-slate-600"><span class="font-semibold text-amber-600">{{ $confianza['bajas'] }}</span> baja — ofrece o deriva</span>
                </div>
                <p class="text-xs text-slate-400">Sobre {{ $confianza['total'] }} respuestas con confianza medida. Alta = llega al umbral y confirma la pieza.</p>
            @else
                <p class="py-6 text-center text-sm text-slate-400">Todavía no hay respuestas con confianza medida.</p>
            @endif
        </div>

        {{-- Feedback --}}
        <div class="space-y-3 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <span class="sec-label">Valoraciones de clientes</span>
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-lg bg-green-50 p-4 text-center ring-1 ring-green-100">
                    <p class="text-2xl font-bold text-green-700">{{ $feedback['up'] }}</p>
                    <p class="text-xs font-medium text-green-700">👍 Le sirvió</p>
                </div>
                <div class="rounded-lg bg-red-50 p-4 text-center ring-1 ring-red-100">
                    <p class="text-2xl font-bold text-red-700">{{ $feedback['down'] }}</p>
                    <p class="text-xs font-medium text-red-700">👎 No le sirvió</p>
                </div>
            </div>
            <p class="text-xs text-slate-400">Los 👎 con respuesta esperada se convierten en ejemplos para mejorar el prompt desde <a href="{{ route('admin.asesor.aprendizaje') }}" class="text-[#002B56] underline underline-offset-2">Aprendizaje</a>.</p>
        </div>
    </div>

    {{-- Actividad --}}
    <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <span class="sec-label">Conversaciones por día</span>
        <p class="-mt-1 mb-3 text-xs text-slate-400">Últimos 14 días</p>
        <div class="flex items-end gap-1" style="height: 120px;">
            @foreach($serie as $d)
                <div class="flex flex-1 flex-col items-center justify-end gap-1" style="height: 100px;" title="{{ $d['dia'] }}: {{ $d['n'] }}">
                    <span class="text-[10px] font-semibold text-slate-500">{{ $d['n'] ?: '' }}</span>
                    <div class="w-full rounded-t bg-[#002B56] transition-all" style="height: {{ max(3, (int) round($d['n'] / $maxSerie * 92)) }}px; opacity: {{ $d['n'] ? 1 : .25 }};"></div>
                    <span class="text-[9px] text-slate-400">{{ $d['dia'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Huecos de conocimiento --}}
    <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <div class="mb-1 flex items-center justify-between">
            <span class="sec-label">Huecos de conocimiento</span>
            <span class="text-xs text-slate-500">{{ count($huecos) }} con 👎</span>
        </div>
        <p class="-mt-0.5 mb-2 text-sm text-slate-500">Lo que los clientes marcaron como que no les sirvió. Acá se ve dónde falla el asistente para corregirlo.</p>

        @forelse($huecos as $h)
            <div class="border-t border-slate-100 py-3">
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700">👎 No le sirvió</span>
                    @if($h['aprobado'])<span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-700">Ejemplo en uso</span>@endif
                    <span class="text-xs text-slate-400">{{ $h['cuando'] }}</span>
                </div>
                <dl class="grid gap-3 text-sm lg:grid-cols-3">
                    <div><dt class="text-xs text-slate-400">Preguntó</dt><dd class="mt-0.5 text-slate-700">{{ $h['pregunta'] ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Respondió la IA</dt><dd class="mt-0.5 whitespace-pre-wrap text-slate-500">{{ \Illuminate\Support\Str::limit($h['respuesta'], 220) }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Esperaba</dt><dd class="mt-0.5 whitespace-pre-wrap text-slate-700">{{ $h['esperada'] ?? '—' }}</dd></div>
                </dl>
            </div>
        @empty
            <p class="py-6 text-center text-sm text-slate-400">Sin huecos marcados. Cuando un cliente marque 👎 una respuesta, aparece acá.</p>
        @endforelse
    </div>
</div>
@endsection
