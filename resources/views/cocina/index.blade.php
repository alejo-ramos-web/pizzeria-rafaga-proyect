@extends('layouts.app')
@section('titulo', 'Cocina')
@push('head')<meta http-equiv="refresh" content="15">@endpush
@section('contenido')
<div class="titulo"><div><h1>Tablero de cocina</h1><p>Se actualiza solo cada 15 segundos · a los 20 minutos un pedido se marca como atrasado</p></div></div>
@if ($stockBajo->isNotEmpty() || $agotadas->isNotEmpty())
    <div class="cocina-stock" aria-label="Avisos de stock">
        <b style="color:var(--warning)"><i class="bi bi-exclamation-triangle"></i> Se está acabando:</b>
        @foreach ($stockBajo as $i)<span class="pill pill-debe">{{ $i->nombre }} · @num($i->stock) {{ $i->unidad_medida }}</span>@endforeach
        @foreach ($agotadas as $n)<span class="pill pill-anulado">{{ $n }} (agotada hoy)</span>@endforeach
        <span class="small-muted ms-auto">Avisa al administrador para que lo compre.</span>
    </div>
@endif
<div class="tablero">
    @foreach (['nuevo' => ['Nuevos', 'Al horno', 'bi-fire'], 'en_horno' => ['En el horno', 'Listo', 'bi-check2'], 'listo' => ['Listos para entregar', null, null]] as $estado => [$titulo, $accion, $icono])
        <section class="columna">
            <h2><span>{{ $titulo }}</span><span class="cuenta">{{ $columnas[$estado]->count() }}</span></h2>
            @forelse ($columnas[$estado] as $p)
                @php $min = $p->minutosEspera(); @endphp
                <article class="comanda {{ $min >= 20 && $estado !== 'listo' ? 'atrasado' : '' }}">
                    <div class="d-flex justify-content-between align-items-baseline">
                        <span class="num">#{{ $p->id_pedido }}</span>
                        <span class="espera"><i class="bi bi-clock"></i> {{ $min }} min</span>
                    </div>
                    <div class="small-muted">{{ $p->clienteTexto() }} · {{ $p->fecha->format('H:i') }} @if ($p->esWeb())<span class="pill pill-web ms-1">web · para recoger</span>@endif</div>
                    <ul>@foreach ($p->detalles as $d)<li><b>{{ $d->cantidad }}×</b>{{ $d->pizza->nombre }} <small>{{ $d->tamano->nombre }}</small></li>@endforeach</ul>
                    @if ($accion)
                        <form method="POST" action="{{ route('cocina.avanzar', $p) }}">@csrf
                            <button class="btn {{ $estado === 'nuevo' ? 'btn-primary' : 'btn-soft' }} w-100"><i class="bi {{ $icono }}"></i> {{ $accion }}</button>
                        </form>
                    @else
                        <div class="small-muted"><i class="bi bi-bag-check"></i> Esperando que caja lo entregue</div>
                    @endif
                </article>
            @empty
                <p class="muted">Nada por aquí.</p>
            @endforelse
        </section>
    @endforeach
</div>
@endsection
