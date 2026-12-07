@extends('layouts.app')
@section('titulo', $cliente->exists ? 'Editar cliente' : 'Nuevo cliente')
@section('contenido')
@include('partials.volver', ['url' => request('volver', route('clientes.index')), 'texto' => 'Volver a clientes'])
<div class="titulo"><h1>{{ $cliente->exists ? 'Editar cliente' : 'Nuevo cliente' }}</h1></div>
<form method="POST" action="{{ $cliente->exists ? route('clientes.update', $cliente) : route('clientes.store') }}" class="panel" style="max-width:560px">
    @csrf @if ($cliente->exists) @method('PUT') @endif
    @if (request('volver'))<input type="hidden" name="volver" value="{{ request('volver') }}">@endif
    @include('partials.campo', ['n' => 'nombre', 'l' => 'Nombre', 'v' => $cliente->nombre, 'req' => true])
    <div class="row">@include('partials.campo', ['n' => 'telefono', 'l' => 'Teléfono', 'v' => $cliente->telefono, 'col' => 'col-md-6', 'ph' => 'Para consultar su pedido'])
    @include('partials.campo', ['n' => 'email', 'l' => 'Correo', 'v' => $cliente->email, 't' => 'email', 'col' => 'col-md-6'])</div>
    @include('partials.campo', ['n' => 'direccion', 'l' => 'Dirección', 'v' => $cliente->direccion])
    <button class="btn btn-primary">Guardar</button> <a class="btn btn-outline-secondary" href="{{ request('volver', route('clientes.index')) }}">Cancelar</a>
</form>
@endsection
