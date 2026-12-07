@extends('layouts.app')
@section('titulo', 'Empleados')
@section('contenido')
<div class="titulo"><div><h1>Empleados y usuarios</h1><p>El rol decide qué pantallas ve cada uno</p></div><a class="btn btn-primary" href="{{ route('empleados.create') }}"><i class="bi bi-plus-lg"></i> Nuevo empleado</a></div>
<div class="panel"><table class="table align-middle">
    <thead><tr><th>Nombre</th><th>Cargo</th><th>Usuario</th><th>Rol</th><th>Teléfono</th><th>Estado</th><th></th></tr></thead>
    @foreach ($empleados as $e)
        <tr><td><span class="avatar me-2" style="width:26px;height:26px;font-size:11px">{{ mb_strtoupper(mb_substr($e->nombre, 0, 1)) }}</span>{{ $e->nombre }}</td><td>{{ $e->cargo }}</td><td><code>{{ $e->usuario }}</code></td>
            <td>{{ \App\Models\Empleado::ROLES[$e->rol] }}</td><td>{{ $e->telefono ?? '—' }}</td>
            <td>@if ($e->activo)<span class="pill pill-ok">Activo</span>@else<span class="pill pill-entregado">Inactivo</span>@endif</td>
            <td class="num text-nowrap">@include('partials.acciones', ['editar' => route('empleados.edit', $e), 'borrar' => route('empleados.destroy', $e), 'nombre' => $e->nombre])</td></tr>
    @endforeach
</table></div>
@endsection
