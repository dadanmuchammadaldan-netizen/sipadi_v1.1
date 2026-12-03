@if (count($values) === 1)
    {{ $values[0] }}
@elseif (count($values) > 1)
    <ol class="value-list">
        @foreach ($values as $value)
            <li>{{ $value }}</li>
        @endforeach
    </ol>
@else
    -
@endif
