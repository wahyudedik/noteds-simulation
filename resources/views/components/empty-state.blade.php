@props([
    'icon' => null,
    'title' => 'Tidak ada data',
    'description' => '',
    'actionUrl' => null,
    'actionText' => null,
])

<div class="text-center py-16 px-4">
    {{-- Icon --}}
    <div class="mx-auto mb-4 w-16 h-16 text-gray-300 dark:text-gray-600">
        @if($icon)
            {!! $icon !!}
        @else
            <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
        @endif
    </div>

    {{-- Title --}}
    <h3 class="text-lg font-medium text-gray-900 dark:text-white">{{ $title }}</h3>

    {{-- Description --}}
    @if($description)
        <p class="text-gray-500 dark:text-gray-400 text-sm mt-2 max-w-md mx-auto">{{ $description }}</p>
    @endif

    {{-- Action Button --}}
    @if($actionUrl && $actionText)
        <a href="{{ $actionUrl }}" class="inline-flex items-center gap-2 mt-4 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium rounded-lg transition">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            {{ $actionText }}
        </a>
    @endif

    {{ $slot }}
</div>
