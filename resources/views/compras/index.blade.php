@extends('layouts.app')
@section('titulo', 'Compras')
@section('contenido')
@include('partials.volver', ['url' => route('ingredientes.index'), 'texto' => 'Volver a ingredientes'])
@php $total = $compras->sum('costo'); $sinCosto = $compras->whereNull('costo')->count(); @endphp
<div class="titulo">
    <div><h1>Historial de compras</h1><p>Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }} · {{ $compras->count() }} compra(s) · gasto @bs($total)@if ($sinCosto) <span class="small-muted">({{ $sinCosto }} sin costo registrado)</span>@endif</p></div>
</div>
<form class="d-flex flex-wrap gap-2 mb-3 align-items-end" method="GET">
    <div><label class="form-label small" for="desde">Desde</label><input type="date" class="form-control" id="desde" name="desde" value="{{ $desde->format('Y-m-d') }}"></div>
    <div><label class="form-label small" for="hasta">Hasta</label><input type="date" class="form-control" id="hasta" name="hasta" value="{{ $hasta->format('Y-m-d') }}"></div>
    <div><label class="form-label small" for="ingrediente">Ingrediente</label>
        <select class="form-select" id="ingrediente" name="ingrediente"><option value="">Todos</option>
            @foreach ($ingredientes as $i)<option value="{{ $i->id_ingrediente }}" @selected(request('ingrediente') == $i->id_ingrediente)>{{ $i->nombre }}</option>@endforeach
        </select></div>
    <button class="btn btn-outline-secondary">Ver</button>
</form>
<div class="panel"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Fecha</th><th>Ingrediente</th><th class="num">Cantidad</th><th>Dónde se compró</th><th class="num">Costo</th><th>Registró</th></tr></thead>
    @forelse ($compras as $c)
        <tr><td>{{ $c->fecha->format('d/m/Y H:i') }}</td><td>{{ $c->ingrediente->nombre }}</td>
            <td class="num">+@num($c->cantidad) {{ $c->ingrediente->unidad_medida }}</td>
            <td>{{ $c->dondeTexto() }} @if (! $c->id_proveedor)<span class="pill pill-debe ms-1">fuera de proveedor</span>@endif</td>
            <td class="num">{{ $c->costo !== null ? 'Bs ' . number_format((float) $c->costo, 2) : '—' }}</td><td>{{ $c->empleado->nombre }}</td></tr>
    @empty
        <tr><td colspan="6" class="muted text-center py-4">No hay compras en ese periodo.</td></tr>
    @endforelse
</table></div></div>
@endsection
