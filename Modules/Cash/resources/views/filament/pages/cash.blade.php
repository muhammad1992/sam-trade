<x-filament-panels::page heading="">

    <livewire:cash::cash-app
        :$cashbox_id
        :$cashbox_category_id
        :key="'cashbox_'.$cashbox_category_id.'_'.$cashbox_id"
    />

</x-filament-panels::page>
