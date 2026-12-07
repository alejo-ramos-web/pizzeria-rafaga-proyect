@php $lista = collect($errors->getMessages())->except(['consulta'])->flatten(); @endphp
@if (session('ok'))
    <div class="alert alert-success aparece" role="status"><i class="bi bi-check-circle me-1"></i>{{ session('ok') }}</div>
@endif
@if (session('aviso'))
    <div class="alert alert-warning aparece" role="status"><i class="bi bi-exclamation-triangle me-1"></i>{{ session('aviso') }}</div>
@endif
@if ($lista->isNotEmpty())
    <div class="alert alert-danger aparece" role="alert">
        @if ($lista->count() === 1)
            <i class="bi bi-x-circle me-1"></i>{{ $lista->first() }}
        @else
            <ul class="mb-0 ps-3">@foreach ($lista as $e)<li>{{ $e }}</li>@endforeach</ul>
        @endif
    </div>
@endif
