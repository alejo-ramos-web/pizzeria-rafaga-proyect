@extends('layouts.app')
@section('titulo', 'Clientes')
@section('contenido')
<div class="titulo"><div><h1>Clientes</h1><p>{{ $clientes->total() }} registrados · <i class="bi bi-star-fill" style="color:#d9a20b"></i> 1 punto por cada visita (pedido entregado)</p></div><a class="btn btn-primary" href="{{ route('clientes.create') }}"><i class="bi bi-plus-lg"></i> Nuevo cliente</a></div>
<form class="d-flex gap-2 mb-3" method="GET"><input class="form-control" style="width:280px" name="buscar" value="{{ request('buscar') }}" placeholder="Nombre o teléfono" aria-label="Buscar"><button class="btn btn-outline-secondary">Buscar</button></form>
<div class="panel"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Nombre</th><th>Teléfono</th><th>Dirección</th><th>Correo</th><th class="num">Pedidos</th><th class="num">Puntos</th><th class="num">Consumo</th><th></th></tr></thead>
    @foreach ($clientes as $c)
        <tr><td>{{ $c->nombre }} @if ($c->esMostrador())<span class="small-muted">(sin registro)</span>@endif</td><td>{{ $c->telefono ?? '—' }}</td><td>{{ $c->direccion ?? '—' }}</td><td>{{ $c->email ?? '—' }}</td>
            <td class="num">{{ $c->pedidos_count }}</td>
            <td class="num">@if ($c->esMostrador())—@else<span class="pill pill-puntos"><i class="bi bi-star-fill"></i> {{ $c->puntos() }}</span>@endif</td>
            <td class="num">@bs($c->consumo ?? 0)</td>
            <td class="num text-nowrap">@include('partials.acciones', ['editar' => route('clientes.edit', $c), 'borrar' => route('clientes.destroy', $c), 'nombre' => $c->nombre])</td></tr>
    @endforeach
</table></div><div class="mt-3">{{ $clientes->links() }}</div></div>
@endsection
