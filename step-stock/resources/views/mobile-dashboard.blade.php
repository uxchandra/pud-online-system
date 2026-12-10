@extends('layouts.tabler')

@section('title', 'Dashboard Scanner')

@php
    // [judul, keterangan, url, ikon, warna]
    $menuScanner = [
        ['Barang Masuk', 'Penerimaan & scan barang masuk', route('barang-masuk.index'), 'fas fa-file-import', 'green'],
        ['Barang Keluar', 'Pengeluaran & scan barang keluar', route('barang-keluar.index'), 'fas fa-file-export', 'red'],
        ['Barang NG', 'Scan & catat barang tidak layak', route('barang-ng.index'), 'fas fa-exclamation-triangle', 'orange'],
        ['Permintaan', 'Scan permintaan barang', route('orders.index'), 'fas fa-box', 'yellow'],
        ['STO', 'Scan stock opname', route('scan.label.index'), 'fas fa-tag', 'purple'],
    ];
@endphp

@section('content')
    <x-ui.page-header judul="Dashboard Scanner" pretitle="Selamat datang, {{ auth()->user()->name }}" />

    <div class="row row-cards">
        @foreach ($menuScanner as [$judul, $ket, $url, $ikon, $warna])
            <div class="col-sm-6 col-lg-4">
                <a href="{{ $url }}" class="card card-link card-link-pop">
                    <div class="card-body d-flex align-items-center py-4">
                        <span class="avatar avatar-lg bg-{{ $warna }} text-white me-3"><i class="{{ $ikon }} fa-lg"></i></span>
                        <div class="flex-fill">
                            <div class="h3 mb-1">{{ $judul }}</div>
                            <div class="text-secondary small">{{ $ket }}</div>
                        </div>
                        <i class="fas fa-chevron-right text-secondary"></i>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
