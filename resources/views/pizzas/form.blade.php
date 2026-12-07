@extends('layouts.app')
@section('titulo', $pizza->exists ? 'Editar pizza' : 'Nueva pizza')
@section('contenido')
@include('partials.volver', ['url' => route('pizzas.index'), 'texto' => 'Volver a menú y recetas'])
@php
    $receta = $pizza->exists ? $pizza->ingredientes->pluck('pivot.cantidad', 'id_ingrediente') : collect();
    $precios = $pizza->exists ? $pizza->tamanos->pluck('pivot.precio', 'id_tamano') : collect();
@endphp
<div class="titulo"><h1>{{ $pizza->exists ? 'Editar «' . $pizza->nombre . '»' : 'Nueva pizza' }}</h1></div>
<form method="POST" action="{{ $pizza->exists ? route('pizzas.update', $pizza) : route('pizzas.store') }}" class="row g-3" enctype="multipart/form-data">
    @csrf @if ($pizza->exists) @method('PUT') @endif
    <div class="col-lg-5">
        <div class="panel">
            @include('partials.campo', ['n' => 'nombre', 'l' => 'Nombre', 'v' => $pizza->nombre, 'req' => true])
            <div class="mb-3"><label class="form-label" for="id_categoria">Categoría</label>
                <select class="form-select" id="id_categoria" name="id_categoria">@foreach ($categorias as $c)<option value="{{ $c->id_categoria }}" @selected(old('id_categoria', $pizza->id_categoria) == $c->id_categoria)>{{ $c->nombre_categoria }}</option>@endforeach</select></div>

            <div class="form-label">Precio por tamaño (Bs)</div>
            <div class="precio-tam mb-1">
                @foreach ($tamanos as $t)
                    <div><label class="small muted" for="precio{{ $t->id_tamano }}">{{ $t->nombre }} · {{ $t->diametro_cm }} cm</label>
                        <input class="form-control text-end @error('precios') is-invalid @enderror" type="number" step="0.5" min="0" id="precio{{ $t->id_tamano }}"
                               name="precios[{{ $t->id_tamano }}]" data-factor="{{ $t->factor }}" value="{{ old('precios.' . $t->id_tamano, $precios[$t->id_tamano] ?? '') }}"></div>
                @endforeach
            </div>
            @error('precios')<div class="small" style="color:var(--negative-ink)">{{ $message }}</div>@enderror
            <p class="small-muted mb-3">Al escribir el de la mediana se sugieren los otros (×0.6 y ×1.5); puedes cambiarlos. Vacío = no se vende en ese tamaño.</p>

            <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="activa" name="activa" value="1" @checked(old('activa', $pizza->activa))><label class="form-check-label" for="activa">Mostrar en el menú</label></div>
            <button class="btn btn-primary">Guardar</button> <a class="btn btn-outline-secondary" href="{{ route('pizzas.index') }}">Cancelar</a>
        </div>
        <div class="panel">
            <div class="panel-titulo mb-2">Foto</div>
            <img class="foto-prev mb-2" id="prev" src="{{ $pizza->exists ? $pizza->imagenUrl() : asset('img/pizzas/sin-foto.svg') }}" alt="Foto de la pizza">
            <input class="form-control @error('imagen') is-invalid @enderror" type="file" name="imagen" id="imagen" accept="image/jpeg,image/png,image/webp">
            @error('imagen')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="small-muted mt-1">JPG, PNG o WEBP · máximo 2 MB. Se ve en el menú de la página y al vender.</div>
        </div>
    </div>
    <div class="col-lg-7"><div class="panel">
        <div class="panel-titulo">Receta de la pizza mediana</div>
        <p class="muted">Cantidad de cada ingrediente para <b>una</b> mediana. Deja vacío lo que no lleva. La masa no va aquí: cada tamaño usa su propia masa.</p>
        <table class="table align-middle">
            @foreach ($ingredientes as $i)
                <tr><td><label for="r{{ $i->id_ingrediente }}">{{ $i->nombre }}</label></td>
                    <td style="width:170px"><div class="input-group input-group-sm">
                        <input class="form-control text-end" type="number" step="0.001" min="0" id="r{{ $i->id_ingrediente }}" name="receta[{{ $i->id_ingrediente }}]" value="{{ old('receta.' . $i->id_ingrediente, isset($receta[$i->id_ingrediente]) ? rtrim(rtrim(number_format($receta[$i->id_ingrediente], 3, '.', ''), '0'), '.') : '') }}">
                        <span class="input-group-text">{{ $i->unidad_medida }}</span></div></td></tr>
            @endforeach
        </table>
    </div></div>
</form>
@endsection
@push('scripts')
<script>
(() => {
    const campos = [...document.querySelectorAll('[name^="precios"]')];
    const mediana = campos.find(c => parseFloat(c.dataset.factor) === 1);
    const tocados = new Set(campos.filter(c => c.value !== '').map(c => c.id));
    campos.forEach(c => c.addEventListener('input', () => tocados.add(c.id)));
    mediana?.addEventListener('input', () => {
        const base = parseFloat(mediana.value);
        campos.forEach(c => { if (c !== mediana && !tocados.has(c.id) && base > 0) c.value = (Math.round(base * parseFloat(c.dataset.factor) * 2) / 2).toFixed(2); });
    });
    document.getElementById('imagen').addEventListener('change', e => {
        const f = e.target.files[0]; if (f) document.getElementById('prev').src = URL.createObjectURL(f);
    });
})();
</script>
@endpush
