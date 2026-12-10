{{--
    Kartu tabel standar: toolbar (opsional) + tabel + footer "Menampilkan x–y dari z data" & paginasi.
    Slot utama berisi elemen <table class="table card-table table-vcenter table-app">.
    Props: paginator (opsional), target (aksi Livewire yang membuat tabel meredup saat memuat).
--}}
@props([
    'paginator' => null,
    'target' => 'search, perPage, gotoPage, nextPage, previousPage',
])

<div {{ $attributes->merge(['class' => 'card']) }}>
    @isset($toolbar)
        <div class="card-body border-bottom py-3">{{ $toolbar }}</div>
    @endisset

    <div class="table-responsive" wire:loading.class="table-memuat" wire:target="{{ $target }}">
        {{ $slot }}
    </div>

    @if ($paginator)
        <div class="card-footer d-flex flex-wrap gap-2 align-items-center">
            <p class="m-0 text-secondary">
                Menampilkan <span class="fw-medium">{{ $paginator->firstItem() ?? 0 }}</span>–<span class="fw-medium">{{ $paginator->lastItem() ?? 0 }}</span>
                dari <span class="fw-medium">{{ $paginator->total() }}</span> data
            </p>
            <div class="ms-auto">{{ $paginator->links() }}</div>
        </div>
    @endif
</div>
