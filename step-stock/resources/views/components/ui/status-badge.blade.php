{{--
    Badge status standar. Satu peta warna untuk semua status di aplikasi supaya konsisten.
    Pemakaian: <x-ui.status-badge :status="$supplier->status" />
--}}
@props(['status'])

@php
    $warna = [
        // Data master
        'aktif'             => 'green',
        'tidak aktif'       => 'secondary',
        // Permintaan / PB / PO
        'pending'           => 'yellow',
        'approved by kadiv' => 'blue',
        'approved by kagud' => 'green',
        'approved'          => 'green',
        'ready'             => 'cyan',
        'completed'         => 'dark',
        'rejected'          => 'red',
        'draft'             => 'secondary',
        'sent'              => 'blue',
        'open'              => 'blue',
        'partial'           => 'orange',
        'closed'            => 'green',
    ][strtolower(trim((string) $status))] ?? 'secondary';
@endphp

@if (filled($status))
    <span {{ $attributes->merge(['class' => "badge bg-{$warna}-lt"]) }}>{{ $status }}</span>
@else
    <span class="text-secondary">-</span>
@endif
