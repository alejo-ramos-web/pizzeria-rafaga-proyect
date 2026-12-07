<table class="table">
    <thead><tr><th>Fecha</th>@isset($conEmpleado)<th>Cajero</th>@endisset<th class="num">Inicial</th><th class="num">Esperado</th><th class="num">Contado</th><th class="num">Diferencia</th></tr></thead>
    @forelse ($cajas as $c)
        <tr>
            <td>{{ $c->fecha_apertura->format('d/m/Y') }} <span class="small-muted">{{ $c->fecha_apertura->format('H:i') }}–{{ $c->fecha_cierre?->format('H:i') ?? 'abierta' }}</span></td>
            @isset($conEmpleado)<td>{{ $c->empleado->nombre }}</td>@endisset
            <td class="num">@bs($c->monto_inicial)</td>
            <td class="num">{{ $c->monto_esperado !== null ? 'Bs ' . number_format($c->monto_esperado, 2) : '—' }}</td>
            <td class="num">{{ $c->monto_contado !== null ? 'Bs ' . number_format($c->monto_contado, 2) : '—' }}</td>
            <td class="num">
                @php $d = $c->diferencia(); @endphp
                @if ($d === null)—@elseif ($d == 0)<span class="pill pill-ok">Cuadra</span>@else<span class="pill pill-debe" title="{{ $c->observacion }}">{{ $d < 0 ? 'Falta' : 'Sobra' }} @bs(abs($d))</span>@endif
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted text-center py-3">Sin cierres todavía.</td></tr>
    @endforelse
</table>
