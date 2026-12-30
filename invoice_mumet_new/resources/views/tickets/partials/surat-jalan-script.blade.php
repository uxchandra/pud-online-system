{{-- Pilihan surat jalan di kartu invoice (form buat & edit tiket). PO warehouse wajib ditagih per SJ yang sudah diterima gudang. --}}
<script>
    const suratJalanSiap = @json($suratJalanSiap);
    const poWajibSj = @json($poWajibSj);

    function sjPoTerpilih(poIndex) {
        return Array.from(document.getElementById(`poSelect_${poIndex}`)?.selectedOptions ?? []).map(o => Number(o.value));
    }

    function renderSjPanel(poIndex, terpilihAwal = null) {
        const panel = document.getElementById(`sjPanel_${poIndex}`);
        if (!panel) return;

        const terpilih = terpilihAwal ?? Array.from(panel.querySelectorAll('.sj-check:checked')).map(el => Number(el.value));
        const poWarehouse = sjPoTerpilih(poIndex).filter(id => poWajibSj.includes(id));

        if (!poWarehouse.length) {
            panel.classList.add('hidden');
            panel.innerHTML = '';
            return;
        }

        // SJ yang sudah dicentang di kartu invoice lain tidak bisa dipilih lagi
        const dipakaiKartuLain = Array.from(document.querySelectorAll(`.sj-check:checked:not([data-card="${poIndex}"])`)).map(el => Number(el.value));
        const daftar = suratJalanSiap.filter(sj => poWarehouse.includes(sj.purchase_order_id));
        const dicentang = daftar.filter(sj => terpilih.includes(sj.id) && !dipakaiKartuLain.includes(sj.id));
        const nilai = dicentang.reduce((total, sj) => total + sj.nilai, 0);

        panel.classList.remove('hidden');
        panel.innerHTML = `
            <p class="text-xs font-bold text-amber-800 uppercase mb-2">Surat Jalan yang Ditagih <span class="text-red-500">*</span></p>
            ${daftar.length ? `<div class="space-y-1.5">${daftar.map(sj => `
                <label class="flex items-center gap-2 text-sm text-gray-700 ${dipakaiKartuLain.includes(sj.id) ? 'opacity-50' : 'cursor-pointer'}">
                    <input type="checkbox" class="sj-check rounded border-gray-300 text-[#364e4c] focus:ring-[#364e4c]"
                           name="po_invoices[${poIndex}][delivery_ids][]" value="${sj.id}" data-card="${poIndex}"
                           ${dicentang.includes(sj) ? 'checked' : ''} ${dipakaiKartuLain.includes(sj.id) ? 'disabled' : ''}>
                    <span class="font-medium">${sj.nomor_sj}</span>
                    <span class="text-xs text-gray-500">${sj.nomor_po} · Qty ${sj.qty.toLocaleString('id-ID')} · Rp ${sj.nilai.toLocaleString('id-ID')}</span>
                </label>
            `).join('')}</div>
            <p class="text-xs text-gray-600 mt-2">Nilai barang diterima (sebelum pajak): <span class="font-semibold">Rp ${nilai.toLocaleString('id-ID')}</span></p>` : ''}
            ${sjKurang(poIndex, dicentang).map(nomor => `<p class="text-xs text-red-600 mt-1.5">Pilih minimal satu SJ yang sudah diterima gudang untuk PO ${nomor}.</p>`).join('')}
        `;
    }

    // Nomor PO warehouse di kartu ini yang belum punya SJ tercentang
    function sjKurang(poIndex, dicentang = null) {
        const sudah = dicentang ?? (() => {
            const id = Array.from(document.querySelectorAll(`#sjPanel_${poIndex} .sj-check:checked`)).map(el => Number(el.value));
            return suratJalanSiap.filter(sj => id.includes(sj.id));
        })();
        return sjPoTerpilih(poIndex)
            .filter(id => poWajibSj.includes(id) && !sudah.some(sj => sj.purchase_order_id === id))
            .map(id => purchaseOrders.find(po => po.id === id)?.po_number);
    }

    document.addEventListener('change', function (e) {
        if (!e.target.classList.contains('sj-check')) return;
        document.querySelectorAll('[id^="sjPanel_"]').forEach(panel => renderSjPanel(panel.id.replace('sjPanel_', '')));
    });

    document.addEventListener('submit', function (e) {
        if (e.target.id !== 'invoiceForm') return;
        if (e.submitter?.name === 'save_draft') return; // draft boleh belum lengkap
        const kurang = Array.from(document.querySelectorAll('.po-invoice-card')).flatMap(card => sjKurang(card.id.replace('poInvoice_', '')));
        if (kurang.length) {
            e.preventDefault();
            e.stopImmediatePropagation();
            Swal.fire({ icon: 'warning', title: 'Surat jalan belum dipilih', text: `Pilih SJ yang ditagih untuk PO ${[...new Set(kurang)].join(', ')}.`, confirmButtonColor: '#364e4c' });
        }
    }, true);

    // Tolak file > 5 MB sebelum dikirim supaya isian form tidak hilang karena ditolak server
    document.addEventListener('change', function (e) {
        if (e.target.type !== 'file' || !e.target.name || !(e.target.files[0]?.size > 5 * 1024 * 1024)) return;
        e.target.value = '';
        Swal.fire({ icon: 'warning', title: 'File terlalu besar', text: 'Ukuran file maksimal 5 MB.', confirmButtonColor: '#364e4c' });
    }, true);
</script>
