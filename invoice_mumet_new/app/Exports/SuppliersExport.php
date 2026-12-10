<?php

namespace App\Exports;

use App\Models\Company;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\{
    FromCollection,
    WithHeadings,
    WithMapping,
    WithCustomValueBinder,
    WithStyles,
    ShouldAutoSize
};
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export supplier yang dicentang di menu Supplier.
 * Semua nilai ditulis sebagai teks supaya No. Telepon (awalan 0) & NPWP tidak berubah jadi angka.
 */
class SuppliersExport extends StringValueBinder implements FromCollection, WithHeadings, WithMapping, WithCustomValueBinder, WithStyles, ShouldAutoSize
{
    private int $no = 0;

    public function __construct(protected array $ids)
    {
    }

    public function collection(): Collection
    {
        return Company::with('category')
            ->withCount('users')
            ->whereIn('id', $this->ids)
            ->orderBy('name')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Supplier',
            'Kategori',
            'Email',
            'Telepon',
            'NPWP',
            'Alamat',
            'Deskripsi',
            'Jumlah User',
            'Status',
        ];
    }

    public function map($company): array
    {
        return [
            ++$this->no,
            $company->name,
            $company->category->name ?? '-',
            $company->email ?? '-',
            $company->phone ?? '-',
            $company->npwp ?? '-',
            $company->address ?? '-',
            $company->description ?? '-',
            (string) $company->users_count, // string: angka 0 dianggap kosong oleh writer kalau tetap int
            $company->is_active ? 'Active' : 'Inactive',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
