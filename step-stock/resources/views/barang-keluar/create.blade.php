@extends('layouts.tabler')

@section('title', isset($order) ? 'Scan Permintaan' : 'Tambah Barang Keluar')

@section('content')
    <livewire:barang-keluar-form :order-id="$order?->id" />
@endsection
