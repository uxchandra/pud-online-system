{{--
    Kartu statistik kecil: ikon berwarna + judul + angka. Seluruh kartu jadi link bila href diisi.
    Props: judul, nilai, ikon (kelas Font Awesome), warna (primary/green/yellow/...), href (opsional). Slot = keterangan tambahan.
--}}
@props(['judul', 'nilai', 'ikon', 'warna' => 'primary', 'href' => null])

@php $tag = $href ? 'a' : 'div'; @endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'card card-sm' . ($href ? ' card-link card-link-pop' : '')]) }}>
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-auto">
                <span class="bg-{{ $warna }} text-white avatar"><i class="{{ $ikon }}"></i></span>
            </div>
            <div class="col">
                <div class="text-secondary">{{ $judul }}</div>
                <div class="h2 mb-0">{{ is_numeric($nilai) ? number_format($nilai, 0, ',', '.') : $nilai }}</div>
                @if (trim($slot) !== '')
                    <div class="small text-secondary">{{ $slot }}</div>
                @endif
            </div>
        </div>
    </div>
</{{ $tag }}>
