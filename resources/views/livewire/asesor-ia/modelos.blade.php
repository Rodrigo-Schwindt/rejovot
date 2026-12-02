@extends('layouts.admin')

@section('content')
<div class="animate-fadeIn space-y-6">

    <h2 class="text-xl font-semibold text-slate-800">Asesor IA</h2>
    <p class="-mt-4 text-sm text-slate-500">Qué modelo de IA usa cada tarea del asistente. Podés usar uno más potente para responder y uno más económico para leer fotos, por ejemplo. Si dejás una tarea en «Por defecto», usa el modelo de <a href="{{ route('admin.asesor.index') }}" class="text-[#002B56] underline underline-offset-2">Configuración</a>.</p>

    @include('partials.asesor-tabs')

    @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif

    <form method="POST" action="{{ route('admin.asesor.modelos.guardar') }}" class="space-y-4 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        @csrf
        <span class="sec-label">Modelo por tarea</span>

        @foreach($tareas as $clave => $etiqueta)
            <div>
                <label class="f-label" for="modelo_{{ $clave }}">{{ $etiqueta }}</label>
                <select id="modelo_{{ $clave }}" name="modelo[{{ $clave }}]" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Por defecto — {{ $modelos[$modeloDefecto] ?? $modeloDefecto }}</option>
                    @foreach($modelos as $id => $nombre)
                        <option value="{{ $id }}" @selected(($rutas[$clave]->modelo ?? '') === $id)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach

        <p class="text-xs text-slate-400">La «auto-mejora del prompt» es la que reescribe el prompt desde Aprendizaje. La «lectura de fotos» necesita un modelo con visión.</p>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
    </form>
</div>
@endsection
