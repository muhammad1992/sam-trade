<div class="py-8">
    <h1 class="fi-header-heading text-2xl font-bold tracking-tight text-gray-950 dark:text-white sm:text-3xl">
        Remont
    </h1>

    <div class="container" style="display: flex; gap: 20px; font-family: 'Segoe UI', Arial, sans-serif; color: #333;">

        <!-- Sidebar -->
        <div style="width: 25%; background-color: #f9fafb; padding: 20px; border-radius: 10px;">

            <label>№ пломбы</label>
            <x-filament::input.wrapper>
                <x-filament::input
                    type="text"
                    wire:model="name"
                    value="{{ $repair->id }}"
                />
            </x-filament::input.wrapper>

            <button
                style="background-color: #4a6cf7; color: #fff; padding: 12px; border: none; border-radius: 5px; width: 100%; margin-bottom: 10px; font-size: 16px;">
                Sertifikat yozish
            </button>

        </div>

        <!-- Main Content -->
        <div
            style="flex: 1; background: #ffffff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
            <h3 style="font-weight: bold; border-bottom: 2px solid #4a6cf7; padding-bottom: 10px; margin-bottom: 20px;">
                Расходы
            </h3>

            <!-- Main Services -->
            <h4 style="color: #3744db; margin-bottom: 10px;">Failure Analysis</h4>
            @foreach ($main_services as $service)
                @php
                    $itemKey = "main-{$service->id}";
                    $quantity = $selected_items[$itemKey]['quantity'] ?? 1;
                    $checked = isset($selected_items[$itemKey]);
                @endphp
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <label style="display: flex; align-items: center; gap: 10px;">
                        <input type="checkbox"
                               wire:change="toggleMainServiceSelection({{ $service->id }}, $event.target.checked)"
                               @if($checked) checked @endif>
                        {{ $service->name }}
                    </label>
                    <div>
                        <input type="number" min="1" style="width: 60px; padding: 5px; border-radius: 5px;"
                               value="{{ $quantity }}"
                               @if(!$checked) disabled @endif
                               wire:input="updateMainServiceQuantity({{ $service->id }}, $event.target.value)">
                        <span style="font-weight: bold; margin-left: 10px;">
                            {{ $service->price }} sum
                        </span>
                    </div>
                </div>
            @endforeach

            <hr>

            <!-- Services -->
            <h4 style="color: #3744db; margin-bottom: 10px;">Услуги</h4>
            @foreach ($services as $service)
                @php
                    $itemKey = "service-{$service->id}";
                    $quantity = $selected_items[$itemKey]['quantity'] ?? 1;
                    $checked = isset($selected_items[$itemKey]);
                @endphp
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <label style="display: flex; align-items: center; gap: 10px;">
                        <input type="checkbox"
                               wire:change="toggleServiceSelection({{ $service->id }}, $event.target.checked)"
                               @if($checked) checked @endif>
                        {{ $service->name }}
                    </label>
                    <div>
                        <input type="number" min="1" style="width: 60px; padding: 5px; border-radius: 5px;"
                               value="{{ $quantity }}"
                               @if(!$checked) disabled @endif
                               wire:input="updateServiceQuantity({{ $service->id }}, $event.target.value)">
                        <span style="font-weight: bold; margin-left: 10px;">
                            {{ $service->price }} sum
                        </span>
                    </div>
                </div>
            @endforeach

            @foreach ($device_parts as $part)
                @php
                    $itemKey = "part-{$part->id}";
                    $quantity = $selected_items[$itemKey]['quantity'] ?? 1;
                    $checked = isset($selected_items[$itemKey]);
                @endphp
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <label style="display: flex; align-items: center; gap: 10px;">
                        <input type="checkbox"
                               wire:change="toggleDevicePartSelection({{ $part->id }}, $event.target.checked)"
                               @if($checked) checked @endif>
                        {{ $part->name }}
                    </label>
                    <div>
                        <input type="number" min="1" style="width: 60px; padding: 5px; border-radius: 5px;"
                               value="{{ $quantity }}"
                               @if(!$checked) disabled @endif
                               wire:input="updateDevicePartQuantity({{ $part->id }}, $event.target.value)">
                        <span style="font-weight: bold; margin-left: 10px;">
                            {{ $part->price }} sum
                        </span>
                    </div>
                </div>
            @endforeach

            <hr>

            {{--  Gost Standart  --}}
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox"
                           wire:change="ToggleGostStandart($event.target.checked)">
                    GOST Standart
                </label>
                <div>
                    <span style="font-weight: bold; margin-left: 10px;">{{ $gost_standart }} sum</span>
                </div>
            </div>

            <!-- Summary -->
            <div style="margin-top: 20px; font-size: 16px; color: #555;">
                <div>Общий Сумма:
                    <strong style="color: #000;">{{ $total_cost }} sum</strong>
                </div>
                <div>Диагностика:
                    <strong style="color: #000;">{{ $diagnostic_cost }} sum</strong>
                </div>
                <div style="margin-top: 10px; font-size: 18px; font-weight: bold; color: #3744db;">
                    Итого: {{ $final_sum }} sum
                </div>
            </div>
        </div>
    </div>

    <x-filament::button wire:click="saveSelectedItems">
        Сохранить
    </x-filament::button>

    @if (session()->has('message'))
        <div style="color: green; margin-top: 10px;">
            {{ session('message') }}
        </div>
    @endif
</div>
