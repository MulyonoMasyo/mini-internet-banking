<x-guest-layout>
    <div class="mb-4 text-center">
        <h2 class="text-lg font-bold text-slate-800">Pembukaan Rekening Baru</h2>
        <p class="text-xs text-slate-500">Nomor rekening 10 digit dibuat otomatis setelah registrasi</p>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div>
            <x-input-label for="name" value="Nama Lengkap" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required
                autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')"
                required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Password Login" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required
                autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" value="Konfirmasi Password" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password"
                name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="mt-5 pt-4 border-t border-slate-200">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">Keamanan Transaksi</p>

            <div>
                <x-input-label for="pin" value="PIN Transaksi (6 Digit Angka)" />
                <x-text-input id="pin" class="block mt-1 w-full tracking-widest font-mono" type="password"
                    name="pin" maxlength="6" inputmode="numeric" required />
                <x-input-error :messages="$errors->get('pin')" class="mt-2" />
            </div>

            <div class="mt-4">
                <x-input-label for="pin_confirmation" value="Konfirmasi PIN Transaksi" />
                <x-text-input id="pin_confirmation" class="block mt-1 w-full tracking-widest font-mono" type="password"
                    name="pin_confirmation" maxlength="6" inputmode="numeric" required />
            </div>
        </div>

        <div class="flex items-center justify-between mt-6">
            <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('login') }}">
                Sudah punya rekening?
            </a>

            <x-primary-button>
                Daftar & Buat Rekening
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
