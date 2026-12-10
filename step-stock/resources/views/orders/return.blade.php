@extends('layouts.tabler')

@section('title', 'Return Barang')

@section('content')
    <livewire:order-return-form :order="$order" :dari="$dari" />
@endsection