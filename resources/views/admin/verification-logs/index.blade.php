<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-white leading-tight">
                <svg class="inline w-5 h-5 mr-1 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                Riwayat Verifikasi & Status Akun
            </h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-2 px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 text-sm font-medium rounded-lg transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Kembali ke Pengguna
                </a>
                <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300">&larr; Kembali</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <p class="text-sm text-gray-500 dark:text-gray-400">
            Audit trail seluruh tindakan verifikasi email, pencabutan verifikasi, serta aktivasi dan penonaktifan akun di platform.
        </p>

        {{-- Statistik per aksi --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @php
                $statCards = [
                    'email_verified' => [
                        'label' => 'Email Diverifikasi',
                        'value' => $stats['email_verified'] ?? 0,
                        'valueClass' => 'text-emerald-600 dark:text-emerald-400',
                        'iconClass' => 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400',
                        'icon' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
                    ],
                    'email_revoked' => [
                        'label' => 'Verifikasi Dicabut',
                        'value' => $stats['email_revoked'] ?? 0,
                        'valueClass' => 'text-amber-600 dark:text-amber-400',
                        'iconClass' => 'bg-amber-100 dark:bg-amber-900/30 text-amber-600 dark:text-amber-400',
                        'icon' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z',
                    ],
                    'account_deactivated' => [
                        'label' => 'Akun Dinonaktifkan',
                        'value' => $stats['account_deactivated'] ?? 0,
                        'valueClass' => 'text-rose-600 dark:text-rose-400',
                        'iconClass' => 'bg-rose-100 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400',
                        'icon' => 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636',
                    ],
                    'account_activated' => [
                        'label' => 'Akun Diaktifkan',
                        'value' => $stats['account_activated'] ?? 0,
                        'valueClass' => 'text-sky-600 dark:text-sky-400',
                        'iconClass' => 'bg-sky-100 dark:bg-sky-900/30 text-sky-600 dark:text-sky-400',
                        'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
                    ],
                ];
            @endphp

            @foreach($statCards as $key => $card)
                <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl p-5 shadow-sm">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 {{ $card['iconClass'] }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/></svg>
                        </div>
                        <div class="min-w-0">
                            <div class="text-2xl font-bold {{ $card['valueClass'] }}">{{ number_format($card['value']) }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $card['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Filter --}}
        <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl p-4 shadow-sm">
            <form action="{{ route('admin.verification-logs.index') }}" method="GET" class="flex flex-wrap gap-3 items-end">
                <div class="min-w-[180px] flex-1">
                    <label for="filter-action" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Aksi</label>
                    <select id="filter-action" name="action" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-white rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua aksi</option>
                        @foreach($actions as $value => $label)
                            <option value="{{ $value }}" @selected(request('action') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[180px] flex-1">
                    <label for="filter-admin" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Pelaku</label>
                    <select id="filter-admin" name="admin_id" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-white rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua pelaku</option>
                        @foreach($admins as $admin)
                            <option value="{{ $admin->id }}" @selected((string) request('admin_id') === (string) $admin->id)>{{ $admin->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-[160px] flex-1">
                    <label for="filter-source" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Sumber</label>
                    <select id="filter-source" name="source" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-white rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua sumber</option>
                        <option value="admin_manual" @selected(request('source') === 'admin_manual')>Admin Manual</option>
                        <option value="self" @selected(request('source') === 'self')>Self</option>
                        <option value="oauth" @selected(request('source') === 'oauth')>OAuth</option>
                    </select>
                </div>

                <div class="min-w-[220px] flex-[2]">
                    <label for="filter-q" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Cari pengguna</label>
                    <input id="filter-q" type="text" name="q" value="{{ request('q') }}" placeholder="Nama atau email..."
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-white rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
                </div>

                <div class="min-w-[140px]">
                    <label for="filter-from" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Dari</label>
                    <input id="filter-from" type="date" name="from" value="{{ request('from') }}"
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-white rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
                </div>

                <div class="min-w-[140px]">
                    <label for="filter-to" class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Sampai</label>
                    <input id="filter-to" type="date" name="to" value="{{ request('to') }}"
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 dark:bg-gray-900 dark:text-white rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        Terapkan
                    </button>
                    @if(request()->hasAny(['action', 'admin_id', 'source', 'q', 'from', 'to']))
                        <a href="{{ route('admin.verification-logs.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 text-sm font-medium rounded-lg transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tabel --}}
        <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
            @if($logs->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-100 dark:border-gray-700 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">
                                <th class="px-5 py-3 whitespace-nowrap">Waktu</th>
                                <th class="px-5 py-3">Pengguna</th>
                                <th class="px-5 py-3 whitespace-nowrap">Aksi</th>
                                <th class="px-5 py-3 whitespace-nowrap">Pelaku</th>
                                <th class="px-5 py-3 whitespace-nowrap">Sumber</th>
                                <th class="px-5 py-3 whitespace-nowrap">IP</th>
                                <th class="px-5 py-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($logs as $log)
                                <tr class="align-top hover:bg-gray-50 dark:hover:bg-gray-700/40 transition">
                                    <td class="px-5 py-3 whitespace-nowrap text-gray-500 dark:text-gray-400">
                                        {{ $log->created_at?->translatedFormat('d M Y H:i') ?? '—' }}
                                    </td>
                                    <td class="px-5 py-3">
                                        @if($log->user)
                                            <a href="{{ route('admin.users.show', $log->user) }}" class="font-medium text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition">
                                                {{ $log->user->name }}
                                            </a>
                                        @else
                                            <span class="font-medium text-gray-400 dark:text-gray-500 italic">Pengguna dihapus</span>
                                        @endif
                                        <div class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-[220px]">
                                            {{ $log->email ?? $log->user?->email ?? '—' }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        @switch($log->action)
                                            @case('email_verified')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400 rounded-full">Email Diverifikasi</span>
                                                @break
                                            @case('email_revoked')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 rounded-full">Verifikasi Dicabut</span>
                                                @break
                                            @case('account_deactivated')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400 rounded-full">Akun Dinonaktifkan</span>
                                                @break
                                            @case('account_activated')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium bg-sky-100 text-sky-700 dark:bg-sky-900/30 dark:text-sky-400 rounded-full">Akun Diaktifkan</span>
                                                @break
                                            @default
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 rounded-full">{{ $log->action }}</span>
                                        @endswitch
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-gray-700 dark:text-gray-300">
                                        {{ $log->admin?->name ?? 'Sistem' }}
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 rounded-full">
                                            {{ $log->source }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-gray-500 dark:text-gray-400 font-mono text-xs">
                                        {{ $log->ip_address ?? '—' }}
                                    </td>
                                    <td class="px-5 py-3 text-gray-500 dark:text-gray-400 max-w-[240px]">
                                        @if($log->notes)
                                            <span title="{{ $log->notes }}">{{ Str::limit($log->notes, 60) }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700">
                    {{ $logs->links() }}
                </div>
            @else
                <x-empty-state
                    title="Belum ada riwayat"
                    description="Belum ada catatan verifikasi atau perubahan status akun yang cocok dengan filter yang dipilih.">
                    @if(request()->hasAny(['action', 'admin_id', 'source', 'q', 'from', 'to']))
                        <a href="{{ route('admin.verification-logs.index') }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300 text-sm font-medium rounded-lg transition">
                            Hapus filter
                        </a>
                    @endif
                </x-empty-state>
            @endif
        </div>
    </div>
</x-app-layout>
