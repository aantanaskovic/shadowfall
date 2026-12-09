<?php

use App\Actions\Game\Shop\BuyAndUseHealingPotion;
use App\Actions\Game\Shop\PurchaseShopEquipment;
use App\Catalogs\Game\HealingPotionCatalog;
use App\Models\Game;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    public ?Game $game = null;

    public function mount(): void
    {
        $this->game = Auth::user()->game()->with('hero')->first();

        if (!$this->game) {
            $this->redirectRoute('game.dashboard', navigate: true);

            return;
        }

        if (!$this->game->hero) {
            $this->redirectRoute('game.tavern', navigate: true);
        }
    }

    public function buyPotion(string $potion): void
    {
        try {
            app(BuyAndUseHealingPotion::class)->execute($this->game->hero, $potion);

            $this->game->hero->refresh();

            $this->dispatch('shop-notification', message: 'Healing potion purchased and consumed successfully.', type: 'success');
        } catch (LogicException $exception) {
            $this->dispatch('shop-notification', message: $exception->getMessage(), type: 'error');
        }
    }

    public function potions(): array
    {
        return HealingPotionCatalog::all();
    }

    public function purchaseEquipment(string $equipment): void
    {
        try {
            app(PurchaseShopEquipment::class)->execute($this->game->hero, $equipment);

            $this->game->hero->refresh();

            $this->dispatch('shop-notification', message: 'Equipment purchased and equipped successfully.', type: 'success');
        } catch (LogicException $exception) {
            $this->dispatch('shop-notification', message: $exception->getMessage(), type: 'error');
        }
    }
};
?>

