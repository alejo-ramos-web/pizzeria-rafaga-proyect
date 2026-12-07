@extends('layouts.app')
@section('titulo', 'Menú y recetas')
@section('contenido')
<div class="titulo"><div><h1>Menú y recetas</h1><p>Cada pizza gasta 1 masa de su tamaño + su receta × el factor del tamaño (personal ×0.6 · mediana ×1 · familiar ×1.5)</p></div><a class="btn btn-primary" href="{{ route('pizzas.create') }}"><i class="bi bi-plus-lg"></i> Nueva pizza</a></div>
<div class="panel"><div class="table-responsive"><table class="table align-middle">
    <thead><tr><th></th><th>Pizza</th><th>Categoría</th>@foreach ($tamanos as $t)<th class="num">{{ $t->nombre }}<br><span class="small-muted">{{ $t->diametro_cm }} cm</span></th>@endforeach<th>Receta (mediana)</th><th>Estado</th><th></th></tr></thead>
    @foreach ($pizzas as $p)
        <tr><td><img class="mini-foto" src="{{ $p->imagenUrl() }}" alt=""></td>
            <td><b>{{ $p->nombre }}</b></td><td>{{ $p->categoria->nombre_categoria }}</td>
            @foreach ($tamanos as $t)
                @php $d = $p->disponible[$t->id_tamano] ?? null; @endphp
                <td class="num">@if ($d)@bs($d['precio'])<br><span class="small-muted" style="{{ $d['alcanza'] <= 3 ? 'color:var(--warning);font-weight:600' : '' }}">alcanza {{ $d['alcanza'] }}</span>@else<span class="small-muted">no se vende</span>@endif</td>
            @endforeach
            <td class="small">{{ $p->ingredientes->map(fn ($i) => $i->nombre . ' ' . rtrim(rtrim(number_format($i->pivot->cantidad, 3), '0'), '.') . ' ' . $i->unidad_medida)->implode(' · ') ?: 'sin receta' }}</td>
            <td>@if (! $p->activa)<span class="pill pill-entregado">Oculta</span>@elseif ($p->agotadaHoy())<span class="pill pill-anulado">Agotada hoy</span>@else<span class="pill pill-ok">En el menú</span>@endif</td>
            <td class="num text-nowrap">@include('partials.acciones', ['editar' => route('pizzas.edit', $p), 'borrar' => route('pizzas.destroy', $p), 'nombre' => $p->nombre])</td></tr>
    @endforeach
</table></div></div>
@endsection
