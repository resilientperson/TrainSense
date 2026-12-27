<?php

namespace App\Http\Requests;

use App\Models\WorkoutLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $emailChanged = strtolower((string) $this->input('email')) !== strtolower((string) $this->user()->email);

        return [
            'name' => ['required', 'string', 'min:2', 'max:60'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'current_password' => $emailChanged ? ['required', 'current_password:web'] : ['nullable', 'string'],
            'dob' => ['required', 'date', 'before:today'],
            'sex' => ['required', Rule::in(['L', 'P'])],
            'weight_kg' => ['required', 'numeric', 'min:30', 'max:200'],
            'height_cm' => ['required', 'numeric', 'min:120', 'max:230'],
            'rhr' => ['nullable', 'integer', 'min:30', 'max:110'],
            'level' => ['required', Rule::in(['Pemula', 'Menengah', 'Lanjut'])],
            'sports' => ['required', 'array', 'min:1'],
            'sports.*' => [Rule::in(WorkoutLog::SPORT_TYPES)],
            'weekly_target' => ['required', 'integer', 'min:1', 'max:14'],
            'goal' => ['required', 'string', 'max:100'],
            'sleep_factor' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 2 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan akun lain.',
            'current_password.required' => 'Masukkan kata sandi saat ini untuk mengonfirmasi perubahan email.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'dob.required' => 'Tanggal lahir wajib diisi.',
            'dob.before' => 'Tanggal lahir harus sebelum hari ini.',
            'sex.required' => 'Pilih jenis kelamin.',
            'weight_kg.required' => 'Masukkan berat badan 30–200 kg.',
            'weight_kg.min' => 'Masukkan 30–200 kg.',
            'weight_kg.max' => 'Masukkan 30–200 kg.',
            'height_cm.required' => 'Masukkan tinggi badan 120–230 cm.',
            'height_cm.min' => 'Masukkan 120–230 cm.',
            'height_cm.max' => 'Masukkan 120–230 cm.',
            'rhr.required' => 'Masukkan detak istirahat 30–110 bpm.',
            'rhr.min' => 'Masukkan 30–110 bpm.',
            'rhr.max' => 'Masukkan 30–110 bpm.',
            'level.required' => 'Pilih level kebugaran.',
            'sports.required' => 'Pilih minimal satu olahraga.',
            'sports.min' => 'Pilih minimal satu olahraga.',
            'weekly_target.required' => 'Masukkan 1–14 sesi.',
            'weekly_target.min' => 'Masukkan 1–14 sesi.',
            'weekly_target.max' => 'Masukkan 1–14 sesi.',
            'goal.required' => 'Pilih tujuan utama.',
        ];
    }
}
