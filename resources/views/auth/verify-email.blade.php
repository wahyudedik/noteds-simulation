<x-guest-layout>
    {{-- Header --}}
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Verifikasi Email</h2>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Terima kasih telah mendaftar! Sebelum memulai, silakan verifikasi alamat email Anda dengan mengklik link yang kami kirimkan.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 p-3 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl text-sm text-green-700 dark:text-green-400">
            {{ __('Link verifikasi baru telah dikirim ke alamat email Anda.') }}
        </div>
    @endif

    {{-- Bantuan verifikasi manual via WhatsApp --}}
    @php
        $whatsappNumber = config('app.whatsapp', '6281529211963');
        $whatsappMessage = 'Halo Superadmin NotEDs, saya butuh bantuan verifikasi email akun saya';

        if (auth()->user()?->email !== null) {
            $whatsappMessage .= ' ('.auth()->user()->email.')';
        }

        $whatsappUrl = 'https://wa.me/'.$whatsappNumber.'?text='.rawurlencode($whatsappMessage);
    @endphp

    <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-300">
        <p class="font-semibold text-blue-900 dark:text-blue-200">Belum menerima email verifikasi atau butuh verifikasi manual?</p>
        <p class="mt-1">
            Hubungi Superadmin via
            <a href="{{ $whatsappUrl }}"
               target="_blank"
               rel="noopener noreferrer"
               class="font-semibold underline underline-offset-2 hover:text-blue-600 dark:hover:text-blue-200">
                WhatsApp
            </a>.
        </p>
    </div>

    <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="w-full sm:w-auto flex justify-center items-center px-4 py-3 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-md transition duration-200 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                {{ __('Kirim Ulang Email Verifikasi') }}
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 underline transition">
                {{ __('Keluar') }}
            </button>
        </form>
    </div>
</x-guest-layout>
