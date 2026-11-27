@props(['name', 'title', 'low' => 2, 'value' => null])
{{-- Five radio buttons; the label order is 1..5 so the JS highlight can use the index. --}}
<div class="stars" role="radiogroup" aria-label="{{ $title }}" data-key="{{ $name }}" data-title="{{ $title }}" data-low="{{ $low }}">
    @foreach (range(1, 5) as $n)
        <label title="{{ $n }}">
            <input type="radio" name="{{ $name }}" value="{{ $n }}" class="sr-only" @checked((int) $value === $n)>
            <svg viewBox="0 0 24 24" stroke-width="1" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            <span class="sr-only">{{ $n }}/5</span>
        </label>
    @endforeach
</div>
