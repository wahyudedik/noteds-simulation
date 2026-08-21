<x-app-layout x-data="{ loading: true }" x-init="setTimeout(() => loading = false, 500)">
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-white leading-tight">
            #1 Leaderboard
        </h2>
    </x-slot>

    {{-- Loading Skeleton --}}
    <template x-if="loading">
        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div class="mb-4"><div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-28 animate-pulse"></div></div>
                <div class="flex gap-2 mb-6">
                    <div class="h-9 bg-gray-200 dark:bg-gray-700 rounded-lg w-20 animate-pulse"></div>
                    <div class="h-9 bg-gray-200 dark:bg-gray-700 rounded-lg w-24 animate-pulse"></div>
                </div>
                <div class="flex gap-2 mb-6">
                    <div class="h-9 bg-gray-200 dark:bg-gray-700 rounded-lg w-28 animate-pulse"></div>
                    <div class="h-9 bg-gray-200 dark:bg-gray-700 rounded-lg w-24 animate-pulse"></div>
                    <div class="h-9 bg-gray-200 dark:bg-gray-700 rounded-lg w-28 animate-pulse"></div>
                </div>
                <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl overflow-hidden">
                    <div class="space-y-0">
                        @for($i = 0; $i < 10; $i++)
                            <div class="flex items-center gap-4 p-4 border-b border-gray-100 dark:border-gray-700 animate-pulse">
                                <div class="w-8 h-8 bg-gray-200 dark:bg-gray-700 rounded-full"></div>
                                <div class="w-10 h-10 bg-gray-200 dark:bg-gray-700 rounded-full"></div>
                                <div class="flex-1 space-y-2">
                                    <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-32"></div>
                                    <div class="h-3 bg-gray-200 dark:bg-gray-700 rounded w-20"></div>
                                </div>
                                <div class="h-4 bg-gray-200 dark:bg-gray-700 rounded w-16"></div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>
    </template>

    <div class="py-12" x-show="!loading" x-transition>
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

            <x-breadcrumb :items="[['label' => 'Leaderboard']]" />

            {{-- Leaderboard Type Tabs --}}
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold bg-gray-900 text-white dark:bg-white dark:text-gray-900 rounded-lg">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                        Poin
                    </span>
                    <a href="{{ route('leaderboard.creators') }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-medium rounded-lg transition bg-white text-gray-600 hover:bg-gray-100 border border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 dark:border-gray-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                        Creator
                    </a>
                </div>
            </div>

            {{-- Period Tabs --}}
            <div class="flex items-center gap-2 mb-6">
                @foreach(['all' => 'Semua Waktu', 'month' => 'Bulan Ini', 'week' => 'Minggu Ini'] as $key => $label)
                    <a href="{{ route('leaderboard.index', ['period' => $key]) }}"
                       class="px-4 py-2 text-sm font-medium rounded-lg transition {{ $period === $key ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 dark:border-gray-700' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            {{-- Top 3 Podium --}}
            @if($leaderboard->count() >= 3)
                <div class="flex items-end justify-center gap-2 sm:gap-4 mb-8 overflow-x-auto px-2">
                    @php
                        $podiumColors = [2 => 'from-gray-400 to-gray-500', 1 => 'from-yellow-400 to-yellow-500', 3 => 'from-amber-600 to-amber-700'];
                        $podiumHeights = [2 => 'h-28', 1 => 'h-36', 3 => 'h-24'];
                        $podiumOrder = [2, 1, 3];
                    @endphp
                    @foreach($podiumOrder as $rank)
                        @php $entry = $leaderboard[$rank - 1] ?? null; @endphp
                        @if($entry)
                            <div class="flex flex-col items-center text-center">
                                @if($entry['user']->avatar)
                                    <img src="{{ Storage::disk('public')->url($entry['user']->avatar) }}"
                                         alt="{{ $entry['user']->name }}"
                                         class="w-12 h-12 sm:w-16 sm:h-16 rounded-full object-cover border-2 {{ $rank === 1 ? 'border-yellow-400' : 'border-gray-300 dark:border-gray-600' }} shadow-lg mb-2" />
                                @else
                                    <div class="w-12 h-12 sm:w-16 sm:h-16 rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xl sm:text-2xl font-bold border-2 {{ $rank === 1 ? 'border-yellow-400' : 'border-gray-300 dark:border-gray-600' }} shadow-lg mb-2">
                                        {{ strtoupper(substr($entry['user']->name, 0, 1)) }}
                                    </div>
                                @endif
                                <p class="text-sm font-semibold text-gray-900 dark:text-white max-w-[100px] truncate">{{ $entry['user']->name }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ number_format($entry['points']) }} pts</p>
                                <div class="mt-2 w-16 sm:w-20 bg-gray-100 dark:bg-gray-700 rounded-t-lg overflow-hidden {{ $podiumHeights[$rank] }}">
                                    <div class="w-full h-full bg-gradient-to-t {{ $podiumColors[$rank] }} rounded-t-lg flex items-center justify-center">
                                        <span class="text-white text-2xl font-bold">{{ $rank }}</span>
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            {{-- Full Leaderboard Table --}}
            <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
                @if($leaderboard->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50">
                                    <th class="text-left py-3 px-3 sm:px-4 text-gray-500 dark:text-gray-400 font-medium w-12">#</th>
                                    <th class="text-left py-3 px-3 sm:px-4 text-gray-500 dark:text-gray-400 font-medium">Pengguna</th>
                                    <th class="hidden sm:table-cell text-center py-3 px-3 sm:px-4 text-gray-500 dark:text-gray-400 font-medium">Level</th>
                                    <th class="text-center py-3 px-3 sm:px-4 text-gray-500 dark:text-gray-400 font-medium">Streak</th>
                                    <th class="text-right py-3 px-3 sm:px-4 text-gray-500 dark:text-gray-400 font-medium">Poin</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                                @foreach($leaderboard as $rank => $entry)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition {{ $rank < 3 ? 'bg-yellow-50/30 dark:bg-yellow-900/10' : '' }}">
                                        <td class="py-3 px-3 sm:px-4">
                                            @if($rank < 3)
                                                @php
                                                    $rankColors = [0 => 'text-yellow-500', 1 => 'text-gray-400', 2 => 'text-amber-600'];
                                                @endphp
                                                <span class="inline-flex items-center gap-1 text-sm font-semibold {{ $rankColors[$rank] }}">
                                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                                    {{ $rank + 1 }}
                                                </span>
                                            @else
                                                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $rank + 1 }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 sm:px-4">
                                            <a href="{{ route('creators.show', $entry['user']->username) }}" class="flex items-center gap-3 hover:opacity-80 transition">
                                                @if($entry['user']->avatar)
                                                    <img src="{{ Storage::disk('public')->url($entry['user']->avatar) }}"
                                                         alt="{{ $entry['user']->name }}"
                                                         class="w-8 h-8 rounded-full object-cover" />
                                                @else
                                                    <div class="w-8 h-8 rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-600 dark:text-blue-400 flex items-center justify-center text-xs font-semibold">
                                                        {{ strtoupper(substr($entry['user']->name, 0, 1)) }}
                                                    </div>
                                                @endif
                                                <div class="min-w-0">
                                                    <span class="font-medium text-gray-900 dark:text-white hover:text-blue-600 transition block truncate">{{ $entry['user']->name }}</span>
                                                    <span class="hidden sm:block text-xs text-gray-400 dark:text-gray-500">Lv.{{ $entry['level'] }} {{ $entry['level_title'] }}</span>
                                                </div>
                                            </a>
                                        </td>
                                        <td class="hidden sm:table-cell py-3 px-3 sm:px-4 text-center">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-400 rounded-full">
                                                Lv.{{ $entry['level'] }} {{ $entry['level_title'] }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 sm:px-4 text-center">
                                            @if($entry['streak'] > 0)
                                                <span class="inline-flex items-center gap-1 text-sm">
                                                    <svg class="w-4 h-4 text-orange-500" fill="currentColor" viewBox="0 0 24 24"><path d="M12 23c-3.6 0-8-3.127-8-8.5C4 10.5 12 1 12 1s8 9.5 8 13.5c0 5.373-4.4 8.5-8 8.5zm0-18.5C8.6 7.2 6 12.1 6 14.5 6 18.649 9.134 21 12 21s6-2.351 6-6.5c0-2.4-2.6-7.3-6-10z"/><path d="M12 21c-1.657 0-4-1.343-4-4.5 0-2 2.5-6 4-8 1.5 2 4 6 4 8 0 3.157-2.343 4.5-4 4.5z" opacity="0.6"/></svg>
                                                    <span class="font-medium text-orange-600">{{ $entry['streak'] }}</span>
                                                </span>
                                            @else
                                                <span class="text-gray-400 dark:text-gray-600">—</span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 sm:px-4 text-right font-semibold text-gray-900 dark:text-white">{{ number_format($entry['points']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-16">
                        <svg class="w-16 h-16 text-gray-300 dark:text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <h3 class="text-gray-500 dark:text-gray-400 text-lg font-medium">Belum ada data leaderboard</h3>
                        <p class="text-gray-400 dark:text-gray-500 text-sm mt-2">Mulai bermain experience untuk mendapatkan poin dan naik level!</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
