<x-studio-layout :pageTitle="'Kirim Broadcast'">
    <div class="max-w-4xl mx-auto">
        {{-- Header --}}
        <div class="mb-6">
            <a href="{{ route('studio.followers') }}" class="inline-flex items-center text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 transition">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Kembali ke Followers
            </a>
        </div>

        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="bg-green-50 dark:bg-green-900/30 border border-green-200 dark:border-green-800 rounded-xl p-4 mb-6">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-green-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="text-sm text-green-700 dark:text-green-300">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 rounded-xl p-4 mb-6">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <p class="text-sm text-red-700 dark:text-red-300">{{ session('error') }}</p>
                </div>
            </div>
        @endif

        {{-- Stats Card --}}
        <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm p-6 mb-6">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 bg-purple-50 dark:bg-purple-900/30 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                    </svg>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($followerCount) }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Followers yang akan menerima pesan</p>
                </div>
            </div>
        </div>

        {{-- Empty State --}}
        @if($followerCount === 0)
            <div class="text-center py-16 bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm">
                <svg class="w-16 h-16 text-gray-300 dark:text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Belum ada followers</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Anda perlu memiliki followers terlebih dahulu untuk mengirim broadcast.</p>
                <a href="{{ route('studio.followers') }}" class="inline-flex items-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white text-sm font-medium rounded-lg transition">
                    Lihat Followers
                </a>
            </div>
        @else
            {{-- Broadcast Form --}}
            <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm p-6" x-data="broadcastForm()">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Pesan Broadcast</h3>

                <form action="{{ route('studio.followers.broadcast.send') }}" method="POST" @submit="return confirm()">
                    @csrf

                    {{-- Message Input --}}
                    <div class="mb-4">
                        <label for="message" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Pesan</label>
                        <textarea
                            id="message"
                            name="message"
                            rows="5"
                            maxlength="2000"
                            placeholder="Tulis pesan broadcast Anda di sini..."
                            class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-3 text-sm text-gray-900 dark:text-white bg-white dark:bg-gray-700 focus:ring-2 focus:ring-purple-500 focus:border-transparent resize-none transition"
                            @input="updatePreview()"
                            :disabled="isRateLimited"
                            required
                        >{{ old('message') }}</textarea>
                        @error('message')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                        <div class="flex justify-between mt-1">
                            <p class="text-xs text-gray-400 dark:text-gray-500">Plain text, boleh mengandung emoji</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500" x-text="charCount + '/2000'"></p>
                        </div>
                    </div>

                    {{-- Preview --}}
                    <div class="mb-6" x-show="message.length > 0" x-transition>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Preview Notifikasi</label>
                        <div class="bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-600 rounded-lg p-4">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-full bg-purple-100 dark:bg-purple-900/50 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white">Pesan dari {{ $user->name }}</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 whitespace-pre-wrap" x-text="message"></p>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-2">Baru saja</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Rate Limit Warning --}}
                    @if($isRateLimited)
                        <div class="bg-yellow-50 dark:bg-yellow-900/30 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4 mb-4">
                            <div class="flex items-center gap-3">
                                <svg class="w-5 h-5 text-yellow-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <p class="text-sm text-yellow-700 dark:text-yellow-300">
                                    Anda sudah mengirim broadcast baru-baru ini. Tunggu {{ \Carbon\Carbon::now()->addSeconds($retryAfter)->diffForHumans() }} lagi.
                                </p>
                            </div>
                        </div>
                    @endif

                    {{-- Submit Button --}}
                    <div class="flex items-center gap-4">
                        <button
                            type="submit"
                            class="inline-flex items-center px-6 py-3 bg-purple-500 hover:bg-purple-600 text-white text-sm font-semibold rounded-lg transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed"
                            :disabled="isRateLimited || message.length === 0"
                        >
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                            Kirim ke {{ number_format($followerCount) }} Followers
                        </button>
                        <a href="{{ route('studio.followers') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300 transition">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        @endif
    </div>

    @push('scripts')
    <script>
        function broadcastForm() {
            return {
                message: '{{ old('message') }}',
                get charCount() {
                    return this.message.length;
                },
                get isRateLimited() {
                    return {{ $isRateLimited ? 'true' : 'false' }};
                },
                updatePreview() {
                    // Preview updates automatically via x-text binding
                }
            }
        }
    </script>
    @endpush
</x-studio-layout>
