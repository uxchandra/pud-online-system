<x-app-layout>
    <div class="py-4">
        <div class="mx-auto px-4 max-w-3xl space-y-4">
            <a href="{{ route('invoices.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>

            @if($errors->any())
                <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-red-50 border border-red-200 rounded-lg px-4 py-3 text-sm text-red-800">
                <span class="font-semibold">Alasan ditolak finance:</span> {{ $invoice->rejection_reason }}
            </div>

            <form method="POST" action="{{ route('invoices.update', $invoice) }}" enctype="multipart/form-data" class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 space-y-4">
                @csrf
                @method('PUT')
                <h3 class="text-base font-bold text-gray-900">Perbaiki Invoice</h3>

                @php $kelasInput = 'w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20'; @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Nomor Invoice</label>
                        <input type="text" name="invoice_number" required value="{{ old('invoice_number', $invoice->invoice_number) }}" class="{{ $kelasInput }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Tanggal Invoice</label>
                        <input type="text" name="invoice_date" required value="{{ old('invoice_date', $invoice->invoice_date?->format('Y-m-d')) }}" class="tanggal {{ $kelasInput }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">No. Faktur Pajak</label>
                        <input type="text" name="tax_invoice_number" required value="{{ old('tax_invoice_number', $invoice->tax_invoice_number) }}" class="{{ $kelasInput }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Tanggal Faktur Pajak</label>
                        <input type="text" name="faktur_pajak_date" required value="{{ old('faktur_pajak_date', $invoice->faktur_pajak_date?->format('Y-m-d')) }}" class="tanggal {{ $kelasInput }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Amount (Sebelum Pajak)</label>
                        <input type="number" step="0.01" min="0" name="amount" required value="{{ old('amount', (float) $invoice->base_amount) }}" class="{{ $kelasInput }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">PPn</label>
                        <input type="number" step="0.01" min="0" name="dpp" required value="{{ old('dpp', (float) $invoice->dpp) }}" class="{{ $kelasInput }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">PPh</label>
                        <input type="number" step="0.01" min="0" name="pph" required value="{{ old('pph', (float) $invoice->pph) }}" class="{{ $kelasInput }}">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Ganti File Invoice (opsional)</label>
                        <input type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm text-gray-600">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1.5">Ganti File Faktur Pajak (opsional)</label>
                        <input type="file" name="faktur_pajak_file" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm text-gray-600">
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('invoices.index') }}" class="px-4 py-2 rounded-md text-sm font-medium border border-gray-300 text-gray-700 hover:bg-gray-50">Batal</a>
                    <button type="submit" class="px-4 py-2 rounded-md text-sm font-medium bg-[#364e4c] text-white hover:bg-[#2f4240]">Kirim Ulang ke Finance</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            flatpickr('.tanggal', { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd/m/Y' });
        });
    </script>
    @endpush
</x-app-layout>
