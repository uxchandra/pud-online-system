{{--
    Toolbar di atas tabel: pilihan jumlah baris (wire:model perPage), slot filter tambahan, kotak cari (wire:model search).
    Props: opsi (jumlah baris), semua (tambah opsi "Semua" = -1), cari (placeholder; kosongkan = tanpa kotak cari).
--}}
@props(['opsi' => [10, 25, 50, 100], 'semua' => false, 'cari' => 'Cari...'])

<div class="d-flex flex-wrap gap-2 align-items-center">
    <div class="text-secondary text-nowrap">
        Tampilkan
        <div class="mx-2 d-inline-block">
            <select class="form-select form-select-sm" wire:model.live="perPage">
                @foreach ($opsi as $n)
                    <option value="{{ $n }}">{{ $n }}</option>
                @endforeach
                @if ($semua)
                    <option value="-1">Semua</option>
                @endif
            </select>
        </div>
        data
    </div>

    {{ $slot }}

    @if (filled($cari))
        <div class="ms-sm-auto flex-grow-1 flex-sm-grow-0">
            <div class="input-icon">
                <span class="input-icon-addon"><i class="fas fa-search"></i></span>
                <input type="text" class="form-control form-control-sm app-cari" placeholder="{{ $cari }}"
                    wire:model.live.debounce.300ms="search">
            </div>
        </div>
    @endif
</div>
