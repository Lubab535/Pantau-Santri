<?php

namespace App\Http\Requests;

use App\Models\Grade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Grade::class) ?? false;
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
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'teacher_id' => $this->user()?->role === 'admin'
                ? ['required', 'integer', Rule::exists('users', 'id')->where('role', 'guru')]
                : ['prohibited'],
            'subject' => ['required', 'string', 'max:100'],
            'assessment' => ['required', 'string', 'max:50'],
            'semester' => ['required', 'string', 'max:20'],
            'score' => ['required', 'numeric', 'between:0,100'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:255'],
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
            'item_id.exists' => 'Santri tidak ditemukan atau tidak aktif.',
            'teacher_id.required' => 'Guru penilai wajib dipilih.',
            'teacher_id.integer' => 'ID guru harus berupa angka.',
            'teacher_id.exists' => 'Guru penilai tidak ditemukan.',
            'teacher_id.prohibited' => 'Guru hanya dapat mencatat nilai atas namanya sendiri.',
            'subject.required' => 'Mata pelajaran wajib diisi.',
            'subject.string' => 'Mata pelajaran harus berupa teks.',
            'subject.max' => 'Mata pelajaran maksimal 100 karakter.',
            'assessment.required' => 'Jenis penilaian wajib diisi.',
            'assessment.string' => 'Jenis penilaian harus berupa teks.',
            'assessment.max' => 'Jenis penilaian maksimal 50 karakter.',
            'semester.required' => 'Semester wajib diisi.',
            'semester.string' => 'Semester harus berupa teks.',
            'semester.max' => 'Semester maksimal 20 karakter.',
            'score.required' => 'Nilai wajib diisi.',
            'score.numeric' => 'Nilai harus berupa angka.',
            'score.between' => 'Nilai harus berada di antara 0 sampai 100.',
            'notes.string' => 'Catatan harus berupa teks.',
            'notes.max' => 'Catatan maksimal 255 karakter.',
        ];
    }
}
