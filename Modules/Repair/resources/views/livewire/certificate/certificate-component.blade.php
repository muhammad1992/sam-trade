<div class="container" style="display: flex; gap: 20px; font-family: 'Segoe UI', Arial, sans-serif; color: #333; margin-top: 10%">
    <!-- Left Panel -->
    <div style="width: 25%; text-align: center; background-color: #f9fafb; padding: 20px; border-radius: 10px;">
        <input type="text" placeholder="№ muofika"
               style="width: 100%; padding: 10px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 5px; font-size: 16px;" value="123456">

        <button style="background-color: #4a6cf7; color: #fff; padding: 12px; border: none; border-radius: 5px; width: 100%; margin-bottom: 10px; font-size: 16px;">
            Sertifikat yozish
        </button>

        <button style="background-color: #3744db; color: #fff; padding: 12px; border: none; border-radius: 5px; width: 100%; font-size: 16px;">
            Soxranit
        </button>
    </div>

    <!-- Right Panel -->
    <div style="flex: 1; background: #ffffff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">
        <h3 style="font-weight: bold; border-bottom: 2px solid #4a6cf7; padding-bottom: 10px; margin-bottom: 20px;">Rasxodlar</h3>

        <!-- Section: Items -->
        <div style="display: flex; flex-direction: column; gap: 15px;">

            <!-- Failure Analysis -->
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" checked>
                    <div>
                        <strong>Failure Analysis</strong> <br>
                        <small style="color: #777;">(Single Phase Meter, Three Phase Meter, DCU)</small>
                    </div>
                </label>
                <div>
                    <input type="number" value="2" min="0" style="width: 60px; padding: 5px; border-radius: 5px;" disabled>
                    <span style="font-weight: bold; margin-left: 10px;">50 $</span>
                </div>
            </div>

            <!-- Single Phase Meter Items -->
            <h4 style="color: #3744db; margin-bottom: 5px;">Single Phase Meter</h4>

            <div style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" checked> PLC module repairing
                </label>
                <div>
                    <input type="number" value="3" min="0" style="width: 60px; padding: 5px; border-radius: 5px;">
                    <span style="font-weight: bold; margin-left: 10px;">30 $</span>
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" checked> RF module repairing
                </label>
                <div>
                    <input type="number" value="1" min="0" style="width: 60px; padding: 5px; border-radius: 5px;">
                    <span style="font-weight: bold; margin-left: 10px;">20 $</span>
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center;">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox"> GPRS module repairing
                </label>
                <div>
                    <input type="number" value="0" min="0" style="width: 60px; padding: 5px; border-radius: 5px;">
                    <span style="font-weight: bold; margin-left: 10px;">40 $</span>
                </div>
            </div>
        </div>

        <!-- Gost Standart -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0;">
            <label style="display: flex; align-items: center; gap: 10px;">
                <input type="checkbox" checked>
                <strong>Гост Стандарт</strong>
            </label>
            <span style="font-weight: bold; color: #333;">15,000 sum</span>
        </div>

        <hr>

        <!-- Summary -->
        <div style="margin-top: 20px; font-size: 16px; color: #555;">
            <div>Общий Сумма: <strong style="color: #000;">100 $</strong></div>
            <div>Диагностика: <strong style="color: #000;">5,000 sum</strong></div>
            <div style="margin-top: 10px; font-size: 18px; font-weight: bold; color: #3744db;">
                Итого: 20,000 sum
            </div>
        </div>
    </div>
</div>

{{--<div class="container" style="display: flex; gap: 20px; font-family: 'Segoe UI', Arial, sans-serif; color: #333; margin-top: 10%;">--}}
{{--    <!-- Left Panel -->--}}
{{--    <div style="width: 25%; text-align: center; background-color: #f9fafb; padding: 20px; border-radius: 10px;">--}}
{{--        <input type="text" placeholder="№ muofika"--}}
{{--               style="width: 100%; padding: 10px; margin-bottom: 20px; border: 1px solid #ccc; border-radius: 5px; font-size: 16px;"--}}
{{--               value="{{ $contract->id }}">--}}

{{--        <button style="background-color: #4a6cf7; color: #fff; padding: 12px; border: none; border-radius: 5px; width: 100%; margin-bottom: 10px; font-size: 16px;">--}}
{{--            Sertifikat yozish--}}
{{--        </button>--}}

{{--        <button style="background-color: #3744db; color: #fff; padding: 12px; border: none; border-radius: 5px; width: 100%; font-size: 16px;">--}}
{{--            Soxranit--}}
{{--        </button>--}}
{{--    </div>--}}

{{--    <!-- Right Panel -->--}}
{{--    <div style="flex: 1; background: #ffffff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);">--}}
{{--        <h3 style="font-weight: bold; border-bottom: 2px solid #4a6cf7; padding-bottom: 10px; margin-bottom: 20px;">Rasxodlar</h3>--}}

{{--        <!-- Section: Items -->--}}
{{--        <div style="display: flex; flex-direction: column; gap: 15px;">--}}
{{--            @foreach($repairItems as $item)--}}
{{--                <div style="display: flex; justify-content: space-between; align-items: center;">--}}
{{--                    <label style="display: flex; align-items: center; gap: 10px;">--}}
{{--                        <input type="checkbox" {{ $item['selected'] ? 'checked' : '' }}>--}}
{{--                        <strong>{{ $item['name'] }}</strong>--}}
{{--                    </label>--}}
{{--                    <div>--}}
{{--                        <input type="number" value="{{ $item['quantity'] }}" min="0" style="width: 60px; padding: 5px; border-radius: 5px;">--}}
{{--                        <span style="font-weight: bold; margin-left: 10px;">{{ $item['price'] }} $</span>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--            @endforeach--}}
{{--        </div>--}}

{{--        <!-- Summary -->--}}
{{--        <div style="margin-top: 20px; font-size: 16px; color: #555;">--}}
{{--            <div>Общий Сумма: <strong style="color: #000;">{{ $summary['total_dollars'] }} $</strong></div>--}}
{{--            <div>Диагностика: <strong style="color: #000;">{{ $summary['diagnostic_fee'] }} sum</strong></div>--}}
{{--            <div style="margin-top: 10px; font-size: 18px; font-weight: bold; color: #3744db;">--}}
{{--                Итого: {{ $summary['total_sum'] }} sum--}}
{{--            </div>--}}
{{--        </div>--}}
{{--    </div>--}}
{{--</div>--}}

