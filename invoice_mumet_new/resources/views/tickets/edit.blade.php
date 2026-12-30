<x-app-layout>

    <div class="py-4 sm:py-6">
        <div class="mx-auto px-3 sm:px-4 max-w-4xl">

            @if(session('error'))
                <div class="mb-4 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if(isset($errors) && $errors->any())
                <div class="mb-4 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg">
                    <p class="font-semibold text-sm mb-1">Data belum bisa disimpan, periksa kembali:</p>
                    <ul class="list-disc list-inside text-sm space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $selectedTime = $ticket->planned_arrival_time
                    ? \Carbon\Carbon::parse($ticket->planned_arrival_time)->format('H:i')
                    : null;

                $urlFile = fn (?string $path) => $path ? \Illuminate\Support\Facades\Storage::disk('public')->url($path) : null;

                // Draft belum punya baris invoice, isinya dari draft_invoices
                $existingInvoices = $ticket->isDraft()
                    ? collect($ticket->draft_invoices)->map(fn ($row) => array_merge($row, [
                        'invoice_file_path' => $row['existing_invoice_file'] ?? null,
                        'invoice_file_url'  => $urlFile($row['existing_invoice_file'] ?? null),
                        'faktur_file_path'  => $row['existing_faktur_file'] ?? null,
                        'faktur_file_url'   => $urlFile($row['existing_faktur_file'] ?? null),
                    ]))->values()
                    : $ticket->invoices->map(function ($invoice) use ($urlFile) {
                    return [
                        'purchase_order_ids' => $invoice->purchaseOrders->pluck('id')->values(),
                        'delivery_ids'       => $invoice->deliveries->pluck('id')->values(),
                        'invoice_number'     => $invoice->invoice_number,
                        'invoice_date'       => optional($invoice->invoice_date)->format('Y-m-d'),
                        'tax_invoice_number' => $invoice->tax_invoice_number,
                        'faktur_pajak_date'  => optional($invoice->faktur_pajak_date)->format('Y-m-d'),
                        'amount'             => (int) round($invoice->grand_total - $invoice->dpp + $invoice->pph),
                        'dpp'                => (int) round($invoice->dpp),
                        'pph'                => (int) round($invoice->pph),
                        'invoice_file_path'  => $invoice->invoice_file_path,
                        'invoice_file_url'   => $urlFile($invoice->invoice_file_path),
                        'faktur_file_path'   => $invoice->faktur_pajak_file_path,
                        'faktur_file_url'    => $urlFile($invoice->faktur_pajak_file_path),
                    ];
                })->values();
            @endphp

            <form action="{{ route('tickets.update', $ticket) }}" method="POST" id="invoiceForm" enctype="multipart/form-data" class="pb-24 sm:pb-0">
                @csrf
                @method('PUT')

                <!-- Header Card -->
                <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] rounded-t-xl sm:rounded-xl sm:mb-5 px-5 sm:px-6 py-5 shadow-lg">
                    <div class="flex items-center gap-3">
                        <div class="bg-white/15 p-2.5 rounded-xl shrink-0">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-white text-lg leading-tight">{{ $ticket->isDraft() ? 'Lanjutkan Draft Tiket' : 'Edit Tiket Invoice' }}</h3>
                            <p class="text-white/70 text-xs sm:text-sm mt-0.5">Tiket <span class="font-semibold">{{ $ticket->ticket_number }}</span> &middot; {{ $ticket->isDraft() ? 'lengkapi data lalu submit' : 'perbarui data di bawah ini' }}</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white sm:rounded-b-none rounded-b-xl shadow-sm border-x border-b border-gray-200 sm:border sm:rounded-xl sm:mt-0 mb-5 overflow-hidden">
                    <div class="p-4 sm:p-6 space-y-5">

                        <!-- Section: Delivery -->
                        <div>
                            <div class="flex items-center gap-2 mb-3">
                                <svg class="w-4 h-4 text-[#364e4c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <p class="text-sm font-bold text-gray-800">Informasi Pengiriman</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">Tanggal Kirim <span class="text-red-500">*</span></label>
                                    <input type="text" id="delivery_date" name="delivery_date" required
                                        class="w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20"
                                        value="{{ old('delivery_date', optional($ticket->planned_delivery_date)->format('Y-m-d')) }}"
                                        placeholder="Pilih tanggal kirim">
                                    <p class="text-[11px] text-gray-400 mt-1">Hanya hari Selasa &amp; Kamis</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">Waktu Kirim <span class="text-red-500">*</span></label>
                                    <select name="delivery_time" required
                                           class="w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                        <option value="" disabled {{ old('delivery_time', $selectedTime) ? '' : 'selected' }}>Pilih waktu</option>
                                        @php
                                            $timeOptions = [];
                                            for ($m = 9 * 60; $m <= 15 * 60; $m += 30) {
                                                $timeOptions[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
                                            }
                                        @endphp
                                        @foreach($timeOptions as $timeOption)
                                        <option value="{{ $timeOption }}" {{ old('delivery_time', $selectedTime) == $timeOption ? 'selected' : '' }}>{{ $timeOption }}</option>
                                        @endforeach
                                    </select>
                                    <p class="text-[11px] text-gray-400 mt-1">Jam 08:00 - 15:00</p>
                                </div>
                            </div>
                        </div>

                        <!-- Section: Document toggles -->
                        <div class="pt-5 border-t border-gray-100">
                            <div class="flex items-center gap-2 mb-3">
                                <svg class="w-4 h-4 text-[#364e4c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <p class="text-sm font-bold text-gray-800">Kelengkapan Dokumen</p>
                            </div>
                            <div class="flex flex-wrap gap-6">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="has_po" value="1" @checked(old('has_po', $ticket->has_po)) class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                    <span class="text-sm text-gray-700">Purchase Order</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="has_invoice" value="1" @checked(old('has_invoice', $ticket->has_invoice)) class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                    <span class="text-sm text-gray-700">Invoice</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="has_faktur_pajak" value="1" @checked(old('has_faktur_pajak', $ticket->has_faktur_pajak)) class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                    <span class="text-sm text-gray-700">Faktur Pajak</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="has_surat_jalan" value="1" @checked(old('has_surat_jalan', $ticket->has_surat_jalan)) class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                    <span class="text-sm text-gray-700">Surat Jalan</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: PO Invoices -->
                <div class="flex items-center justify-between mb-3 px-1">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#364e4c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        <p class="text-sm font-bold text-gray-800">Invoice Purchase Order</p>
                    </div>
                    <span id="poInvoiceCount" class="text-xs font-semibold text-white bg-[#364e4c] px-2.5 py-1 rounded-full">1</span>
                </div>

                <div id="poInvoicesContainer" class="space-y-4 mb-4">
                    <!-- PO Invoice cards will be added here dynamically -->
                </div>

                <!-- Add PO Button -->
                <div class="mb-6">
                    <button type="button" onclick="addPOInvoice()" class="inline-flex items-center justify-center gap-2 bg-[#364e4c] hover:bg-[#2f4240] text-white px-4 py-3 sm:py-2.5 rounded-lg font-semibold text-sm transition-colors shadow-sm">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                        </svg>
                        Tambah Invoice PO
                    </button>
                </div>

                <!-- Desktop submit bar -->
                <div class="hidden sm:flex gap-3 justify-end">
                    <a href="{{ route('tickets.index') }}" class="inline-flex items-center gap-2 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2.5 rounded-lg font-semibold text-sm transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        Batal
                    </a>
                    {{-- Submit ditulis lebih dulu supaya tombol Enter tetap berarti submit; posisinya diatur lewat order --}}
                    <button type="submit" id="submitBtn" style="order: 1" class="inline-flex items-center gap-2 bg-amber-600 hover:bg-amber-700 text-white px-4 py-2.5 rounded-lg font-semibold text-sm shadow-md hover:shadow-lg transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        {{ $ticket->isDraft() ? 'Submit Tiket' : 'Simpan Perubahan' }}
                    </button>
                    @if($ticket->isDraft())
                    <button type="submit" name="save_draft" value="1" formnovalidate class="inline-flex items-center gap-2 border border-[#364e4c] text-[#364e4c] bg-white px-4 py-2.5 rounded-lg font-semibold text-sm transition-colors">
                        Simpan Draft
                    </button>
                    @endif
                </div>

                <!-- Mobile sticky submit bar -->
                <div class="sm:hidden fixed bottom-16 inset-x-0 z-30 bg-white border-t border-gray-200 px-4 py-3 flex gap-3 shadow-[0_-4px_16px_rgba(0,0,0,0.08)]">
                    <a href="{{ route('tickets.index') }}" class="flex-1 inline-flex items-center justify-center gap-2 bg-gray-200 text-gray-700 px-3 py-2.5 rounded-lg font-semibold text-sm whitespace-nowrap">
                        Batal
                    </a>
                    @if($ticket->isDraft())
                    <button type="submit" name="save_draft" value="1" formnovalidate class="flex-1 inline-flex items-center justify-center gap-2 border border-[#364e4c] text-[#364e4c] bg-white px-3 py-2.5 rounded-lg font-semibold text-sm whitespace-nowrap">
                        Simpan Draft
                    </button>
                    @endif
                    <button type="submit" class="flex-[2] inline-flex items-center justify-center gap-2 bg-amber-600 text-white px-3 py-2.5 rounded-lg font-semibold text-sm whitespace-nowrap shadow-md">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        {{ $ticket->isDraft() ? 'Submit Tiket' : 'Simpan Perubahan' }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <style>
        .po-select-option { display: flex; align-items: center; gap: 0.5rem; }
        .po-select-option input[type="checkbox"] { pointer-events: none; }
    </style>
    @include('tickets.partials.surat-jalan-script')
    <script>
        let poInvoiceCounter = 0;
        const purchaseOrders = @json($purchaseOrders);
        const existingInvoices = @json($existingInvoices);

        const allowedDeliveryDays = [2, 4];

        function isAllowedDeliveryDay(date) {
            const day = date.getDay();
            return allowedDeliveryDays.includes(day);
        }

        document.addEventListener('DOMContentLoaded', function() {
            flatpickr('#delivery_date', {
                dateFormat: 'Y-m-d',
                disable: [function(date) {
                    return !isAllowedDeliveryDay(date);
                }],
                defaultDate: document.getElementById('delivery_date')?.value || null,
                minDate: 'today'
            });

            if (existingInvoices.length) {
                existingInvoices.forEach(inv => addPOInvoice(inv));
            } else {
                addPOInvoice();
            }
            setupSubmitCleanup();
        });

        function fileInputHtml(poIndex, field, optional) {
            return `
                <input type="file" id="file_${field}_${poIndex}" name="po_invoices[${poIndex}][${field}]" ${optional ? '' : 'required'}
                       accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full text-sm text-gray-600 border-gray-300 rounded-lg shadow-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 file:mr-3 file:py-2 file:px-3 file:rounded-l-lg file:border-0 file:text-xs file:font-semibold file:bg-[#364e4c] file:text-white hover:file:bg-[#2f4240] cursor-pointer">
            `;
        }

        function existingFileHtml(poIndex, field, path, url) {
            if (!path) return '';
            return `
                <input type="hidden" name="po_invoices[${poIndex}][${field}]" value="${path}">
                <p class="text-[11px] text-gray-500 mt-1.5">
                    File saat ini:
                    <a href="${url}" target="_blank" class="text-blue-600 hover:text-blue-800 font-medium underline">Lihat file</a>
                    &middot; unggah baru hanya jika ingin mengganti
                </p>
            `;
        }

        function addPOInvoice(data) {
            const container = document.getElementById('poInvoicesContainer');
            const poIndex = poInvoiceCounter++;
            const isPrefill = !!data;

            const poInvoiceHtml = `
                <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden po-invoice-card" id="poInvoice_${poIndex}">
                    <div class="flex justify-between items-center gap-2 px-4 sm:px-5 py-3 bg-gray-50 border-b border-gray-200">
                        <div class="flex items-center gap-2 min-w-0">
                            <div class="w-7 h-7 rounded-lg bg-[#364e4c]/10 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 text-[#364e4c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <h4 class="font-bold text-gray-800 text-sm sm:text-base truncate">Invoice PO #${poIndex + 1}</h4>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span id="cardStatus_${poIndex}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-gray-100 text-gray-500 border border-gray-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Belum lengkap
                            </span>
                            ${poIndex > 0 ? `
                                <button type="button" onclick="removePOInvoice(${poIndex})" class="text-red-500 hover:text-red-700 p-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                    </svg>
                                </button>
                            ` : ''}
                        </div>
                    </div>

                    <div class="p-4 sm:p-5 space-y-4">
                        <!-- PO Selection -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">
                                Pilih Purchase Order (bisa lebih dari satu) <span class="text-red-500">*</span>
                            </label>
                            <select name="po_invoices[${poIndex}][purchase_order_ids][]"
                                    id="poSelect_${poIndex}"
                                    multiple
                                    required
                                    class="po-multiselect w-full">
                                ${purchaseOrders.map(po => `
                                    <option value="${po.id}">
                                        ${po.po_number}
                                    </option>
                                `).join('')}
                            </select>
                        </div>

                        <!-- Panel: Surat Jalan (PO warehouse) -->
                        <div id="sjPanel_${poIndex}" class="hidden rounded-lg border border-amber-100 bg-amber-50 p-3 sm:p-4"></div>

                        <!-- Panel: Invoice -->
                        <div class="rounded-lg border border-blue-50 bg-blue-50 p-3 sm:p-4">
                            <div class="flex items-center gap-1.5 mb-3">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2a4 4 0 014-4h3m0 0l-3-3m3 3l-3 3M3 12a9 9 0 1018 0 9 9 0 00-18 0z"></path>
                                </svg>
                                <p class="text-xs font-bold text-blue-800 uppercase">Invoice</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Nomor Invoice <span class="text-red-500">*</span></label>
                                    <input type="text" name="po_invoices[${poIndex}][invoice_number]" required placeholder="INV-001"
                                           class="w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Tanggal Invoice <span class="text-red-500">*</span></label>
                                    <input type="text" id="invoiceDate_${poIndex}" name="po_invoices[${poIndex}][invoice_date]" required value="" placeholder="dd/mm/yyyy" autocomplete="off"
                                           class="w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Upload Invoice ${data?.invoice_file_path ? '' : '<span class="text-red-500">*</span>'}</label>
                                    ${fileInputHtml(poIndex, 'invoice_file', !!data?.invoice_file_path)}
                                    <span id="existingInvoiceFile_${poIndex}"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Panel: Faktur Pajak -->
                        <div class="rounded-lg border border-purple-50 bg-purple-50 p-3 sm:p-4">
                            <div class="flex items-center gap-1.5 mb-3">
                                <svg class="w-4 h-4 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                </svg>
                                <p class="text-xs font-bold text-purple-800 uppercase">Faktur Pajak</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">No. Faktur Pajak <span class="text-red-500">*</span></label>
                                    <input type="text" name="po_invoices[${poIndex}][tax_invoice_number]" required placeholder="010.000-00.00000000"
                                           class="w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Tanggal Faktur Pajak <span class="text-red-500">*</span></label>
                                    <input type="text" id="fakturDate_${poIndex}" name="po_invoices[${poIndex}][faktur_pajak_date]" required value="" placeholder="dd/mm/yyyy" autocomplete="off"
                                           class="w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Upload Faktur Pajak ${data?.faktur_file_path ? '' : '<span class="text-red-500">*</span>'}</label>
                                    ${fileInputHtml(poIndex, 'faktur_pajak_file', !!data?.faktur_file_path)}
                                    <span id="existingFakturFile_${poIndex}"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Panel: Nominal -->
                        <div class="rounded-lg border border-emerald-50 bg-emerald-50 p-3 sm:p-4">
                            <div class="flex items-center gap-1.5 mb-3">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <p class="text-xs font-bold text-emerald-800 uppercase">Nominal</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Amount (Sebelum Pajak) <span class="text-red-500">*</span></label>
                                    <input type="text" inputmode="numeric" name="po_invoices[${poIndex}][amount]" required placeholder="0"
                                           class="rupiah-input w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">PPn <span class="text-red-500">*</span></label>
                                    <input type="text" inputmode="numeric" name="po_invoices[${poIndex}][dpp]" required placeholder="0"
                                           class="rupiah-input w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">PPh <span class="text-red-500">*</span></label>
                                    <input type="text" inputmode="numeric" name="po_invoices[${poIndex}][pph]" required placeholder="0"
                                           class="rupiah-input w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Total</label>
                                    <input type="text" id="poTotal_${poIndex}" readonly tabindex="-1" placeholder="0"
                                           class="w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 bg-gray-100 text-gray-700 font-semibold cursor-not-allowed">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            container.insertAdjacentHTML('beforeend', poInvoiceHtml);

            initPOSelect(poIndex);

            const card = document.getElementById(`poInvoice_${poIndex}`);
            card.addEventListener('input', () => { updateCardStatus(poIndex); updatePOTotal(poIndex); });
            card.addEventListener('change', () => { updateCardStatus(poIndex); updatePOTotal(poIndex); });

            const dateFlatpickrOptions = {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                onChange: () => updateCardStatus(poIndex),
            };
            const invoiceDatePicker = flatpickr(`#invoiceDate_${poIndex}`, dateFlatpickrOptions);
            const fakturDatePicker = flatpickr(`#fakturDate_${poIndex}`, dateFlatpickrOptions);

            if (isPrefill) {
                prefillPOInvoice(poIndex, data, invoiceDatePicker, fakturDatePicker);
            }

            updateCardStatus(poIndex);
            updatePOTotal(poIndex);
            updatePOInvoiceCount();
        }

        function prefillPOInvoice(poIndex, data, invoiceDatePicker, fakturDatePicker) {
            const setVal = (field, value) => {
                const el = document.querySelector(`[name="po_invoices[${poIndex}][${field}]"]`);
                if (el && value !== null && value !== undefined) el.value = value;
            };

            setVal('invoice_number', data.invoice_number);
            setVal('tax_invoice_number', data.tax_invoice_number);

            ['amount', 'dpp', 'pph'].forEach(field => {
                const el = document.querySelector(`[name="po_invoices[${poIndex}][${field}]"]`);
                if (el) {
                    el.value = String(data[field] ?? '');
                    formatRupiahInput(el);
                }
            });

            if (data.invoice_date) invoiceDatePicker.setDate(data.invoice_date, true);
            if (data.faktur_pajak_date) fakturDatePicker.setDate(data.faktur_pajak_date, true);

            if (Array.isArray(data.purchase_order_ids) && data.purchase_order_ids.length) {
                $(`#poSelect_${poIndex}`).val(data.purchase_order_ids.map(String)).trigger('change');
                renderSjPanel(poIndex, (data.delivery_ids ?? []).map(Number));
            }

            document.getElementById(`existingInvoiceFile_${poIndex}`).innerHTML =
                existingFileHtml(poIndex, 'existing_invoice_file', data.invoice_file_path, data.invoice_file_url);
            document.getElementById(`existingFakturFile_${poIndex}`).innerHTML =
                existingFileHtml(poIndex, 'existing_faktur_file', data.faktur_file_path, data.faktur_file_url);

            updatePOTotal(poIndex);
        }

        function updatePOTotal(poIndex) {
            const totalEl = document.getElementById(`poTotal_${poIndex}`);
            if (!totalEl) return;

            const rawValue = (field) => {
                const el = document.querySelector(`[name="po_invoices[${poIndex}][${field}]"]`);
                return el ? parseInt(el.value.replace(/\D/g, ''), 10) || 0 : 0;
            };

            const amount = rawValue('amount');
            const ppn = rawValue('dpp');
            const pph = rawValue('pph');
            const total = amount + ppn - pph;

            totalEl.value = total.toLocaleString('id-ID');
        }

        function updateCardStatus(poIndex) {
            const card = document.getElementById(`poInvoice_${poIndex}`);
            const badge = document.getElementById(`cardStatus_${poIndex}`);
            if (!card || !badge) return;

            let complete = true;
            card.querySelectorAll('[required]').forEach(el => {
                if (el.type === 'file') {
                    if (!el.files || el.files.length === 0) complete = false;
                } else if (!el.value) {
                    complete = false;
                }
            });

            // A kept existing file counts as complete even without a new upload.
            if (card.querySelector('input[name$="[existing_invoice_file]"]') &&
                card.querySelector('input[name$="[existing_faktur_file]"]')) {
                complete = true;
                card.querySelectorAll('[required]').forEach(el => {
                    if (el.type !== 'file' && !el.value) complete = false;
                });
                const poSel = card.querySelector('select[id^="poSelect_"]');
                if (poSel && poSel.selectedOptions.length === 0) complete = false;
            }

            if (sjKurang(poIndex).length) complete = false;

            if (complete) {
                badge.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200';
                badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Lengkap';
            } else {
                badge.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-gray-100 text-gray-500 border border-gray-200';
                badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Belum lengkap';
            }
        }

        function updatePOInvoiceCount() {
            const count = document.querySelectorAll('.po-invoice-card').length;
            const el = document.getElementById('poInvoiceCount');
            if (el) el.textContent = count;
        }

        function removePOInvoice(index) {
            document.getElementById(`poInvoice_${index}`).remove();
            updatePOInvoiceCount();
        }

        function formatPOOption(state) {
            if (!state.id) return state.text;

            // PO yang sama boleh dipilih di beberapa invoice dalam satu tiket, jadi tidak ada opsi yang dinonaktifkan.
            const optionEl = state.element;
            const wrapper = document.createElement('span');
            wrapper.className = 'po-select-option';
            wrapper.innerHTML = `<input type="checkbox" ${optionEl && optionEl.selected ? 'checked' : ''} class="rounded border-gray-300"><span>${state.text}</span>`;
            return $(wrapper);
        }

        function syncPOCheckboxes(select2Instance) {
            select2Instance.$dropdown.find('.select2-results__option').each(function() {
                const $option = $(this);
                const selected = $option.attr('aria-selected') === 'true';
                $option.find('input[type="checkbox"]').prop('checked', selected);
            });
        }

        function initPOSelect(poIndex) {
            $(`#poSelect_${poIndex}`).select2({
                width: '100%',
                placeholder: '-- Pilih Purchase Order (bisa lebih dari satu) --',
                closeOnSelect: false,
                templateResult: formatPOOption,
            }).on('change', function() {
                renderSjPanel(poIndex);
                updateCardStatus(poIndex);
            }).on('select2:select select2:unselect', function() {
                syncPOCheckboxes($(this).data('select2'));
            });
        }

        function setupSubmitCleanup() {
            const form = document.getElementById('invoiceForm');
            form.addEventListener('submit', function() {
                form.querySelectorAll('.rupiah-input').forEach(el => {
                    el.value = el.value.replace(/\./g, '');
                });
            });
        }

        function formatRupiahInput(el) {
            const digits = el.value.replace(/\D/g, '');
            el.value = digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
        }

        document.addEventListener('input', function(e) {
            if (e.target.classList && e.target.classList.contains('rupiah-input')) {
                formatRupiahInput(e.target);
            }
        });
    </script>
    @endpush
</x-app-layout>
