<x-guest-layout>
    <x-slot:title>Forgot Password - Inofa</x-slot:title>

    <x-auth-split heading="Forgot your password?"
        subheading="It happens to everyone. We'll email you a link so you can get back into your account.">

        <h1 class="font-sans text-h-5 sm:text-h-4 text-neutral-800 mb-2">Reset your password</h1>
        <p class="font-sans text-b-2 sm:text-b-1 text-neutral-600 mb-6">
            Enter the email address you use for Inofa and we'll send you a link to set a new password.
        </p>

        @if (session('status'))
            <div class="mb-6 flex items-start gap-3 rounded-lg border border-green-200 bg-green-50 p-4" role="status">
                <svg class="h-5 w-5 shrink-0 text-green-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <div class="font-sans">
                    <p class="text-b-2 font-semibold text-green-800">Check your email</p>
                    <p class="text-b-3 text-green-700 mt-1">
                        {{ session('status') }} The link expires in {{ config('auth.passwords.users.expire', 60) }} minutes.
                        If you don't see it, check your Spam folder.
                    </p>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4"
            x-data="{ sending: false }" @submit="sending = true">
            @csrf

            <div>
                <x-input-label for="email" value="Email" class="font-sans text-b-3 text-neutral-700" />
                <x-text-input id="email" type="email" name="email" :value="old('email')" required autofocus
                    autocomplete="email" placeholder="you@example.com"
                    class="mt-1 block w-full px-3 sm:px-4 py-2 rounded-lg border border-neutral-300
                           font-sans text-b-2 sm:text-b-1 placeholder-neutral-400
                           focus:ring-1 focus:ring-primary-500" />
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
            </div>

            <button type="submit" :disabled="sending"
                class="w-full px-4 py-2.5 rounded-lg bg-primary-500
                       font-sans text-b-2 text-white font-semibold
                       hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-500
                       disabled:opacity-60 disabled:cursor-not-allowed">
                <span x-show="!sending">Send reset link</span>
                <span x-show="sending" x-cloak>Sending…</span>
            </button>
        </form>

        <a href="{{ route('login') }}"
            class="mt-6 inline-flex items-center gap-2 font-sans text-b-2 text-primary-500 hover:underline">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            Back to log in
        </a>
    </x-auth-split>
</x-guest-layout>
