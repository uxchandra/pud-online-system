@extends('layouts.tabler')

@section('title', 'Permintaan Department')

@section('content')
    <livewire:laporan-permintaan-department-table :department="$department" />
@endsection
