<x-filament-panels::page heading="">

    {{$cashbox_id}}

    <livewire:cash::cash-app :$cashbox_id :key="'cashbox_'.$cashbox_id"/>

</x-filament-panels::page>
