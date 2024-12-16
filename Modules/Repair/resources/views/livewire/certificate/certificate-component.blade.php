<div class="container"
     style="display: flex; gap: 20px; font-family: 'Segoe UI', Arial, sans-serif; color: #333; margin-top: 10%">
    <!-- Sidebar -->
    <div style="width: 25%; text-align: center; background-color: #f9fafb; padding: 20px; border-radius: 10px;">
        <input type="text" placeholder="№ muofika"
               style="width: 100%; padding: 10px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 5px; font-size: 16px;"
               value="{{ $repair->id }}">

        <button style="background-color: #4a6cf7; color: #fff; padding: 12px; border: none; border-radius: 5px; width: 100%; margin-bottom: 10px; font-size: 16px;">
            Sertifikat yozish
        </button>

        <button style="background-color: #3744db; color: #fff; padding: 12px; border: none; border-radius: 5px; width: 100%; font-size: 16px;">
            Soxranit
        </button>
    </div>

    <!-- Main Content -->
    <div style="flex: 1; background: #ffffff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
        <h3 style="font-weight: bold; border-bottom: 2px solid #4a6cf7; padding-bottom: 10px; margin-bottom: 20px;">
            Расходы</h3>

        <!-- Device Models -->
        <h4 style="color: #3744db; margin-bottom: 10px;">Failure Analysis</h4>
        @foreach ($device_models as $model)
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" wire:change="toggleItem({{ $model->id }}, 'model', $event.target.value)">
                    {{ $model->name }}
                </label>
                <div>
                    <input type="number" value="0" min="0" style="width: 60px; padding: 5px; border-radius: 5px;"
                           wire:input="toggleItem({{ $model->id }}, 'model', $event.target.value)">
                    <span style="font-weight: bold; margin-left: 10px;">{{ $model->price ?? '4567' }} sum</span>
                </div>
            </div>
        @endforeach

        <hr>

        <!-- Services -->
        <h4 style="color: #3744db; margin-bottom: 10px;">Услуги</h4>
        @foreach ($services as $service)
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" wire:change="toggleItem({{ $service->id }}, 'service', $event.target.value)">
                    {{ $service->name }}
                </label>
                <div>
                    <input type="number" value="0" min="0" style="width: 60px; padding: 5px; border-radius: 5px;"
                           wire:input="toggleItem({{ $service->id }}, 'service', $event.target.value)">
                    <span style="font-weight: bold; margin-left: 10px;">{{ $service->price }} sum</span>
                </div>
            </div>
        @endforeach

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
