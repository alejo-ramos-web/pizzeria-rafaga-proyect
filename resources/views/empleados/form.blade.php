@extends('layouts.app')
@section('titulo', $empleado->exists ? 'Editar empleado' : 'Nuevo empleado')
@section('contenido')
@include('partials.volver', ['url' => route('empleados.index'), 'texto' => 'Volver a empleados'])
<div class="titulo"><h1>{{ $empleado->exists ? 'Editar «' . $empleado->nombre . '»' : 'Nuevo empleado' }}</h1></div>
<form method="POST" action="{{ $empleado->exists ? route('empleados.update', $empleado) : route('empleados.store') }}" class="panel" style="max-width:640px">
    @csrf @if ($empleado->exists) @method('PUT') @endif
    <div class="row">@include('partials.campo', ['n' => 'nombre', 'l' => 'Nombre', 'v' => $empleado->nombre, 'req' => true, 'col' => 'col-md-7'])
    @include('partials.campo', ['n' => 'cargo', 'l' => 'Cargo', 'v' => $empleado->cargo, 'req' => true, 'col' => 'col-md-5', 'ph' => 'Cajera, Pizzero…'])</div>
    <div class="row">@include('partials.campo', ['n' => 'telefono', 'l' => 'Teléfono', 'v' => $empleado->telefono, 'col' => 'col-md-6'])
    @include('partials.campo', ['n' => 'fecha_contratacion', 'l' => 'Fecha de contratación', 'v' => $empleado->fecha_contratacion?->format('Y-m-d'), 't' => 'date', 'col' => 'col-md-6'])</div>
    <div class="row">@include('partials.campo', ['n' => 'usuario', 'l' => 'Usuario', 'v' => $empleado->usuario, 'req' => true, 'col' => 'col-md-6'])
    @include('partials.campo', ['n' => 'password', 'l' => $empleado->exists ? 'Nueva contraseña (vacía = no cambia)' : 'Contraseña', 't' => 'password', 'req' => ! $empleado->exists, 'col' => 'col-md-6', 'v' => ''])</div>
    <div class="row align-items-end"><div class="mb-3 col-md-6"><label class="form-label" for="rol">Rol</label>
        <select class="form-select" id="rol" name="rol">@foreach (\App\Models\Empleado::ROLES as $k => $t)<option value="{{ $k }}" @selected(old('rol', $empleado->rol) === $k)>{{ $t }}</option>@endforeach</select></div>
    <div class="mb-3 col-md-6"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo" value="1" @checked(old('activo', $empleado->activo))><label class="form-check-label" for="activo">Puede iniciar sesión</label></div></div></div>
    <p class="small-muted">Cajero: vende, cobra y maneja su caja · Cocina: solo el tablero · Administrador: todo.</p>
    <button class="btn btn-primary">Guardar</button> <a class="btn btn-outline-secondary" href="{{ route('empleados.index') }}">Cancelar</a>
</form>
@endsection
