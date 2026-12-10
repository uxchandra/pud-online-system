@extends('layouts.tabler')

@section('title', 'Edit Barang Keluar')

@section('content')
    <livewire:barang-keluar-edit :barang-keluar="$barangKeluar" />
@endsection
