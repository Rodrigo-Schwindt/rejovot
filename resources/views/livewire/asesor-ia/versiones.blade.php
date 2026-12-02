@extends('layouts.admin')

@section('content')
<div class="animate-fadeIn space-y-6">

    <h2 class="text-xl font-semibold text-slate-800">Asesor IA</h2>
    <p class="-mt-4 text-sm text-slate-500">El historial del prompt del asistente. Cada vez que lo editás en <a href="{{ route('admin.asesor.index') }}" class="text-[#002B56] underline underline-offset-2">Configuración</a> o aplicás una mejora desde <a href="{{ route('admin.asesor.aprendizaje') }}" class="text-[#002B56] underline underline-offset-2">Aprendizaje</a>, queda una versión acá. Podés volver a cualquiera.</p>

    @include('partials.asesor-tabs')

    @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif

    {{-- Prompt en uso --}}
    <div class="space-y-2 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="sec-label">Prompt en uso</span>
            <a href="{{ route('admin.asesor.index') }}" class="text-xs font-medium text-[#002B56] hover:underline">Editarlo en Configuración</a>
        </div>
        <textarea readonly rows="8" class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-[12px] leading-relaxed text-slate-800">{{ $activo }}</textarea>
    </div>

    {{-- Historial --}}
    <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <div class="mb-1 flex items-center justify-between">
            <span class="sec-label">Historial de versiones</span>
            <span class="text-xs text-slate-500">{{ $versiones->count() }} {{ $versiones->count() === 1 ? 'versión' : 'versiones' }}</span>
        </div>

        @forelse($versiones as $v)
            @php($enUso = trim((string) $v->contenido) === trim($activo))
            <div class="border-t border-slate-100 py-4">
                <div class="mb-1 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-semibold text-slate-800">Versión {{ $versiones->count() - $loop->index }}</span>
                        @if($enUso)<span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-semibold text-green-700">En uso</span>@endif
                    </div>
                    <span class="text-xs text-slate-400">{{ optional($v->created_at)->timezone('America/Argentina/Buenos_Aires')->format('d/m/Y H:i') }}</span>
                </div>
                @if($v->nota)<p class="mb-2 text-xs text-slate-500">{{ $v->nota }}</p>@endif

                <details class="group">
                    <summary class="cursor-pointer select-none text-xs font-medium text-[#002B56] hover:underline">Ver el prompt</summary>
                    <textarea readonly rows="8" class="mt-2 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-[12px] leading-relaxed text-slate-700">{{ $v->contenido }}</textarea>
                </details>

                @unless($enUso)
                    <form method="POST" action="{{ route('admin.asesor.versiones.restaurar', $v) }}" class="mt-2"
                          onsubmit="return confirm('¿Restaurar esta versión? La IA va a empezar a usarla.');">
                        @csrf
                        <button type="submit" class="rounded-lg bg-[#002B56] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#0A2249]">Restaurar esta versión</button>
                    </form>
                @endunless
            </div>
        @empty
            <p class="py-6 text-center text-sm text-slate-400">Todavía no hay versiones guardadas. Cuando edites el prompt, empieza el historial.</p>
        @endforelse
    </div>
</div>
@endsection
