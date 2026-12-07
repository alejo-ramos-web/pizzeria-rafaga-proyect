@extends('layouts.app')
@section('titulo', 'Ingredientes')
@section('contenido')
<div class="titulo">
    <div><h1>Ingredientes y stock</h1><p>El stock baja solo con cada pedido (masa del tamaño + receta) y sube solo con una <b>compra registrada</b>.</p></div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="{{ route('compras.index') }}"><i class="bi bi-clock-history"></i> Historial de compras</a>
        <a class="btn btn-primary" href="{{ route('ingredientes.create') }}"><i class="bi bi-plus-lg"></i> Nuevo ingrediente</a>
    </div>
</div>
<div class="panel"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Ingrediente</th><th class="num">Stock</th><th class="num">Mínimo</th><th>Nivel</th><th>Proveedor habitual</th><th class="num">En recetas</th><th></th><th></th></tr></thead>
    @foreach ($ingredientes as $i)
        @php $bajo = $i->stockBajo(); $pct = (float) $i->stock_minimo > 0 ? min(100, (float) $i->stock / ((float) $i->stock_minimo * 3) * 100) : 100; @endphp
        <tr><td>{{ $i->nombre }} @if ($bajo)<span class="pill pill-debe ms-1">bajo</span>@endif</td>
            <td class="num" style="{{ $bajo ? 'color:var(--warning);font-weight:600' : '' }}">@num($i->stock) {{ $i->unidad_medida }}</td>
            <td class="num">@num($i->stock_minimo)</td>
            <td style="width:140px"><div class="barra {{ $bajo ? 'poco' : '' }}"><span style="width:{{ max(3, round($pct)) }}%"></span></div></td>
            <td>{{ $i->proveedor?->nombre ?? '—' }}</td><td class="num">{{ $i->pizzas_count ?: (str_starts_with($i->nombre, 'Masa') ? 'masa' : 0) }}</td>
            <td><a class="btn btn-sm {{ $bajo ? 'btn-primary' : 'btn-soft' }} text-nowrap" href="{{ route('compras.create', $i) }}"><i class="bi bi-bag-plus"></i> Registrar compra</a></td>
            <td class="num text-nowrap">@include('partials.acciones', ['editar' => route('ingredientes.edit', $i), 'borrar' => route('ingredientes.destroy', $i), 'nombre' => $i->nombre])</td></tr>
    @endforeach
</table></div></div>
@endsection
