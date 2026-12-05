@extends('layouts.app')
@section('title', 'Pindai QR Santri')
@section('content')
    <div class="mx-auto flex max-w-xl flex-col gap-5">
        <div>
            <p class="text-sm font-semibold text-emerald-800">ABSENSI SATPAM</p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Pindai QR Santri</h1>
            <p class="mt-2 text-sm text-slate-600">Tampilan pemindaian disiapkan untuk ponsel dan tablet.</p>
        </div>
        <x-ui.card><x-ui.empty-state title="Pemindai QR" description="Kamera dan pencatatan absensi akan dihubungkan pada tahap berikutnya." /></x-ui.card>
    </div>
@endsection
