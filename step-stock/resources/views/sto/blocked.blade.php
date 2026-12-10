@extends('layouts.tabler')

@section('title', 'Sistem Ditutup')

@php
    $event = session('sto_event') ?? \App\Models\StoEvent::where('status', 'active')->where('is_blocking', true)->first();
@endphp

@section('content')
    <div class="row justify-content-center align-items-center" style="min-height: 60vh">
        <div class="col-md-8 col-lg-6">
            <div class="card card-md">
                <div class="card-status-top bg-yellow"></div>
                <div class="card-body text-center py-5">
                    <span class="avatar avatar-xl bg-yellow-lt mb-4"><i class="fas fa-lock fa-2x"></i></span>
                    <h2 class="mb-2">Sistem Ditutup Sementara</h2>
                    <p class="text-secondary mb-4">Stock opname (STO) sedang berlangsung.</p>

                    @if ($event)
                        <div class="card bg-blue-lt mb-4 text-start">
                            <div class="card-body">
                                <div class="detail-label">Event</div>
                                <div class="detail-nilai">{{ $event->nama_event }}</div>
                                <div class="detail-label">Dapat diakses kembali</div>
                                <div class="detail-nilai mb-0">Pukul 13:00</div>
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </button>
                    </form>

                    <div class="small text-secondary mt-3">Halaman ini otomatis dimuat ulang setiap 30 detik.</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Cek berkala apakah blocking STO sudah dimatikan
        setTimeout(() => window.location.reload(), 30000);
    </script>
@endpush
