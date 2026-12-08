{{-- Two-column auth page in the same style as login/register: illustration panel left, form right --}}
@props(['heading', 'subheading' => null])

<div class="min-h-screen grid md:grid-cols-2 px-2 md:px-0">

    {{-- LEFT PANEL --}}
    <div
        class="hidden md:flex relative items-center justify-center bg-gradient-to-br from-primary-200 via-primary-100 to-primary-200 p-6 md:max-h-screen md:sticky md:top-0">
        <div class="absolute left-24 top-12">
            <a href="{{ url('/') }}" class="flex items-center justify-center gap-4">
                <img src="{{ asset('assets/vector/logo.svg') }}" alt="Inofa" class="h-8 w-auto">
                <span class="text-neutral-800 text-h-5 font-sans">Inofa</span>
            </a>
        </div>

        <div class="max-w-xl">
            <h2 class="font-sans text-h-2 text-start text-neutral-800 mb-4">{{ $heading }}</h2>
            @if ($subheading)
                <p class="font-sans text-h-7 text-neutral-700">{{ $subheading }}</p>
            @endif
        </div>

        <footer class="absolute left-1/4 bottom-6 py-6 text-center border-t border-neutral-200">
            <p class="font-sans text-b-2 text-neutral-500">
                © 2025 Inofa. All rights reserved.
                <a href="#" class="text-primary-500 hover:underline">Terms of Use</a> &
                <a href="#" class="text-primary-500 hover:underline">Privacy Policy</a>
            </p>
        </footer>
    </div>

    {{-- RIGHT PANEL --}}
    <div class="flex items-center justify-center p-4 sm:p-6">
        <div class="w-full max-w-lg">
            <div class="md:hidden mb-8">
                <a href="{{ url('/') }}" class="flex items-center gap-3">
                    <img src="{{ asset('assets/vector/logo.svg') }}" alt="Inofa" class="h-8 w-auto">
                    <span class="text-neutral-800 text-h-5 font-sans">Inofa</span>
                </a>
            </div>

            {{ $slot }}
        </div>
    </div>
</div>