<div class="relative isolate min-h-screen overflow-hidden bg-[#100e0b] text-[#e8dfcc]">
    {{-- Background --}}
    <div class="pointer-events-none absolute inset-0 bg-cover bg-center opacity-70"
        style="background-image: url('{{ asset('images/shop-background.png') }}')"></div>

    <div class="pointer-events-none absolute inset-0 bg-gradient-to-b from-[#100e0b]/70 via-[#100e0b]/85 to-[#100e0b]">
    </div>

    {{-- Purchase Notification --}}
    <div x-data="{
        visible: false,
        message: '',
        type: 'success',
        timeout: null,

        show(message, type) {
            clearTimeout(this.timeout);

            this.message = message;
            this.type = type;
            this.visible = true;

            this.timeout = setTimeout(() => {
                this.visible = false;
            }, 4000);
        },

        close() {
            clearTimeout(this.timeout);
            this.visible = false;
        }
    }" x-on:shop-notification.window="show($event.detail.message, $event.detail.type)">
        <template x-teleport="body">
            <div x-cloak x-show="visible" x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 -translate-y-3" x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-3"
                class="fixed inset-x-4 top-6 z-[9999] mx-auto w-auto max-w-xl"
                :class="type === 'success'
                    ?
                    'border border-green-800 bg-green-950/95 text-green-300' :
                    'border border-red-800 bg-red-950/95 text-red-300'"
                :role="type === 'error' ? 'alert' : 'status'">
                <div
                    class="flex items-center justify-between gap-4 rounded-lg p-4 shadow-2xl shadow-black/50 backdrop-blur-sm">
                    <p class="text-sm font-medium" x-text="message"></p>

                    <button type="button" @click="close()"
                        class="shrink-0 text-current opacity-70 transition hover:opacity-100"
                        aria-label="Close notification">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 6 6 18M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </template>
    </div>

    <div class="relative mx-auto max-w-7xl space-y-10 px-4 py-12 sm:px-6 lg:px-8">
        {{-- Header --}}
        <header class="text-center">
            <p class="mb-3 text-xs font-semibold uppercase tracking-[0.4em] text-amber-500">
                Trade & Provisions
            </p>

            <h1 class="font-serif text-4xl font-bold tracking-wide text-amber-100 sm:text-5xl">
                The Shop
            </h1>

            <p class="mx-auto mt-4 max-w-2xl text-sm leading-7 text-stone-400 sm:text-base">
                Equip yourself for the dangers ahead. Spend your hard-earned gold
                on supplies that may save your life.
            </p>
        </header>

        {{-- Hero Status --}}
        @if ($game?->hero)
            <section
                class="flex flex-col justify-between gap-4 rounded-xl border border-amber-900/50 bg-[#1a1510]/95 p-5 shadow-xl shadow-black/30 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-amber-600">
                        Adventurer
                    </p>

                    <h2 class="mt-1 font-serif text-xl font-bold text-amber-100">
                        {{ $game->hero->name }}
                    </h2>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:min-w-80">
                    <div class="rounded-lg border border-red-950/70 bg-[#100e0b] px-5 py-3 text-center">
                        <p class="text-xs uppercase tracking-wider text-stone-500">Health</p>
                        <p class="mt-1 text-xl font-bold tabular-nums text-red-300">
                            {{ $game->hero->current_health }} / {{ $game->hero->max_health }}
                        </p>
                    </div>

                    <div class="rounded-lg border border-amber-950/70 bg-[#100e0b] px-5 py-3 text-center">
                        <p class="text-xs uppercase tracking-wider text-stone-500">Gold</p>
                        <p class="mt-1 text-xl font-bold tabular-nums text-amber-300">
                            {{ $game->hero->gold }}
                        </p>
                    </div>
                </div>
            </section>
        @endif

        {{-- Shop Categories --}}
        <div class="grid gap-8 md:grid-cols-2">
            {{-- Healing Potions --}}
            <section
                class="relative overflow-hidden rounded-xl border border-amber-800/50 bg-[#1a1510]/95 p-6 shadow-2xl shadow-black/40 sm:p-8">
                <div class="mb-7 border-b border-amber-900/40 pb-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-amber-600">
                        Consumables
                    </p>

                    <h2 class="mt-2 font-serif text-2xl font-bold text-amber-100">
                        Healing Potions
                    </h2>

                    <p class="mt-2 text-sm leading-6 text-stone-400">
                        Restore your health before returning to battle.
                    </p>
                </div>

                <div class="space-y-4">
                    @foreach ($this->potions() as $key => $potion)
                        <div wire:key="potion-{{ $key }}"
                            class="rounded-lg border border-amber-950/70 bg-[#100e0b] p-4">
                            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                                <div>
                                    <h3 class="font-serif font-semibold text-amber-100">
                                        {{ $potion['name'] }}
                                    </h3>

                                    <p class="mt-1 text-sm text-green-400">
                                        Restores {{ $potion['healing'] }} HP
                                    </p>

                                    <p class="mt-1 text-xs text-stone-500">
                                        {{ number_format($potion['price'] / $potion['healing'], 2) }} Gold per HP
                                    </p>
                                </div>

                                <div class="flex items-center justify-between gap-4 sm:flex-col sm:items-end">
                                    <span class="font-semibold text-amber-300">
                                        {{ $potion['price'] }} Gold
                                    </span>

                                    <button wire:click="buyPotion('{{ $key }}')" wire:loading.attr="disabled"
                                        wire:target="buyPotion('{{ $key }}')" @disabled(!$game?->hero || $game->hero->current_health >= $game->hero->max_health || $game->hero->gold < $potion['price'])
                                        class="rounded-md border border-amber-700 bg-amber-800/80 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-amber-100 transition hover:border-amber-500 hover:bg-amber-700 disabled:cursor-not-allowed disabled:border-stone-800 disabled:bg-stone-900 disabled:text-stone-600">
                                        <span wire:loading.remove wire:target="buyPotion('{{ $key }}')">
                                            Buy & Drink
                                        </span>

                                        <span wire:loading wire:target="buyPotion('{{ $key }}')">
                                            Processing...
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Equipment --}}
            <section
                class="relative overflow-hidden rounded-xl border border-amber-800/50 bg-[#1a1510]/95 p-6 shadow-2xl shadow-black/40 sm:p-8">
                <div class="mb-7 border-b border-amber-900/40 pb-5">
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-amber-600">
                        Legendary Gear
                    </p>

                    <h2 class="mt-2 font-serif text-2xl font-bold text-amber-100">
                        Equipment
                    </h2>

                    <p class="mt-2 text-sm leading-6 text-stone-400">
                        Powerful weapons and armor for those who dare to face the darkness.
                    </p>
                </div>

                <div class="space-y-4">
                    {{-- Soulreaper --}}
                    <div class="rounded-lg border border-amber-950/70 bg-[#100e0b] p-4">
                        <div class="flex flex-col items-center gap-4 sm:flex-row">
                            <img src="{{ asset('images/equipment/soulreaper.png') }}" alt="Soulreaper"
                                class="h-32 w-32 shrink-0 rounded-lg border border-amber-800/50 bg-black/40 object-contain">

                            <div class="min-w-0 flex-1 text-center sm:text-left">
                                <h3 class="font-serif text-lg font-bold text-amber-100">
                                    Soulreaper
                                </h3>

                                <p class="mt-2 text-sm text-red-300">
                                    +10 Attack
                                </p>

                                <p class="mt-1 text-sm text-green-400">
                                    +50% Damage
                                </p>

                                <p class="mt-3 font-semibold text-amber-300">
                                    2500 Gold
                                </p>
                            </div>

                            <div class="shrink-0">
                                @if ($game->hero->equipped_weapon === 'soulreaper')
                                    <span
                                        class="inline-flex rounded-md border border-green-800 bg-green-950/40 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-green-300">
                                        Equipped
                                    </span>
                                @else
                                    <button wire:click="purchaseEquipment('soulreaper')" wire:loading.attr="disabled"
                                        wire:target="purchaseEquipment('soulreaper')" @disabled($game->hero->gold < 2500)
                                        class="rounded-md border border-amber-700 bg-amber-800/80 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-amber-100 transition hover:border-amber-500 hover:bg-amber-700 disabled:cursor-not-allowed disabled:border-stone-800 disabled:bg-stone-900 disabled:text-stone-600">
                                        <span wire:loading.remove wire:target="purchaseEquipment('soulreaper')">
                                            Buy & Equip
                                        </span>
                                        <span wire:loading wire:target="purchaseEquipment('soulreaper')">
                                            Processing...
                                        </span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Aegis of Eternity --}}
                    <div class="rounded-lg border border-amber-950/70 bg-[#100e0b] p-4">
                        <div class="flex flex-col items-center gap-4 sm:flex-row">
                            <img src="{{ asset('images/equipment/aegis-of-eternity.png') }}" alt="Aegis of Eternity"
                                class="h-32 w-32 shrink-0 rounded-lg border border-amber-800/50 bg-black/40 object-contain">

                            <div class="min-w-0 flex-1 text-center sm:text-left">
                                <h3 class="font-serif text-lg font-bold text-amber-100">
                                    Aegis of Eternity
                                </h3>

                                <p class="mt-2 text-sm text-blue-300">
                                    +5 Defence
                                </p>

                                <p class="mt-1 text-sm text-green-400">
                                    +50% Maximum Health
                                </p>

                                <p class="mt-3 font-semibold text-amber-300">
                                    2500 Gold
                                </p>
                            </div>

                            <div class="shrink-0">
                                @if ($game->hero->equipped_armor === 'aegis-of-eternity')
                                    <span
                                        class="inline-flex rounded-md border border-green-800 bg-green-950/40 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-green-300">
                                        Equipped
                                    </span>
                                @else
                                    <button wire:click="purchaseEquipment('aegis-of-eternity')"
                                        wire:loading.attr="disabled"
                                        wire:target="purchaseEquipment('aegis-of-eternity')"
                                        @disabled($game->hero->gold < 2500)
                                        class="rounded-md border border-amber-700 bg-amber-800/80 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-amber-100 transition hover:border-amber-500 hover:bg-amber-700 disabled:cursor-not-allowed disabled:border-stone-800 disabled:bg-stone-900 disabled:text-stone-600">
                                        <span wire:loading.remove wire:target="purchaseEquipment('aegis-of-eternity')">
                                            Buy & Equip
                                        </span>
                                        <span wire:loading wire:target="purchaseEquipment('aegis-of-eternity')">
                                            Processing...
                                        </span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
