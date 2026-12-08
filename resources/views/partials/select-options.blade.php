{{-- @include('partials.select-options', ['items'=>[...], 'selected'=>..., 'placeholder'=>...]) --}}
@if (!empty($placeholder))<option value="">{{ $placeholder }}</option>@endif
@foreach ($items as $k => $v)
    @php $val = is_int($k) && !($assoc ?? false) ? $v : $k; @endphp
    <option value="{{ $val }}" @selected((string) $selected === (string) $val)>{{ $v }}</option>
@endforeach
