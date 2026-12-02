@extends('layouts.admin')

@section('content')
<div class="animate-fadeIn space-y-6">

    <h2 class="text-xl font-semibold text-slate-800">Asesor IA</h2>
    <p class="-mt-4 text-sm text-slate-500">El tono con el que atiende el asistente. El estilo activo se <strong>suma</strong> al prompt (no lo reemplaza): cambia cómo suena, nunca las reglas. Podés tener uno activo o ninguno.</p>

    @include('partials.asesor-tabs')

    @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert-error"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    {{-- Estado --}}
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-100 bg-white p-4 shadow-sm">
        @if($hayActivo)
            <span class="text-sm text-slate-600">Hay un estilo activo. El asistente lo está usando.</span>
            <form method="POST" action="{{ route('admin.asesor.estilos.desactivar') }}">
                @csrf
                <button class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-500 ring-1 ring-slate-200 hover:bg-slate-50">Usar solo el prompt (sin estilo)</button>
            </form>
        @else
            <span class="text-sm text-slate-500">No hay ningún estilo activo: el asistente responde solo con el prompt.</span>
        @endif
    </div>

    {{-- Estilos --}}
    <div class="space-y-3">
        @foreach($estilos as $estilo)
            <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm {{ $estilo->activo ? 'ring-1 ring-[#002B56]/20' : '' }}">
                <form method="POST" action="{{ route('admin.asesor.estilos.actualizar', $estilo) }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <input name="nombre" value="{{ old('nombre', $estilo->nombre) }}" required maxlength="120"
                               class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-800">
                        @if($estilo->activo)
                            <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-[11px] font-semibold text-green-700">Activo</span>
                        @endif
                    </div>
                    <div>
                        <label class="f-label">Cómo debe sonar</label>
                        <textarea name="instruccion" rows="3" required maxlength="2000"
                                  class="w-full resize-none rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('instruccion', $estilo->instruccion) }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </form>

                <div class="mt-2 flex items-center gap-3">
                    @unless($estilo->activo)
                        <form method="POST" action="{{ route('admin.asesor.estilos.activar', $estilo) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-[#002B56] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#0A2249]">Activar este estilo</button>
                        </form>
                    @endunless
                    <form method="POST" action="{{ route('admin.asesor.estilos.eliminar', $estilo) }}"
                          onsubmit="return confirm('¿Eliminar el estilo «{{ $estilo->nombre }}»?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-medium text-red-500 hover:underline">Eliminar</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Nuevo estilo --}}
    <form method="POST" action="{{ route('admin.asesor.estilos.crear') }}" class="space-y-3 rounded-xl border border-dashed border-slate-300 bg-white p-5">
        @csrf
        <span class="sec-label">Agregar un estilo</span>
        <div>
            <label class="f-label" for="nuevo_nombre">Nombre</label>
            <input id="nuevo_nombre" name="nombre" required maxlength="120" value="{{ old('nombre') }}"
                   placeholder="Ej.: Técnico y detallista" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="f-label" for="nueva_instruccion">Cómo debe sonar</label>
            <textarea id="nueva_instruccion" name="instruccion" rows="3" required maxlength="2000"
                      placeholder="Ej.: Explicá con detalle técnico, citando la aplicación vehicular. Igual de preciso: nunca inventes ni afirmes compatibilidad sin el dato."
                      class="w-full resize-none rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('instruccion') }}</textarea>
        </div>
        <button type="submit" class="btn btn-primary">Agregar estilo</button>
    </form>
</div>
@endsection
