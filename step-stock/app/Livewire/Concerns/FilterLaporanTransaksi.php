<?php

namespace App\Livewire\Concerns;

use Livewire\WithPagination;

/**
 * Filter laporan transaksi (barang masuk/keluar): input filter baru berlaku setelah tombol Filter ditekan,
 * plus pencarian, jumlah baris, dan urutan kolom.
 * Komponen pemakai mendefinisikan SORTABLE: [nama kolom => ekspresi SQL], TIEBREAK (kolom id baris)
 * dan kolom default di $sortField.
 */
trait FilterLaporanTransaksi
{
    use WithPagination;

    // Isian form filter
    public $tanggalMulai = '';
    public $tanggalSelesai = '';
    public $jenisId = '';
    public $departmentId = '';

    // Filter yang sedang berlaku (diisi saat tombol Filter ditekan)
    public $filter = ['tanggal_mulai' => '', 'tanggal_selesai' => '', 'jenis_id' => '', 'department_id' => ''];

    public $search = '';
    public $perPage = 10;
    public $sortDir = 'desc';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
    }

    public function terapkanFilter()
    {
        $this->resetErrorBag();

        if ($this->tanggalMulai && $this->tanggalSelesai) {
            $mulai = \Carbon\Carbon::parse($this->tanggalMulai);
            $selesai = \Carbon\Carbon::parse($this->tanggalSelesai);

            if ($mulai->gt($selesai)) {
                $this->addError('tanggalMulai', 'Tanggal mulai tidak boleh lebih besar dari tanggal selesai.');
                return;
            }
            if ($mulai->diffInDays($selesai) > 365) {
                $this->addError('tanggalMulai', 'Range tanggal maksimal 1 tahun untuk optimasi performa.');
                return;
            }
        }

        $this->filter = [
            'tanggal_mulai'   => $this->tanggalMulai,
            'tanggal_selesai' => $this->tanggalSelesai,
            'jenis_id'        => $this->jenisId,
            'department_id'   => $this->departmentId,
        ];
        $this->resetPage();
    }

    public function resetFilter()
    {
        $this->reset('tanggalMulai', 'tanggalSelesai', 'jenisId', 'departmentId', 'filter');
        $this->resetErrorBag();
        $this->resetPage();
    }

    public function sortBy($field)
    {
        if (!array_key_exists($field, static::SORTABLE)) {
            return;
        }

        $this->sortDir = $this->sortField === $field && $this->sortDir === 'asc' ? 'desc' : 'asc';
        $this->sortField = $field;
    }

    /**
     * Rentang tanggal hanya dipakai kalau tanggal mulai & selesai sama-sama diisi.
     */
    protected function rentangTanggal(): ?array
    {
        return $this->filter['tanggal_mulai'] && $this->filter['tanggal_selesai']
            ? [$this->filter['tanggal_mulai'], $this->filter['tanggal_selesai']]
            : null;
    }

    /**
     * Query string print/export sesuai filter yang berlaku (sama seperti halaman lama).
     */
    protected function queryFilter(): string
    {
        return http_build_query(array_filter([
            'tanggal_mulai'   => $this->rentangTanggal() ? $this->filter['tanggal_mulai'] : null,
            'tanggal_selesai' => $this->rentangTanggal() ? $this->filter['tanggal_selesai'] : null,
            'department_id'   => $this->filter['department_id'] ?: null,
            'jenis_id'        => $this->filter['jenis_id'] ?: null,
        ]));
    }

    protected function paginateLaporan($query)
    {
        // TIEBREAK supaya urutan baris bertanggal sama stabil antar halaman
        $query->orderBy(static::SORTABLE[$this->sortField], $this->sortDir === 'asc' ? 'asc' : 'desc')
            ->orderBy(static::TIEBREAK, 'desc');

        // -1 = tampilkan semua
        return $query->paginate((int) $this->perPage === -1 ? max((clone $query)->count(), 1) : (int) $this->perPage);
    }
}
