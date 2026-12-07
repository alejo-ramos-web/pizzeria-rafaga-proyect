@extends('layouts.app')
@section('titulo', $ingrediente->exists ? 'Editar ingrediente' : 'Nuevo ingrediente')
@section('contenido')
@include('partials.volver', ['url' => route('ingredientes.index'), 'texto' => 'Volver a ingredientes'])
<div class="titulo"><h1>{{ $ingrediente->exists ? 'Editar «' . $ingrediente->nombre . '»' : 'Nuevo ingrediente' }}</h1></div>
<form method="POST" action="{{ $ingrediente->exists ? route('ingredientes.update', $ingrediente) : route('ingredientes.store') }}" class="panel" style="max-width:560px">
    @csrf @if ($ingrediente->exists) @method('PUT') @endif
    <div class="row">@include('partials.campo', ['n' => 'nombre', 'l' => 'Nombre', 'v' => $ingrediente->nombre, 'req' => true, 'col' => 'col-md-8'])
    @include('partials.campo', ['n' => 'unidad_medida', 'l' => 'Unidad', 'v' => $ingrediente->unidad_medida, 'req' => true, 'col' => 'col-md-4', 'ph' => 'kg, l, unid'])</div>
    <div class="row">@if ($ingrediente->exists)
        <div class="mb-3 col-md-6"><label class="form-label" for="stock">Stock actual</label>
            <input class="form-control" id="stock" value="{{ rtrim(rtrim(number_format((float) $ingrediente->stock, 3, '.', ''), '0'), '.') }} {{ $ingrediente->unidad_medida }}" disabled>
            <div class="small-muted mt-1">Después solo sube con «Registrar compra» (queda en el historial) y baja con los pedidos.</div></div>
    @else
        @include('partials.campo', ['n' => 'stock', 'l' => 'Stock inicial', 'v' => 0, 't' => 'number', 'step' => '0.001', 'min' => 0, 'req' => true, 'col' => 'col-md-6'])
    @endif
    @include('partials.campo', ['n' => 'stock_minimo', 'l' => 'Stock mínimo', 'v' => $ingrediente->stock_minimo ?? 0, 't' => 'number', 'step' => '0.001', 'min' => 0, 'req' => true, 'col' => 'col-md-6'])</div>
    <div class="mb-3"><label class="form-label" for="id_proveedor">Proveedor habitual</label>
        <select class="form-select" id="id_proveedor" name="id_proveedor"><option value="">—</option>
            @foreach ($proveedores as $p)<option value="{{ $p->id_proveedor }}" @selected(old('id_proveedor', $ingrediente->id_proveedor) == $p->id_proveedor)>{{ $p->nombre }}</option>@endforeach
        </select></div>
    <button class="btn btn-primary">Guardar</button> <a class="btn btn-outline-secondary" href="{{ route('ingredientes.index') }}">Cancelar</a>
</form>
@endsection
