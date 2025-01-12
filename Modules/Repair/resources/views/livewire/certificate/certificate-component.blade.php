<div class="py-8">

    <h1 class="fi-header-heading text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
        Ремонт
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
                                wire:model.blur="seal_number"
                            />
                        </x-filament::input.wrapper>
                    </x-filament::section>

{{--                    <div style="margin-top: 10px"></div>--}}
{{--                    @if($repair_id)--}}
{{--                        <x-filament::button type="button" tag="a" href="http://uzsert.uz/comparator/devices" target="_blank" size="xl" icon="tni-certificate-o" color="success">--}}
{{--                            Приступить к написанию сертификата--}}
{{--                        </x-filament::button>--}}
{{--                    @endif--}}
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
                                    @if($gost_selected)
                                        <x-filament::input.checkbox
                                            wire:change="toggleGostStandart($event.target.checked)"
                                            checked
                                        />
                                    @else
                                        <x-filament::input.checkbox
                                            wire:change="toggleGostStandart($event.target.checked)"
                                        />
                                    @endif
                                    <span>
                                        GOST Standart
                                    </span>
                                    <span style="font-weight: bold; margin-left: 10px;">
                                        {{ number_format($gost_payment, decimals: 0, thousands_separator: ' ') }}  сўм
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
                            <table>
                                <tr>
                                    <td style="padding-right: 40px;">Общий Сумма:</td>
                                    <td style="text-align: right;"><strong style="color: #000;">
                                            {{ number_format($repair_total, decimals: 0, thousands_separator: ' ') }} сўм
                                        </strong></td>
                                </tr>
                                <tr>
                                    <td>Диагностика:
                                        <div>(аванс)</div>
                                    </td>
                                    <td style="text-align: right;"><strong
                                            style="color: #000;">{{ number_format($diagnostic_payment, decimals: 0, thousands_separator: ' ') }} сўм</strong></td>
                                </tr>
                                <tr style="color: #3744db;">
                                    <td style="margin-top: 10px; font-size: 18px; font-weight: bold;">Итого:</td>
                                    <td style="text-align: right; font-weight: bold;">{{ number_format($final_sum, decimals: 0, thousands_separator: ' ') }} сўм</td>
                                </tr>
                            </table>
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

    <div style="margin-top: 20px"></div>
    @if($seal_number)
    <x-filament::button wire:click="save" size="xl" icon="gmdi-save-o">
        Сохранить
    </x-filament::button>
    @else
        <x-filament::button wire:click="save" size="xl" icon="gmdi-save-o" disabled>
            Сохранить
        </x-filament::button>
    @endif

    @if (session()->has('message'))
        <div style="color: green; margin-top: 10px;">
            {{ session('message') }}
        </div>
    @endif
</div>
