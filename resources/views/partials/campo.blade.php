<div class="mb-3 {{ $col ?? '' }}">
    <label class="form-label" for="{{ $n }}">{{ $l }}</label>
    <input class="form-control @error($n) is-invalid @enderror" id="{{ $n }}" name="{{ $n }}" type="{{ $t ?? 'text' }}" value="{{ old($n, $v ?? '') }}"
           @isset($step) step="{{ $step }}" @endisset @isset($min) min="{{ $min }}" @endisset @if ($req ?? false) required @endif @isset($ph) placeholder="{{ $ph }}" @endisset>
    @error($n)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
