@extends('layouts.tabler')

@section('title', 'Buat PB')

@section('content')
    <livewire:pb-in-form :barang-ids="$barangIds" />
@endsection
