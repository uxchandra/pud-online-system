{{-- Judul halaman standar (Tabler). Slot $aksi untuk tombol di kanan. --}}
{{-- Di handheld (admin scanner) judul disembunyikan supaya form scan langsung terlihat; hanya tombol aksi yang tersisa. --}}
@props(['judul', 'pretitle' => null])

@if (auth()->user()?->hasAnyRole('admin scanner'))
    @if (isset($aksi) && trim($aksi) !== '')
        <div class="btn-list mb-3 d-print-none">{{ $aksi }}</div>
    @endif
@else
<div class="page-header d-print-none mb-3">
    <div class="row g-2 align-items-center">
        <div class="col">
            @if ($pretitle)
                <div class="page-pretitle">{{ $pretitle }}</div>
            @endif
            <h2 class="page-title">{{ $judul }}</h2>
        </div>
        @isset($aksi)
            <div class="col-12 col-md-auto ms-md-auto">
                <div class="btn-list">{{ $aksi }}</div>
            </div>
        @endisset
    </div>
</div>
@endif
