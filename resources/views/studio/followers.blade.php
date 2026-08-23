<x-studio-layout :pageTitle="'Followers Saya'">
    <div class="max-w-4xl mx-auto">
        {{-- Summary --}}
        <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm p-6 mb-6">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-blue-50 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                        <svg class="w-6 h-6 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $followers->total() }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Followers</p>
                    </div>
                </div>
                @if($followers->total() > 0)
                    <a href="{{ route('studio.followers.broadcast') }}" class="inline-flex items-center px-4 py-2 bg-purple-500 hover:bg-purple-600 text-white text-sm font-semibold rounded-lg transition shadow-sm">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                        </svg>
                        Kirim Pesan
                    </a>
                @endif
            </div>
        </div>

        {{-- Followers List --}}
        @if($followers->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($followers as $follow)
                    @php
                        $followerUser = $follow->follower;
                    @endphp
                    <a href="{{ route('creators.show', $followerUser->username) }}" class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm p-4 hover:shadow-md transition flex items-center gap-4">
                        @if($followerUser->avatar)
                            <img src="{{ Storage::disk('public')->url($followerUser->avatar) }}" alt="{{ $followerUser->name }}" class="w-12 h-12 rounded-full object-cover shrink-0" />
                        @else
                            <div class="w-12 h-12 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-sm font-semibold shrink-0">{{ strtoupper(substr($followerUser->name, 0, 1)) }}</div>
                        @endif
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $followerUser->name }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $followerUser->bio ?? 'Tidak ada bio' }}</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Followed {{ $follow->created_at->diffForHumans() }}</p>
                        </div>
                        <svg class="w-4 h-4 text-gray-300 dark:text-gray-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $followers->links() }}
            </div>
        @else
            <div class="text-center py-16 bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm">
                <svg class="w-16 h-16 text-gray-300 dark:text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Belum ada followers</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Bagikan profil Anda untuk mendapatkan followers.</p>
            </div>
        @endif
    </div>
</x-studio-layout>
