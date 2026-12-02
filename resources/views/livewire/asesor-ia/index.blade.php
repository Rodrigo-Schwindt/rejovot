@extends('layouts.admin')

@section('content')
<div class="animate-fadeIn space-y-6">

    <h2 class="text-xl font-semibold text-slate-800">Asesor IA</h2>
    <p class="-mt-4 text-sm text-slate-500">El asistente de repuestos que atiende a los clientes. Busca en el catálogo de Odoo del sitio; nunca inventa, y deriva precio y stock a un vendedor.</p>

    @include('partials.asesor-tabs')

    @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())
        <div class="alert-error"><ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('admin.asesor.save') }}" class="space-y-6">
        @csrf

        {{-- Estado, modelo y API key --}}
        <div class="space-y-4 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <span class="sec-label">Configuración</span>

            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" name="activa" value="1" @checked(old('activa', $config->activa)) class="mt-1">
                <span>
                    <span class="font-medium text-slate-800">Asistente activo</span>
                    <span class="block text-sm text-slate-500">Si lo apagás, el asistente deja de responder solo y deriva a un vendedor.</span>
                </span>
            </label>

            <div>
                <label class="f-label" for="modelo">Modelo</label>
                <select id="modelo" name="modelo" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($modelos as $id => $nombre)
                        <option value="{{ $id }}" @selected(old('modelo', $config->modeloEfectivo()) === $id)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="f-label" for="api_key">API key de Anthropic</label>
                <input id="api_key" name="api_key" type="password" autocomplete="off"
                       placeholder="{{ $tieneKey ? '•••••••••• (configurada — dejá vacío para no cambiarla)' : 'Pegá la API key de Anthropic' }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-slate-500">Se guarda cifrada y nunca se muestra. Dejala vacía para conservar la actual.</p>
            </div>

            @php($conf = number_format($config->confianzaMinima(), 2, '.', ''))
            <div>
                <label class="f-label" for="confianza_minima">Nivel de confianza para confirmar una pieza</label>
                <select id="confianza_minima" name="confianza_minima" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="0.90" @selected(old('confianza_minima', $conf) === '0.90')>Muy alta — solo confirma con código exacto</option>
                    <option value="0.85" @selected(old('confianza_minima', $conf) === '0.85')>Alta (recomendado)</option>
                    <option value="0.70" @selected(old('confianza_minima', $conf) === '0.70')>Media</option>
                </select>
                <p class="mt-1 text-xs text-slate-500">Si la coincidencia no llega a este nivel (por ejemplo, solo por descripción), el asistente no confirma la pieza: la ofrece como posible y pide el código o una foto.</p>
            </div>
        </div>

        {{-- Horarios de atención --}}
        <div class="space-y-4 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <span class="sec-label">Horarios de atención</span>

            <label class="flex cursor-pointer items-start gap-3">
                <input type="checkbox" name="usar_horarios" value="1" @checked(old('usar_horarios', $config->usaHorarios())) class="mt-1">
                <span>
                    <span class="font-medium text-slate-800">Responder solo en los días y horarios elegidos</span>
                    <span class="block text-sm text-slate-500">Si está apagado, responde a cualquier hora (mientras el asistente esté activo). Fuera de horario, deriva a un vendedor por WhatsApp.</span>
                </span>
            </label>

            <div class="space-y-2">
                @foreach($config->horariosDias() as $n => $h)
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="flex w-32 shrink-0 items-center gap-2">
                            <input type="checkbox" name="horario[{{ $n }}][activo]" value="1" @checked($h['activo'])>
                            <span class="text-sm text-slate-700">{{ \App\Models\AiConfig::DIAS[$n] }}</span>
                        </label>
                        <input type="time" name="horario[{{ $n }}][desde]" value="{{ $h['desde'] }}" class="rounded-lg border border-slate-300 px-2 py-1 text-sm">
                        <span class="text-sm text-slate-400">a</span>
                        <input type="time" name="horario[{{ $n }}][hasta]" value="{{ $h['hasta'] }}" class="rounded-lg border border-slate-300 px-2 py-1 text-sm">
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Prompt del sistema --}}
        <div class="space-y-3 rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
            <span class="sec-label">Instrucciones del asistente</span>
            <p class="-mt-1 text-sm text-slate-500">Cómo responde: tono, qué puede y qué no. En texto plano, sin markdown.</p>
            <textarea name="prompt_sistema" rows="16"
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-[13px] leading-relaxed text-slate-800">{{ old('prompt_sistema', $config->promptEfectivo()) }}</textarea>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary">Guardar</button>
        </div>
    </form>
</div>
@endsection
