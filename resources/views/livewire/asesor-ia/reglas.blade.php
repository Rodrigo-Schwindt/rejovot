@extends('layouts.admin')

@section('content')
<div class="animate-fadeIn space-y-6">

    <h2 class="text-xl font-semibold text-slate-800">Asesor IA</h2>
    <p class="-mt-4 text-sm text-slate-500">Cuándo el asistente deja de responder y manda la conversación a un vendedor. Si el mensaje del cliente contiene alguna de las palabras de una regla activa, se deriva a la <a href="{{ route('admin.asesor.bandeja') }}" class="text-[#002B56] underline underline-offset-2">Bandeja</a>.</p>

    @include('partials.asesor-tabs')

    @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert-error"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    {{-- Reglas existentes --}}
    <div class="space-y-3">
        @foreach($reglas as $regla)
            <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm {{ $regla->activa ? '' : 'opacity-70' }}">
                <form method="POST" action="{{ route('admin.asesor.reglas.actualizar', $regla) }}" class="space-y-3">
                    @csrf
                    @method('PUT')

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <input name="nombre" value="{{ old('nombre', $regla->nombre) }}" required maxlength="120"
                               class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-800">
                        <label class="flex cursor-pointer items-center gap-2">
                            <input type="checkbox" name="activa" value="1" @checked($regla->activa)>
                            <span class="text-sm {{ $regla->activa ? 'font-medium text-green-700' : 'text-slate-400' }}">{{ $regla->activa ? 'Activa' : 'Inactiva' }}</span>
                        </label>
                    </div>

                    <div>
                        <label class="f-label">Palabras o frases que la disparan <span class="font-normal text-slate-400">(separadas por coma)</span></label>
                        <textarea name="palabras" rows="2" required maxlength="2000"
                                  class="w-full resize-none rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('palabras', $regla->palabras) }}</textarea>
                    </div>

                    <div>
                        <label class="f-label">Mensaje al cliente al derivar <span class="font-normal text-slate-400">(opcional)</span></label>
                        <input name="mensaje" value="{{ old('mensaje', $regla->mensaje) }}" maxlength="500"
                               placeholder="Si lo dejás vacío, se usa el mensaje estándar de derivación."
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>

                    <button type="submit" class="btn btn-primary">Guardar cambios</button>
                </form>

                <form method="POST" action="{{ route('admin.asesor.reglas.eliminar', $regla) }}" class="mt-2"
                      onsubmit="return confirm('¿Eliminar la regla «{{ $regla->nombre }}»?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-xs font-medium text-red-500 hover:underline">Eliminar regla</button>
                </form>
            </div>
        @endforeach
    </div>

    {{-- Nueva regla --}}
    <form method="POST" action="{{ route('admin.asesor.reglas.crear') }}" class="space-y-3 rounded-xl border border-dashed border-slate-300 bg-white p-5">
        @csrf
        <span class="sec-label">Agregar una regla</span>
        <div>
            <label class="f-label" for="nueva_nombre">Nombre</label>
            <input id="nueva_nombre" name="nombre" required maxlength="120" value="{{ old('nombre') }}"
                   placeholder="Ej.: Pregunta por envío" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="f-label" for="nueva_palabras">Palabras o frases que la disparan <span class="font-normal text-slate-400">(separadas por coma)</span></label>
            <textarea id="nueva_palabras" name="palabras" rows="2" required maxlength="2000"
                      placeholder="envío, mandan, hacen envíos, llega a mi casa" class="w-full resize-none rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('palabras') }}</textarea>
        </div>
        <div>
            <label class="f-label" for="nueva_mensaje">Mensaje al cliente al derivar <span class="font-normal text-slate-400">(opcional)</span></label>
            <input id="nueva_mensaje" name="mensaje" maxlength="500" value="{{ old('mensaje') }}"
                   placeholder="Si lo dejás vacío, se usa el mensaje estándar." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <label class="flex cursor-pointer items-center gap-2">
            <input type="checkbox" name="activa" value="1" checked>
            <span class="text-sm text-slate-700">Activarla ahora</span>
        </label>
        <button type="submit" class="btn btn-primary">Agregar regla</button>
    </form>
</div>
@endsection
