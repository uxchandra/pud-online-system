@extends('layouts.print')

@section('content')
    @foreach($barangs as $barang)
    <div class="label-container">
        <div class="left-column">
            <div class="qr-container">
                {!! $barang->barcode_html !!}
            </div>
            <div class="min-max-container">
                <div class="min-max-values">
                    <span>MIN</span>
                    <span>{{ $barang->stok_minimum }}</span>
                </div>
                <div class="min-max-values">
                    <span>MAX</span>
                    <span>{{ $barang->stok_maximum ?? 5 }}</span>
                </div>
            </div>
        </div>
        <div class="right-column">
            <div class="item-details">
                <p class="address">{{ $barang->address ?? '-' }}</p>
                <p class="kode-barang">{{ $barang->kode }}</p>
                <p class="nama-barang">{{ $barang->nama_barang }}</p>
                
                @if($barang->uom && strtolower($barang->uom) !== 'pcs')
                <div class="uom-container">
                    <span class="uom-text">{{ $barang->uom }}</span>
                </div>
                @endif
            </div>
        </div>
    </div>
    @endforeach

    <script>
        window.onload = function() {
            if (!window.location.hostname.includes('localhost')) {
                window.print();
            }
        }
    </script>
@endsection