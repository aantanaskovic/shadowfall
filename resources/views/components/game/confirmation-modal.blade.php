@props([
    'show' => false,
    'alpineShow' => null,
    'eyebrow' => 'Confirmation required',
    'title' => 'Are you sure?',
    'confirmText' => 'Confirm',
    'cancelText' => 'Cancel',
    'confirmAction' => null,
    'cancelAction' => null,
    'closeAction' => null,
    'closeAlpineAction' => null,
    'closeText' => 'Close',
    'overlayClass' => '',
    'panelClass' => '',
    'eyebrowClass' => '',
    'titleClass' => '',
    'contentClass' => '',
    'closeButtonClass' => '',
])

@if ($show || $alpineShow)
    <div @if ($alpineShow) x-cloak
            x-show="{{ $alpineShow }}"
            x-transition.opacity.duration.300ms
            style="display: none;" @endif
        class="fixed inset-0 z-[100] flex items-center justify-center bg-black/85 px-4 py-6 backdrop-blur-sm {{ $overlayClass }}"
        role="dialog" aria-modal="true">
        <div @if ($alpineShow) x-transition.scale.duration.300ms @endif
            class="relative w-full max-w-md overflow-hidden rounded-2xl border border-amber-600/50 bg-gradient-to-b from-[#29251b] via-[#1c1b15] to-[#14130f] p-6 shadow-2xl shadow-black/70 {{ $panelClass }}">
            <div
                class="pointer-events-none absolute inset-x-0 top-0 h-32 bg-gradient-to-b from-amber-500/10 to-transparent">
            </div>

            @if (isset($header))
                <div class="relative">
                    {{ $header }}
                </div>
            @else
                <div class="relative">
                    <p class="text-[10px] font-bold uppercase tracking-[0.35em] text-amber-500 {{ $eyebrowClass }}">
                        {{ $eyebrow }}
                    </p>

                    <h2 class="mt-2 font-serif text-3xl font-bold text-amber-100 {{ $titleClass }}">
                        {{ $title }}
                    </h2>
                </div>
            @endif

            <div class="relative mt-5 text-sm leading-7 text-stone-300 {{ $contentClass }}">
                {{ $slot }}
            </div>

            <div class="relative mt-7 flex flex-col gap-3 sm:flex-row">
                @if ($closeAction || $closeAlpineAction)
                    <button type="button"
                        @if ($closeAlpineAction) x-on:click="{{ $closeAlpineAction }}"
                        @else
                            wire:click="{{ $closeAction }}" @endif
                        class="w-full rounded-lg border border-amber-500/60 bg-gradient-to-b from-amber-700/50 to-amber-950/70 px-6 py-3.5 text-sm font-bold uppercase tracking-[0.2em] text-amber-100 shadow-lg shadow-black/30 transition duration-200 hover:border-amber-300 hover:from-amber-600/60 hover:to-amber-900/70 hover:text-white focus:outline-none focus:ring-2 focus:ring-amber-400/60 {{ $closeButtonClass }}">
                        {{ $closeText }}
                    </button>
                @else
                    <button type="button" wire:click="{{ $confirmAction }}" wire:loading.attr="disabled"
                        class="flex-1 rounded-md bg-red-900 px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-white transition hover:bg-red-800 disabled:opacity-50">
                        {{ $confirmText }}
                    </button>

                    <button type="button" wire:click="{{ $cancelAction }}"
                        class="flex-1 rounded-md border border-[#514638] px-4 py-2.5 text-xs font-semibold text-[#c2b8a8] transition hover:bg-[#292119]">
                        {{ $cancelText }}
                    </button>
                @endif
            </div>

            @if (isset($footer))
                <div class="relative">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
@endif
