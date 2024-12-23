<div>
    <x-filament::section>
        <h2 class="text-xl font-bold mb-4">Приход</h2>

        <div class="grid grid-cols-2 gap-4 row">
            <!-- Summa -->
            <div class="col-md-2">
                <input
                    type="number"
                    id="summa"
                    class="mt-1 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                    wire:model="summa"
                    autocomplete="off"
                >
            </div>


            <!-- Valyuta -->
            <div class="col-md-2">
                <select
                    wire:model="valyuta"
                    class="mt-1 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                >
                    <option>Valyutani tanlang</option>
                    <option value="$">$</option>
                    <option value="€">€</option>
                    <option value="₽">₽</option>
                </select>
            </div>

            <!-- Data -->
            <div class="col-md-2">
                <input
                    type="text"
                    id="dateInput"
                    class="mt-1  py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                    wire:model="date"
                    autocomplete="off"
                    data-picker
                >
            </div>


            <textarea
                type="text"
                id="dateInput"
                class="mt-1 block w-25 px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                wire:model="eventDate"
                autocomplete="off"
            ></textarea>

        </div>

        <!-- Submit button -->
        <x-filament::button
            wire:click="submit"
            class="mt-6">
            Добавить
        </x-filament::button>

        @if (session()->has('message'))
            <div class="text-green-600 mt-4">
                {{ session('message') }}
            </div>
        @endif
    </x-filament::section>
</div>
<script>
    new Pikaday({
        field: $wire.$el.querySelector('[data-picker]'),
        format: 'YYYY-MM-DD',
        onSelect: function (date) {
            console.log(date.toString(), moment(date).format('YYYY-MM-DD'));
            $wire.$set('eventDate', moment(date).format('YYYY-MM-DD'))
        },
    });
</script>
