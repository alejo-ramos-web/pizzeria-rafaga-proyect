@extends('layouts.app')
@section('titulo', 'Proveedores')
@section('contenido')
<div class="titulo"><div><h1>Proveedores</h1><p>Quién nos provee cada ingrediente</p></div><a class="btn btn-primary" href="{{ route('proveedores.create') }}"><i class="bi bi-plus-lg"></i> Nuevo proveedor</a></div>
<div class="panel"><table class="table align-middle">
    <thead><tr><th>Nombre</th><th>Teléfono</th><th>Dirección</th><th class="num">Ingredientes</th><th></th></tr></thead>
    @foreach ($proveedores as $p)
        <tr><td>{{ $p->nombre }}</td><td>{{ $p->telefono ?? '—' }}</td><td>{{ $p->direccion ?? '—' }}</td><td class="num">{{ $p->ingredientes_count }}</td>
            <td class="num text-nowrap">@include('partials.acciones', ['editar' => route('proveedores.edit', $p), 'borrar' => route('proveedores.destroy', $p), 'nombre' => $p->nombre])</td></tr>
    @endforeach
</table></div>
@endsection
