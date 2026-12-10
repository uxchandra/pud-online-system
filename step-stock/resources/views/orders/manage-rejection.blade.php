@extends('layouts.tabler')

@section('title', 'Kelola Reject Item')

@section('content')
    <livewire:order-reject-form :order="$order" />
@endsection
