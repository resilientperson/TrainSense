<?php

namespace App\Http\Requests;

use App\Models\WorkoutLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'dob' => ['required', 'date', 'before:today'],
            'sex' => ['required', Rule::in(['L', 'P'])],
            'weight_kg' => ['required', 'numeric', 'min:30', 'max:200'],
            'height_cm' => ['required', 'integer', 'min:120', 'max:230'],
            'rhr' => ['nullable', 'integer', 'min:30', 'max:110'],
            'level' => ['required', Rule::in(['Pemula', 'Menengah', 'Lanjut'])],
            'sports' => ['required', 'array', 'min:1'],
            'sports.*' => [Rule::in(WorkoutLog::SPORT_TYPES)],
            'weekly_target' => ['required', 'integer', 'min:1', 'max:14'],
            'goal' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'dob.required' => 'Tanggal lahir wajib diisi.',
            'dob.before' => 'Tanggal lahir harus sebelum hari ini.',
            'sex.required' => 'Pilih jenis kelamin.',
            'weight_kg.required' => 'Berat badan wajib diisi.',
            'weight_kg.min' => 'Berat badan minimal 30 kg.',
            'weight_kg.max' => 'Berat badan maksimal 200 kg.',
            'height_cm.required' => 'Tinggi badan wajib diisi.',
            'height_cm.min' => 'Tinggi badan minimal 120 cm.',
            'height_cm.max' => 'Tinggi badan maksimal 230 cm.',
            'rhr.required' => 'Detak jantung istirahat wajib diisi.',
            'rhr.min' => 'Detak jantung istirahat minimal 30 bpm.',
            'rhr.max' => 'Detak jantung istirahat maksimal 110 bpm.',
            'level.required' => 'Pilih level kebugaran.',
            'sports.required' => 'Pilih minimal satu jenis olahraga.',
            'sports.min' => 'Pilih minimal satu jenis olahraga.',
            'weekly_target.required' => 'Target sesi mingguan wajib diisi.',
            'weekly_target.min' => 'Target minimal 1 sesi per minggu.',
            'weekly_target.max' => 'Target maksimal 14 sesi per minggu.',
            'goal.required' => 'Pilih tujuan latihan utama.',
        ];
    }
}
