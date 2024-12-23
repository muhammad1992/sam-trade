<div class="py-8">

    <h1 class="fi-header-heading text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
        Remont
    </h1>

    <div class="container mt-3"
         style="display: flex; gap: 20px; font-family: 'Segoe UI', Arial, sans-serif; color: #333;">

        <!-- Sidebar -->
        <div style="width: 25%;">

            <x-filament::section>
                <x-slot name="heading">
                    № пломбы
                </x-slot>
                <x-filament::input.wrapper>
                    <x-filament::input
                        type="text"
                        wire:model="name"
                        value="{{ $repair->id }}"
                    />
                </x-filament::input.wrapper>
            </x-filament::section>

            <div class="mt-14" style="margin-top: 30px;">

                <x-filament::button color="info">
                    Sertifikat yozish
                </x-filament::button>

            </div>

        </div>

        <div class="flex-1">

            @include('repair::livewire.certificate._table', compact('items', 'used_items', 'gost_selected', 'type'))

        </div>

    </div>

    <x-filament::button wire:click="saveSelectedItems" size="xl">
        Сохранить
    </x-filament::button>

    @if (session()->has('message'))
        <div style="color: green; margin-top: 10px;">
            {{ session('message') }}
        </div>
    @endif
</div>
