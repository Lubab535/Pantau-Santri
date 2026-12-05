@extends('layouts.app')
@section('title', 'Ajukan Izin')
@section('content')
    <div class="mx-auto flex max-w-3xl flex-col gap-5">
        <a href="{{ route('wali.transactions.index') }}" class="text-sm font-medium text-emerald-800 hover:underline">← Kembali ke daftar izin</a>
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Ajukan Izin Keluar</h1>
            <p class="mt-1 text-sm text-slate-600">Permohonan akan diteruskan kepada saksi Pengurus dan Satpam.</p>
        </div>
        <x-ui.card>
            <form
                class="flex flex-col gap-4"
                data-create-transaction
                data-detail-url="{{ route('wali.transactions.show', ['id' => '__ID__']) }}"
            >
                <x-form.select name="item_id" label="Anak" required>
                    <option value="">Memuat data anak…</option>
                </x-form.select>
                <x-form.textarea name="reason" label="Alasan izin" rows="4" required maxlength="2000" />
                <x-form.input name="leave_date" label="Waktu keluar" type="datetime-local" required data-leave-date />
                <x-form.input name="return_date" label="Waktu kembali" type="datetime-local" required data-return-date />
                <div>
                    <x-ui.button type="submit">Kirim permohonan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
@endsection
