@extends('layouts.admin')

@section('content')
<div class="animate-fadeIn space-y-6">

    <h2 class="text-xl font-semibold text-slate-800">Asesor IA</h2>
    <p class="-mt-4 text-sm text-slate-500">Conversaciones que pidieron una persona. Respondé desde acá y el cliente te ve en el chat del sitio.</p>

    @include('partials.asesor-tabs')

    @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif

    <div class="rounded-xl border border-slate-100 bg-white p-5 shadow-sm">
        <div class="mb-1 flex items-center justify-between">
            <span class="sec-label">Conversaciones</span>
            <span class="text-xs text-slate-500">{{ $pendientes }} esperando</span>
        </div>

        @forelse($conversaciones as $c)
            <a href="{{ route('admin.asesor.bandeja.ver', $c['id']) }}" class="flex items-center gap-3 border-t border-slate-100 py-3 hover:bg-slate-50">
                <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $c['modo'] === 'pendiente' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700' }}">
                    {{ $c['modo'] === 'pendiente' ? 'Espera' : 'Atendido' }}
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-medium text-slate-800">{{ $c['cliente'] }}</span>
                    <span class="block truncate text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($c['preview'], 70) }}</span>
                </span>
                <span class="shrink-0 text-right text-xs text-slate-400">
                    {{ $c['ultimo'] }}
                    @if($c['operador'])<span class="block">{{ $c['operador'] }}</span>@endif
                </span>
            </a>
        @empty
            <p class="py-6 text-center text-sm text-slate-400">No hay conversaciones esperando. Cuando un cliente pida hablar con un vendedor, aparecen acá.</p>
        @endforelse
    </div>
</div>
@endsection
