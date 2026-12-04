<?php

namespace App\Http\Requests;

use App\Models\Transaction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Transaction::class) ?? false;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'item_id' => [
                'required',
                'integer',
                Rule::exists('items', 'id')
                    ->where('wali_id', $this->user()?->id)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'reason' => ['required', 'string'],
            'leave_date' => ['required', 'date', 'after:now'],
            'return_date' => ['required', 'date', 'after:leave_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_id.required' => 'Santri wajib dipilih.',
            'item_id.integer' => 'ID santri harus berupa angka.',
            'item_id.exists' => 'Santri tidak ditemukan atau bukan anak yang terhubung ke akun ini.',
            'reason.required' => 'Alasan izin wajib diisi.',
            'reason.string' => 'Alasan izin harus berupa teks.',
            'leave_date.required' => 'Waktu keluar wajib diisi.',
            'leave_date.date' => 'Waktu keluar tidak valid.',
            'leave_date.after' => 'Waktu keluar harus setelah waktu sekarang.',
            'return_date.required' => 'Waktu kembali wajib diisi.',
            'return_date.date' => 'Waktu kembali tidak valid.',
            'return_date.after' => 'Waktu kembali harus setelah waktu keluar.',
        ];
    }
}
