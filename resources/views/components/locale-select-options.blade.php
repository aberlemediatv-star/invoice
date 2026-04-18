@php
    $groups = config('locales.groups', []);
    $labels = config('locales.labels', []);
@endphp
@foreach ($groups as $group)
    <optgroup label="{{ $group['label'] }}">
        @foreach ($group['locales'] as $code)
            @php
                $label = $labels[$code] ?? strtoupper($code);
            @endphp
            <option value="{{ $code }}">{{ $label }}</option>
        @endforeach
    </optgroup>
@endforeach
