<div class="py-8">

    <h1 class="fi-header-heading text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
        Remont
    </h1>

    <div class="container mt-3">

        <div
            {{--            style="display: flex; gap: 20px; font-family: 'Segoe UI', Arial, sans-serif; color: #333;"--}}
        >

            <div style="display: flex; gap: 20px">

                <!-- Sidebar -->
                <div
                    {{--                style="width: 25%;"--}}
                >

                    <x-filament::section>
                        <x-slot name="heading">
                            № пломбы
                        </x-slot>
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="text"
                                wire:model="seal_number"
                            />
                        </x-filament::input.wrapper>
                    </x-filament::section>

                </div>

                <div>

                    <x-filament::section>

                        <p style="font-size: 20px; font-weight: bold; margin-bottom: 20px">{{$type->name}}</p>


                        @foreach ($items->filter(fn($item) => $item->type === 'top_service') as $item)
                            <div
                                style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px"
                                wire:key="ts_{{ $item->id }}">
                                <label>
                                    <x-filament::input.checkbox
                                        wire:change="toggleItem('{{ $item->type }}', {{ $item->id }}, $event.target.checked)"
                                        checked="{{$item->amount ? 1 : 0}}"
                                    />

                                    <span>
                                    {{ $item->name }}
                                </span>
                                    <span style="font-weight: bold; margin-left: 10px;">
                                    {{ $item->price }} $
                                </span>
                                </label>
                            </div>
                        @endforeach

                        @if($gost_payment)
                            {{--  Gost Standart  --}}
                            <div
                                style="display: flex; justify-content: space-between; align-items: center; margin-top: 15px">
                                <label>
                                    <x-filament::input.checkbox
                                        wire:change="toggleGostStandart($event.target.checked)"
                                        checked="{{$gost_selected ? 1 : 0}}"
                                    />

                                    <span>
                                GOST Standart
                            </span>
                                    <span style="font-weight: bold; margin-left: 10px;">
                                {{ $gost_payment }}  сўм
                            </span>
                                </label>
                            </div>
                        @endif

                    </x-filament::section>

                </div>

                <div>
                    <x-filament::section>


                        <!-- Summary -->
                        <div style="font-size: 16px; color: #555;">
                            <div>Общий Сумма:
                                <strong style="color: #000;">{{ $repair_total }} сўм</strong>
                            </div>
                            <div>Диагностика:
                                <strong style="color: #000;">{{ $diagnostic_cost }} сўм</strong>
                            </div>
                            <div style="margin-top: 10px; font-size: 18px; font-weight: bold; color: #3744db;">
                                Итого: {{ $final_sum }} сўм
                            </div>
                        </div>

                        <div style="margin-top: 20px; font-style: italic">
                            Kurs: {{$currency_rate}}
                        </div>

                    </x-filament::section>
                </div>

            </div>

            <div
                style="margin-top: 30px"
                {{--                class="flex-1"--}}
            >
                @include('repair::livewire.certificate._table', compact('items', 'used_items', 'gost_selected', 'type'))

            </div>
        </div>

    </div>

    <div style="display: flex; gap: 20px;">
        <x-filament::button color="info">
            Sertifikat yozish
        </x-filament::button>

        <x-filament::button wire:click="save" size="xl">
            Сохранить
        </x-filament::button>
    </div>


    @if (session()->has('message'))
        <div style="color: green; margin-top: 10px;">
            {{ session('message') }}
        </div>
    @endif
</div>
