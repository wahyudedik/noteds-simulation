@props([
    'id' => 'confirm-dialog',
    'title' => 'Konfirmasi',
    'message' => 'Apakah Anda yakin?',
    'confirmText' => 'Ya, Konfirmasi',
    'cancelText' => 'Batal',
    'confirmUrl' => '',
    'method' => 'POST',
    'destructive' => false,
])

<div
    x-data="{ open: false }"
    x-on:confirm-dialog.window="
        if ($event.detail.id === '{{ $id }}') {
            open = true;
        }
    "
    x-on:keydown.escape.window="open = false"
    x-cloak
>
    {{-- Overlay --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm px-4"
        x-on:click.self="open = false"
    >
        {{-- Dialog --}}
        <div
            x-show="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-md w-full p-6"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirm-dialog-title-{{ $id }}"
        >
            {{-- Icon --}}
            <div class="flex items-center justify-center w-12 h-12 mx-auto mb-4 rounded-full {{ $destructive ? 'bg-red-100 dark:bg-red-900/30' : 'bg-gray-100 dark:bg-gray-700' }}">
                @if($destructive)
                    <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
                    </svg>
                @else
                    <svg class="w-6 h-6 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                @endif
            </div>

            {{-- Title --}}
            <h3 id="confirm-dialog-title-{{ $id }}" class="text-lg font-semibold text-gray-900 dark:text-white text-center">
                {{ $title }}
            </h3>

            {{-- Message --}}
            <p class="text-sm text-gray-500 dark:text-gray-400 text-center mt-2">
                {{ $message }}
            </p>

            {{-- Actions --}}
            <div class="flex gap-3 mt-6">
                <button
                    type="button"
                    x-on:click="open = false"
                    class="flex-1 px-4 py-2.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium rounded-xl transition"
                >
                    {{ $cancelText }}
                </button>

                @if($confirmUrl)
                    <form action="{{ $confirmUrl }}" method="POST" class="flex-1">
                        @csrf
                        @method($method)
                        <button
                            type="submit"
                            class="w-full px-4 py-2.5 text-sm font-medium rounded-xl transition text-white {{ $destructive ? 'bg-red-600 hover:bg-red-700' : 'bg-blue-600 hover:bg-blue-700' }}"
                        >
                            {{ $confirmText }}
                        </button>
                    </form>
                @else
                    <button
                        type="button"
                        x-on:click="$dispatch('confirm-action-{{ $id }}'); open = false"
                        class="flex-1 px-4 py-2.5 text-sm font-medium rounded-xl transition text-white {{ $destructive ? 'bg-red-600 hover:bg-red-700' : 'bg-blue-600 hover:bg-blue-700' }}"
                    >
                        {{ $confirmText }}
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
