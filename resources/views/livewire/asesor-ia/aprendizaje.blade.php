@extends('layouts.admin')

@section('content')
<div class="animate-fadeIn space-y-6">

    <h2 class="text-xl font-semibold text-slate-800">Asesor IA</h2>
    <p class="-mt-4 text-sm text-slate-500">Lo que los clientes marcan con 👍/👎 en el chat llega acá. Aprobás las correcciones y la IA mejora su prompt con lo aprendido. El prompt nunca cambia solo.</p>

    @include('partials.asesor-tabs')

    @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert-error">{{ session('error') }}</div>@endif

    {{-- Auto-mejora del prompt --}}
    <div class="space-y-3 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <span class="sec-label">Mejorar el prompt con lo aprendido</span>
        <p class="-mt-1 text-sm text-slate-500">
            Convierte las {{ $aprobadas }} {{ $aprobadas === 1 ? 'corrección aprobada' : 'correcciones aprobadas' }} en reglas del prompt. Genera un borrador para que lo revises y lo apliques. Nunca cambia el prompt solo.
        </p>
        <form method="POST" action="{{ route('admin.asesor.mejorar') }}">
            @csrf
            <button type="submit" class="btn btn-primary" @disabled($aprobadas === 0)>Generar borrador con lo aprendido</button>
        </form>

        @if($borrador)
            <div class="mt-2 space-y-2 rounded-lg border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm font-semibold text-amber-800">Borrador propuesto — revisalo y aplicalo si está bien</p>
                <textarea readonly rows="12" class="w-full rounded-lg border border-amber-200 bg-white px-3 py-2 font-mono text-[12px] leading-relaxed text-slate-800">{{ $borrador }}</textarea>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('admin.asesor.aplicar') }}">
                        @csrf
                        <input type="hidden" name="accion" value="aplicar">
                        <button class="btn btn-primary">Aplicar este prompt</button>
                    </form>
                    <form method="POST" action="{{ route('admin.asesor.aplicar') }}">
                        @csrf
                        <input type="hidden" name="accion" value="descartar">
                        <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-500 hover:text-slate-700">Descartar</button>
                    </form>
                </div>
            </div>
        @endif
    </div>

    {{-- Valoraciones de los clientes --}}
    <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <div class="mb-1 flex items-center justify-between">
            <span class="sec-label">Valoraciones de clientes</span>
            <span class="text-xs text-slate-500">{{ $pendientes }} pendiente(s) · {{ $aprobadas }} en uso</span>
        </div>

        @forelse($feedback as $f)
            <div class="border-t border-slate-100 py-4">
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $f['rating'] === 'up' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                        {{ $f['rating'] === 'up' ? '👍 Le sirvió' : '👎 No le sirvió' }}
                    </span>
                    @if($f['aprobado'])<span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-700">Ejemplo en uso</span>@endif
                    <span class="text-xs text-slate-400">Cliente · {{ $f['cuando'] }}</span>
                    @if($f['esperada'])
                        <form method="POST" action="{{ route('admin.asesor.aprobar', $f['id']) }}" class="ml-auto">
                            @csrf
                            <button class="rounded-lg px-3 py-1 text-xs font-semibold {{ $f['aprobado'] ? 'text-slate-500 hover:bg-slate-100' : 'bg-[#002B56] text-white hover:bg-[#0A2249]' }}">
                                {{ $f['aprobado'] ? 'Retirar' : 'Aprobar como ejemplo' }}
                            </button>
                        </form>
                    @endif
                </div>
                <dl class="grid gap-3 text-sm lg:grid-cols-3">
                    <div><dt class="text-xs text-slate-400">Preguntó</dt><dd class="mt-0.5 text-slate-700">{{ $f['pregunta'] ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Respondió la IA</dt><dd class="mt-0.5 whitespace-pre-wrap text-slate-500">{{ \Illuminate\Support\Str::limit($f['respuesta'], 240) }}</dd></div>
                    <div><dt class="text-xs text-slate-400">Respuesta esperada</dt><dd class="mt-0.5 whitespace-pre-wrap text-slate-700">{{ $f['esperada'] ?? '—' }}</dd></div>
                </dl>
            </div>
        @empty
            <p class="py-6 text-center text-sm text-slate-400">Todavía no hay valoraciones. Cuando los clientes usen el chat y marquen 👍/👎, aparecen acá.</p>
        @endforelse
    </div>
</div>
@endsection
