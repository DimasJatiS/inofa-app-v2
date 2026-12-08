{{--
    Password rules checklist. Mirrors Password::defaults() in AppServiceProvider, so keep both in step.
    Needs an Alpine variable holding the password (default name: pwd); each rule turns green once met.
--}}
@props(['model' => 'pwd'])

@php
    $rules = [
        ['At least 8 characters', "{$model}.length >= 8"],
        ['At least 1 uppercase letter', "/\\p{Lu}/u.test({$model})"],
        ['At least 1 number', "/\\p{N}/u.test({$model})"],
    ];
@endphp

<ul {{ $attributes->merge(['class' => 'mt-2 space-y-1 font-sans text-b-3']) }} aria-label="Password requirements">
    @foreach ($rules as [$label, $test])
        <li class="flex items-center gap-2 transition-colors"
            :class="({{ $test }}) ? 'text-green-600' : 'text-neutral-500'">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path x-show="{{ $test }}" d="M7.5 12L10.5 15L16.5 9" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round" />
                <path d="M22 12C22 17.5228 17.5228 22 12 22C6.47715 22 2 17.5228 2 12C2 6.47715 6.47715 2 12 2C17.5228 2 22 6.47715 22 12Z"
                    stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span>{{ $label }}</span>
            <span class="sr-only" x-text="({{ $test }}) ? '(met)' : '(not met)'"></span>
        </li>
    @endforeach
</ul>
