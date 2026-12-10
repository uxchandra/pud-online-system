@extends('layouts.tabler')

@section('title', 'Permintaan Department')

@section('content')
    <x-ui.page-header judul="Permintaan per Department" pretitle="Laporan" />

    <div class="row row-cards">
        @foreach ($departments as $department)
            <div class="col-sm-6 col-md-4 col-xl-3">
                <a href="{{ route('laporan-permintaan-department.show', $department->id) }}" class="card card-sm card-link card-link-pop" wire:navigate.hover>
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-auto">
                                <span class="avatar bg-primary-lt fw-bold" style="font-size: .7rem">{{ mb_substr($department->kode, 0, 3) }}</span>
                            </div>
                            <div class="col text-truncate">
                                <div class="fw-medium">{{ $department->kode }}</div>
                                <div class="small text-secondary text-truncate">{{ $department->nama_departemen }}</div>
                            </div>
                            <div class="col-auto text-end">
                                <div class="h3 mb-0">{{ number_format($department->orders_count, 0, ',', '.') }}</div>
                                <div class="small text-secondary">permintaan</div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
