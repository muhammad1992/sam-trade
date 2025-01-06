<div class="grid grid-cols-2 gap-4">
    <div>
        <h3 class="text-lg font-bold">Kassa</h3>
        <p>Kirim: {{ number_format($this->getData()['total_income']) }} so'm</p>
        <p>Chiqim: {{ number_format($this->getData()['total_expense']) }} so'm</p>
        <p>Qoldiq: {{ number_format($this->getData()['remaining_balance']) }} so'm</p>
    </div>

    <div>
        <h3 class="text-lg font-bold">Hisoblagichlar</h3>
        <p>Qilinishi kerak: {{ $this->getData()['orders_to_process'] }} ta</p>
        <p>Topshirilishi kerak: {{ $this->getData()['orders_processed'] }} ta</p>
        <p>Topshirilgan: {{ $this->getData()['orders_processed'] }} ta</p>
    </div>

    <div>
        <h3 class="text-lg font-bold">Statistika</h3>
        <p>Tushumlar: oy davomida</p>
        <p>Xarajatlar: oy davomida</p>
        <p>Oxirgi qoldiq: oy davomida</p>
    </div>
</div>
