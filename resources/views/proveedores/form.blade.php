@extends('layouts.app')
@section('titulo', $proveedor->exists ? 'Editar proveedor' : 'Nuevo proveedor')
@section('contenido')
@include('partials.volver', ['url' => route('proveedores.index'), 'texto' => 'Volver a proveedores'])
<div class="titulo"><h1>{{ $proveedor->exists ? 'Editar proveedor' : 'Nuevo proveedor' }}</h1></div>
<form method="POST" action="{{ $proveedor->exists ? route('proveedores.update', $proveedor) : route('proveedores.store') }}" class="panel" style="max-width:560px">
    @csrf @if ($proveedor->exists) @method('PUT') @endif
    @include('partials.campo', ['n' => 'nombre', 'l' => 'Nombre', 'v' => $proveedor->nombre, 'req' => true])
    @include('partials.campo', ['n' => 'telefono', 'l' => 'Teléfono', 'v' => $proveedor->telefono])
    @include('partials.campo', ['n' => 'direccion', 'l' => 'Dirección', 'v' => $proveedor->direccion])
    <button class="btn btn-primary">Guardar</button> <a class="btn btn-outline-secondary" href="{{ route('proveedores.index') }}">Cancelar</a>
</form>
@endsection
