@extends('layouts.tabler')

@section('title', 'Buat Purchase Order')

@section('content')
    <livewire:purchase-order-form :pb-id="$pbId" :suppliers="$suppliers" />
@endsection
