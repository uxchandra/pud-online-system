@extends('layouts.tabler')

@section('title', 'Revisi PB')

@section('content')
    <livewire:pb-in-form :pb-id="$pbIn->id" />
@endsection
