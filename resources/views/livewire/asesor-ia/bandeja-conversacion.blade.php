@extends('layouts.admin')

@section('content')
@php($inicial = strtoupper(mb_substr($conversacion->nombre_cliente ?: 'C', 0, 1)))
<div class="animate-fadeIn">

    <div class="mb-4 flex items-center justify-between">
        <a href="{{ route('admin.asesor.bandeja') }}" class="inline-flex items-center gap-1.5 text-sm text-slate-500 transition hover:text-slate-800">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6"/></svg>
            Bandeja
        </a>
    </div>

    @if($errors->any())<div class="alert-error mb-4"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    <div class="mx-auto flex h-[72vh] min-h-[480px] max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200">

        {{-- Encabezado del cliente --}}
        <div class="flex items-center gap-3 border-b border-slate-100 bg-white px-4 py-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#002B56] text-sm font-bold text-white">{{ $inicial }}</span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-[15px] font-semibold text-slate-800">{{ $conversacion->nombre_cliente ?: 'Cliente web' }}</p>
                @if($conversacion->modo === 'pendiente')
                    <p class="flex items-center gap-1.5 text-xs font-medium text-amber-600">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Esperando a un vendedor
                    </p>
                @else
                    <p class="flex items-center gap-1.5 text-xs font-medium text-[#0E7A42]">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#128C4B]"></span>
                        {{ $conversacion->operador?->name ? 'Atendida por '.$conversacion->operador->name : 'En atención' }}
                    </p>
                @endif
            </div>
        </div>

        {{-- Conversación --}}
        <div id="chatScroll" class="flex-1 space-y-2.5 overflow-y-auto px-4 py-5"
             style="background-color:#EEF1F5; background-image: radial-gradient(rgba(0,43,86,.05) 1px, transparent 0); background-size: 18px 18px;">
            @foreach($mensajes as $m)
                @php($hora = $m->created_at?->timezone('America/Argentina/Buenos_Aires')->format('H:i'))
                @if($m->rol === 'sistema')
                    <div class="flex justify-center py-1">
                        <span class="max-w-[85%] rounded-full bg-slate-900/5 px-3 py-1 text-center text-[11px] font-medium text-slate-500 ring-1 ring-slate-900/5">{{ $m->cuerpo }}</span>
                    </div>

                @elseif($m->rol === 'operador')
                    {{-- Vos (el vendedor): derecha, navy --}}
                    <div class="flex justify-end">
                        <div class="max-w-[80%] rounded-2xl rounded-br-md bg-[#002B56] px-3.5 py-2 text-sm text-white shadow-sm">
                            <span class="mb-0.5 block text-[11px] font-bold text-white/70">Vos</span>
                            <span class="whitespace-pre-wrap">{{ $m->cuerpo }}</span>
                            <span class="mt-0.5 block text-right text-[10px] text-white/55">{{ $hora }}</span>
                        </div>
                    </div>

                @elseif($m->rol === 'asistente')
                    {{-- Asistente IA: izquierda, con avatar robot y etiqueta --}}
                    <div class="flex items-end gap-2">
                        <span class="mb-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#002B56] text-white shadow-sm">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none"><rect x="4.5" y="6" width="15" height="10.4" rx="3.6" fill="currentColor"/><circle cx="9.6" cy="10.8" r="1.35" fill="#fff"/><circle cx="14.4" cy="10.8" r="1.35" fill="#fff"/><path d="M9.7 13.6a3 3 0 0 0 4.6 0" stroke="#fff" stroke-width="1.4" stroke-linecap="round"/></svg>
                        </span>
                        <div class="min-w-0 max-w-[80%] space-y-1.5">
                            <div class="rounded-2xl rounded-bl-md bg-indigo-50 px-3.5 py-2 text-sm text-slate-800 shadow-sm ring-1 ring-indigo-100">
                                <span class="mb-0.5 block text-[11px] font-bold text-[#002B56]">Asistente IA</span>
                                <span class="whitespace-pre-wrap">{{ $m->cuerpo }}</span>
                                <span class="mt-0.5 block text-right text-[10px] text-slate-400">{{ $hora }}</span>
                            </div>
                            @if(!empty($m->productos))
                                <div class="space-y-1">
                                    @foreach(array_slice($m->productos, 0, 4) as $p)
                                        <div class="flex items-center gap-2 rounded-lg bg-white px-2.5 py-1.5 text-xs ring-1 ring-slate-200">
                                            <span class="font-bold text-[#002B56]">{{ $p['codigo'] ?? '' }}</span>
                                            <span class="truncate text-slate-500">{{ $p['nombre'] ?? '' }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                @else
                    {{-- Cliente: izquierda, blanco --}}
                    <div class="flex items-end gap-2">
                        <span class="mb-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-300 text-[11px] font-bold text-slate-600">{{ $inicial }}</span>
                        <div class="max-w-[80%] rounded-2xl rounded-bl-md bg-white px-3.5 py-2 text-sm text-slate-800 shadow-sm ring-1 ring-slate-200">
                            <span class="mb-0.5 block text-[11px] font-bold text-slate-400">Cliente</span>
                            <span class="whitespace-pre-wrap">{{ $m->cuerpo }}</span>
                            <span class="mt-0.5 block text-right text-[10px] text-slate-400">{{ $hora }}</span>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        {{-- Responder --}}
        <form method="POST" action="{{ route('admin.asesor.bandeja.responder', $conversacion->id) }}" class="border-t border-slate-100 bg-white px-3 py-2.5">
            @csrf
            <div class="flex items-end gap-2 rounded-2xl bg-slate-100 p-1.5 ring-1 ring-slate-200 focus-within:ring-2 focus-within:ring-[#002B56]/40">
                <textarea name="cuerpo" rows="1" required maxlength="2000" placeholder="Escribí tu respuesta al cliente…"
                          class="max-h-32 min-h-[24px] flex-1 resize-none bg-transparent px-2 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none"></textarea>
                <button type="submit" aria-label="Enviar" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#002B56] text-white transition hover:bg-[#0A2249]">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
            </div>
        </form>
    </div>

    <div class="mx-auto mt-3 max-w-3xl text-center">
        <form method="POST" action="{{ route('admin.asesor.bandeja.devolver', $conversacion->id) }}">
            @csrf
            <button class="text-sm text-slate-500 underline-offset-2 transition hover:text-slate-700 hover:underline">Devolver la conversación al asistente IA</button>
        </form>
    </div>
</div>

<script>
    (function () {
        const c = document.getElementById('chatScroll');
        if (c) { c.scrollTop = c.scrollHeight; }
    })();
</script>
@endsection
