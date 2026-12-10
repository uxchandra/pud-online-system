@extends('layouts.tabler')

@section('title', 'Edit Permintaan')

@section('content')
    <livewire:order-form :order-id="$order->id" :dari="$dari" />
@endsection
