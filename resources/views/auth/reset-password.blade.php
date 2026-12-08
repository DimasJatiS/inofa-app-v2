<x-guest-layout>
    <x-slot:title>Set New Password - Inofa</x-slot:title>

    <x-auth-split heading="Set a new password"
        subheading="Choose a strong password to keep your Inofa account and projects safe.">

        <h1 class="font-sans text-h-5 sm:text-h-4 text-neutral-800 mb-2">Create a new password</h1>
        <p class="font-sans text-b-2 sm:text-b-1 text-neutral-600 mb-6">
            Your new password must meet all the requirements below.
        </p>

        <form method="POST" action="{{ route('password.store') }}" class="space-y-4"
            x-data="{
                pwd: '',
                pwdC: '',
                show: false,
                get valid() { return this.pwd.length >= 8 && /\p{Lu}/u.test(this.pwd) && /\p{N}/u.test(this.pwd) },
                get matches() { return this.pwd !== '' && this.pwd === this.pwdC },
            }">
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            {{-- Email: fixed when it came from the reset link, since the token only works for that address --}}
            @php($linkEmail = $request->email)
            <div>
                <x-input-label for="email" value="Email" class="font-sans text-b-3 text-neutral-700" />
                <x-text-input id="email" type="email" name="email" :value="old('email', $linkEmail)" required
                    autocomplete="username" :readonly="(bool) $linkEmail" :autofocus="! $linkEmail"
                    class="mt-1 block w-full px-3 sm:px-4 py-2 rounded-lg border border-neutral-300
                           font-sans text-b-2 sm:text-b-1 placeholder-neutral-400
                           focus:ring-1 focus:ring-primary-500 read-only:bg-neutral-50 read-only:text-neutral-600" />
                <x-input-error :messages="$errors->get('email')" class="mt-1" />
                @if ($errors->has('email'))
                    <p class="mt-1 font-sans text-b-3 text-neutral-600">
                        Link not working? <a href="{{ route('password.request') }}" class="text-primary-500 underline hover:no-underline">Request a new one</a>.
                    </p>
                @endif
            </div>

            <div>
                <x-input-label for="password" value="New password" class="font-sans text-b-3 text-neutral-700" />
                <div class="relative mt-1">
                    <input id="password" name="password" x-model="pwd" :type="show ? 'text' : 'password'" required
                        autocomplete="new-password" @if ($linkEmail) autofocus @endif
                        class="block w-full px-3 sm:px-4 py-2 pr-12 rounded-lg border border-neutral-300
                               font-sans text-b-2 sm:text-b-1 placeholder-neutral-400
                               focus:ring-1 focus:ring-primary-500 focus:border-primary-500" />
                    <button type="button" @click="show = !show"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-neutral-400 hover:text-neutral-600"
                        :aria-label="show ? 'Hide password' : 'Show password'">
                        <svg x-show="!show" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg x-show="show" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
                <x-password-requirements />
                <x-input-error :messages="$errors->get('password')" class="mt-1" />
            </div>

            <div>
                <x-input-label for="password_confirmation" value="Confirm new password" class="font-sans text-b-3 text-neutral-700" />
                <input id="password_confirmation" name="password_confirmation" x-model="pwdC"
                    :type="show ? 'text' : 'password'" required autocomplete="new-password"
                    class="mt-1 block w-full px-3 sm:px-4 py-2 rounded-lg border border-neutral-300
                           font-sans text-b-2 sm:text-b-1 placeholder-neutral-400
                           focus:ring-1 focus:ring-primary-500 focus:border-primary-500" />
                <p x-show="pwdC && !matches" x-cloak class="mt-1 font-sans text-b-3 text-red-600">Passwords don't match.</p>
                <p x-show="matches" x-cloak class="mt-1 font-sans text-b-3 text-green-600">Passwords match.</p>
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1" />
            </div>

            <button type="submit" :disabled="!(valid && matches)"
                class="w-full px-4 py-2.5 rounded-lg bg-primary-500
                       font-sans text-b-2 text-white font-semibold
                       hover:bg-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-500
                       disabled:opacity-60 disabled:cursor-not-allowed">
                Reset password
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
