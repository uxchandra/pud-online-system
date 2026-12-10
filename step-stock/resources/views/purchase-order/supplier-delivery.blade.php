@extends('layouts.tabler')

@section('title', 'Input Pengiriman')

@section('content')
    <livewire:supplier-delivery-form :purchase-order="$purchaseOrder" />
@endsection
