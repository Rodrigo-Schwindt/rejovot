{{-- Marca o desmarca el producto como pesado. Lo usan el listado y la ficha del producto en el admin. --}}
<form method="POST" action="{{ route('admin.catalogo.pesado', $producto) }}">
    @csrf @method('PATCH')
    <button type="submit"
            title="{{ $producto->pesado ? 'Quitar la marca de pesado' : 'Marcar como pesado' }}"
            class="cursor-pointer rounded px-2 py-1 text-xs font-medium transition {{ $producto->pesado ? 'bg-amber-100 text-amber-800 hover:bg-amber-200' : 'bg-slate-100 text-slate-400 hover:bg-slate-200 hover:text-slate-600' }}">
        {{ $producto->pesado ? 'Pesado' : 'No' }}
    </button>
</form>
