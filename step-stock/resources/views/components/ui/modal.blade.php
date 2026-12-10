{{--
    Modal standar (Bootstrap 5 / Tabler). wire:ignore.self supaya class "show" dari Bootstrap tidak ditimpa Livewire.
    Props: id, judul, ukuran (sm|lg|xl|full), submit (nama aksi Livewire -> konten jadi <form wire:submit>).
    Slot: utama = isi body, footer (opsional).
--}}
@props(['id', 'judul' => '', 'ukuran' => null, 'submit' => null])

@php
    $kelasUkuran = match ($ukuran) {
        'sm' => 'modal-sm',
        'lg' => 'modal-lg',
        'xl' => 'modal-xl',
        'full' => 'modal-xl modal-lebar',
        default => '',
    };
@endphp

<div class="modal modal-blur fade" id="{{ $id }}" tabindex="-1" role="dialog" wire:ignore.self {{ $attributes }}>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable {{ $kelasUkuran }}" role="document">
        @if ($submit)
            <form class="modal-content" wire:submit="{{ $submit }}">
        @else
            <div class="modal-content">
        @endif
            <div class="modal-header">
                <h5 class="modal-title">{{ $judul }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                {{ $slot }}
            </div>
            @isset($footer)
                <div class="modal-footer">{{ $footer }}</div>
            @endisset
        @if ($submit)
            </form>
        @else
            </div>
        @endif
    </div>
</div>
