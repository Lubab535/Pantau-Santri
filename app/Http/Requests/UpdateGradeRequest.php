<?php

namespace App\Http\Requests;

use App\Models\Grade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $grade = $this->route('grade');

        return $grade instanceof Grade
            && ($this->user()?->can('update', $grade) ?? false);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'teacher_id' => $this->user()?->role === 'admin'
                ? ['sometimes', 'required', 'integer', Rule::exists('users', 'id')->where('role', 'guru')]
                : ['prohibited'],
            'subject' => ['sometimes', 'required', 'string', 'max:100'],
            'assessment' => ['sometimes', 'required', 'string', 'max:50'],
            'semester' => ['sometimes', 'required', 'string', 'max:20'],
            'score' => ['sometimes', 'required', 'numeric', 'between:0,100'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            'item_id' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'teacher_id.required' => 'Guru penilai wajib dipilih.',
            'teacher_id.integer' => 'ID guru harus berupa angka.',
            'teacher_id.exists' => 'Guru penilai tidak ditemukan.',
            'teacher_id.prohibited' => 'Guru tidak dapat mengubah pemilik nilai.',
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
            'item_id.prohibited' => 'Santri pada nilai tidak dapat diubah.',
        ];
    }
}
