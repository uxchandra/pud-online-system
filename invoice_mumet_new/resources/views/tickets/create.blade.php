<x-app-layout>

    <div class="py-4 sm:py-6">
        <div class="mx-auto px-3 sm:px-4 max-w-4xl">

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

            @if($purchaseOrders->count() == 0)
                <div class="bg-white overflow-hidden shadow-lg rounded-xl border border-gray-100">
                    <div class="p-12 text-center">
                        <div class="inline-flex items-center justify-center w-20 h-20 bg-gray-100 rounded-full mb-4">
                            <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-2">Belum Ada Purchase Order</h3>
                        <p class="text-gray-600 mb-1">Belum ada PO yang tersedia untuk di-invoice.</p>
                        <p class="text-sm text-gray-500">Silakan hubungi admin untuk membuat PO terlebih dahulu.</p>
                    </div>
                </div>
            @else
                <form action="{{ route('tickets.store') }}" method="POST" id="invoiceForm" enctype="multipart/form-data" class="pb-24 sm:pb-0">
                    @csrf

                    <!-- Header Card -->
                    <div class="bg-gradient-to-r from-[#364e4c] to-[#2f4240] rounded-t-xl sm:rounded-xl sm:mb-5 px-5 sm:px-6 py-5 shadow-lg">
                        <div class="flex items-center gap-3">
                            <div class="bg-white/15 p-2.5 rounded-xl shrink-0">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-bold text-white text-lg leading-tight">Buat Tiket Invoice</h3>
                                <p class="text-white/70 text-xs sm:text-sm mt-0.5">Lengkapi pengiriman &amp; invoice PO di bawah ini</p>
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
                                            value="{{ old('delivery_date') }}"
                                            placeholder="Pilih tanggal kirim">
                                        <p class="text-[11px] text-gray-400 mt-1">Hanya hari Selasa &amp; Kamis</p>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-500 uppercase mb-1.5">Waktu Kirim <span class="text-red-500">*</span></label>
                                        <select name="delivery_time" required
                                               class="w-full border-gray-300 rounded-lg shadow-sm text-sm py-2.5 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20">
                                            <option value="" disabled {{ old('delivery_time') ? '' : 'selected' }}>Pilih waktu</option>
                                            @php
                                                $timeOptions = [];
                                                for ($m = 9 * 60; $m <= 15 * 60; $m += 30) {
                                                    $timeOptions[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
                                                }
                                            @endphp
                                            @foreach($timeOptions as $timeOption)
                                            <option value="{{ $timeOption }}" {{ old('delivery_time') == $timeOption ? 'selected' : '' }}>{{ $timeOption }}</option>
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
                                        <input type="checkbox" name="has_po" value="1" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                        <span class="text-sm text-gray-700">Purchase Order</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="has_invoice" value="1" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                        <span class="text-sm text-gray-700">Invoice</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="has_faktur_pajak" value="1" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                        <span class="text-sm text-gray-700">Faktur Pajak</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="has_surat_jalan" value="1" class="rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]">
                                        <span class="text-sm text-gray-700">Surat Jalan</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section: Import Excel -->
                    <div class="bg-white rounded-xl shadow-sm border border-gray-200 mb-5 p-4 sm:p-5">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-start gap-2">
                                <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                                </svg>
                                <div>
                                    <p class="text-sm font-bold text-gray-800">Import Invoice dari Excel</p>
                                    <p class="text-xs text-gray-500 mt-0.5">Isi data melalui file excel atau form dibawah ini.</p>
                                </div>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <a href="{{ route('tickets.import-template') }}" class="inline-flex items-center justify-center gap-1.5 border border-emerald-600 text-emerald-700 hover:bg-emerald-50 px-3 py-2 rounded-lg font-semibold text-xs transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                    </svg>
                                    Download Template
                                </a>
                                <button type="button" id="importExcelBtn" onclick="document.getElementById('importExcelFile').click()" class="inline-flex items-center justify-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg font-semibold text-xs transition-colors disabled:opacity-60">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                                    </svg>
                                    <span id="importExcelBtnText">Import Excel</span>
                                </button>
                                {{-- Sengaja tanpa name supaya tidak ikut terkirim saat submit tiket --}}
                                <input type="file" id="importExcelFile" accept=".xlsx,.xls,.csv" class="hidden">
                            </div>
                        </div>
                        <div id="importExcelResult" class="hidden mt-3 text-xs rounded-lg px-3 py-2"></div>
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
                            Submit Tiket
                        </button>
                        <button type="submit" name="save_draft" value="1" formnovalidate class="inline-flex items-center gap-2 border border-[#364e4c] text-[#364e4c] bg-white px-4 py-2.5 rounded-lg font-semibold text-sm transition-colors">
                            Simpan Draft
                        </button>
                    </div>

                    <!-- Mobile sticky submit bar -->
                    <div class="sm:hidden fixed bottom-16 inset-x-0 z-30 bg-white border-t border-gray-200 px-4 py-3 flex gap-3 shadow-[0_-4px_16px_rgba(0,0,0,0.08)]">
                        <a href="{{ route('tickets.index') }}" class="flex-1 inline-flex items-center justify-center gap-2 bg-gray-200 text-gray-700 px-3 py-2.5 rounded-lg font-semibold text-sm whitespace-nowrap">
                            Batal
                        </a>
                        <button type="submit" name="save_draft" value="1" formnovalidate class="flex-1 inline-flex items-center justify-center gap-2 border border-[#364e4c] text-[#364e4c] bg-white px-3 py-2.5 rounded-lg font-semibold text-sm whitespace-nowrap">
                            Simpan Draft
                        </button>
                        <button type="submit" class="flex-[2] inline-flex items-center justify-center gap-2 bg-amber-600 text-white px-3 py-2.5 rounded-lg font-semibold text-sm whitespace-nowrap shadow-md">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Submit Tiket
                        </button>
                    </div>
                </form>
            @endif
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
        // Datang dari tombol Buat Invoice di halaman Invoice
        const sjAwal = suratJalanSiap.find(sj => sj.id === @json((int) request('sj')));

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

            addPOInvoice();
            if (sjAwal) {
                $('#poSelect_0').val([String(sjAwal.purchase_order_id)]).trigger('change');
                renderSjPanel(0, [sjAwal.id]);
                updateCardStatus(0);
            }
            setupSubmitCleanup();
            setupExcelImport();
        });

        function setupExcelImport() {
            const input = document.getElementById('importExcelFile');
            input.addEventListener('change', async function() {
                if (!input.files.length) return;

                const btn = document.getElementById('importExcelBtn');
                const btnText = document.getElementById('importExcelBtnText');
                btn.disabled = true;
                btnText.textContent = 'Memproses...';

                const formData = new FormData();
                formData.append('file', input.files[0]);

                try {
                    const response = await fetch(@json(route('tickets.import-excel')), {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });
                    const data = await response.json();

                    if (!response.ok) {
                        const message = data.errors ? Object.values(data.errors).flat().join(' ') : data.message;
                        showImportResult('error', message || 'Import gagal.');
                        return;
                    }

                    const skipped = [...data.errors];
                    let imported = 0;
                    data.rows.forEach(row => {
                        const error = fillPOInvoiceFromImport(row);
                        if (error) skipped.push(error); else imported++;
                    });
                    showImportResult(skipped.length ? 'warning' : 'success',
                        `${imported} invoice berhasil diimport. Periksa PO yang terpilih lalu upload file di setiap kartu.`,
                        skipped);
                } catch (e) {
                    showImportResult('error', 'Import gagal, coba lagi.');
                } finally {
                    btn.disabled = false;
                    btnText.textContent = 'Import Excel';
                    input.value = '';
                }
            });
        }

        // Isi kartu kosong pertama (No Invoice & PO belum diisi), atau buat kartu baru.
        // Mengembalikan pesan error kalau baris dilewati (PO sudah dipilih di kartu lain), selain itu null.
        function fillPOInvoiceFromImport(row) {
            let poIndex = null;
            document.querySelectorAll('.po-invoice-card').forEach(card => {
                const idx = card.id.replace('poInvoice_', '');
                const invoiceInput = card.querySelector(`[name="po_invoices[${idx}][invoice_number]"]`);
                const poSelect = document.getElementById(`poSelect_${idx}`);
                if (poIndex === null && invoiceInput && !invoiceInput.value && poSelect && !poSelect.selectedOptions.length) poIndex = idx;
            });

            const poIds = row.purchase_order_ids.map(String);


            if (poIndex === null) {
                addPOInvoice();
                poIndex = poInvoiceCounter - 1;
            }

            $(`#poSelect_${poIndex}`).val(poIds).trigger('change');

            const setValue = (field, value) => {
                const el = document.querySelector(`[name="po_invoices[${poIndex}][${field}]"]`);
                if (el) el.value = value;
            };
            setValue('invoice_number', row.invoice_number);
            setValue('tax_invoice_number', row.tax_invoice_number);
            ['amount', 'dpp', 'pph'].forEach(field => {
                setValue(field, String(row[field]).replace(/\B(?=(\d{3})+(?!\d))/g, '.'));
            });

            document.getElementById(`invoiceDate_${poIndex}`)._flatpickr.setDate(row.invoice_date, true);
            document.getElementById(`fakturDate_${poIndex}`)._flatpickr.setDate(row.faktur_pajak_date, true);

            updatePOTotal(poIndex);
            updateCardStatus(poIndex);
            return null;
        }

        function showImportResult(type, message, errors = []) {
            const box = document.getElementById('importExcelResult');
            const styles = {
                success: 'bg-emerald-50 border border-emerald-200 text-emerald-800',
                warning: 'bg-amber-50 border border-amber-200 text-amber-800',
                error: 'bg-red-50 border border-red-200 text-red-800',
            };
            box.className = `mt-3 text-xs rounded-lg px-3 py-2 ${styles[type]}`;
            box.innerHTML = '';

            const p = document.createElement('p');
            p.className = 'font-semibold';
            p.textContent = message;
            box.appendChild(p);

            if (errors.length) {
                const note = document.createElement('p');
                note.className = 'mt-1';
                note.textContent = 'Baris berikut dilewati:';
                box.appendChild(note);
                const ul = document.createElement('ul');
                ul.className = 'list-disc list-inside';
                errors.forEach(err => {
                    const li = document.createElement('li');
                    li.textContent = err;
                    ul.appendChild(li);
                });
                box.appendChild(ul);
            }
        }

        function fileInputHtml(poIndex, field) {
            return `
                <input type="file" id="file_${field}_${poIndex}" name="po_invoices[${poIndex}][${field}]" required
                       accept=".pdf,.jpg,.jpeg,.png"
                       class="w-full text-sm text-gray-600 border-gray-300 rounded-lg shadow-sm focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20 file:mr-3 file:py-2 file:px-3 file:rounded-l-lg file:border-0 file:text-xs file:font-semibold file:bg-[#364e4c] file:text-white hover:file:bg-[#2f4240] cursor-pointer">
            `;
        }

        function addPOInvoice() {
            const container = document.getElementById('poInvoicesContainer');
            const poIndex = poInvoiceCounter++;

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
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Upload Invoice <span class="text-red-500">*</span></label>
                                    ${fileInputHtml(poIndex, 'invoice_file')}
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
                                    <label class="block text-xs font-medium text-gray-600 mb-1.5">Upload Faktur Pajak <span class="text-red-500">*</span></label>
                                    ${fileInputHtml(poIndex, 'faktur_pajak_file')}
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
            flatpickr(`#invoiceDate_${poIndex}`, dateFlatpickrOptions);
            flatpickr(`#fakturDate_${poIndex}`, dateFlatpickrOptions);

            updateCardStatus(poIndex);
            updatePOTotal(poIndex);
            updatePOInvoiceCount();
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
