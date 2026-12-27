<?php

namespace App\Http\Requests;

use App\Models\WorkoutLog;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $today = Carbon::today('Asia/Jakarta')->toDateString();

        return [
            'sport_type' => ['required', Rule::in(WorkoutLog::SPORT_TYPES)],
            'workout_date' => ['required', 'date', 'before_or_equal:' . $today],
            'duration_min' => ['required', 'integer', 'min:5', 'max:300'],
            'rpe' => ['required', 'integer', 'min:1', 'max:10'],
            'sleep_quality' => ['required', 'integer', 'min:1', 'max:10'],
            'notes' => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'sport_type.required' => 'Pilih jenis olahraga.',
            'sport_type.in' => 'Jenis olahraga tidak valid.',
            'workout_date.required' => 'Pilih tanggal sesi latihan.',
            'workout_date.date' => 'Format tanggal tidak valid.',
            'workout_date.before_or_equal' => 'Tanggal latihan tidak boleh melebihi hari ini.',
            'duration_min.required' => 'Durasi wajib diisi.',
            'duration_min.integer' => 'Durasi harus berupa angka bulat.',
            'duration_min.min' => 'Durasi minimal 5 menit.',
            'duration_min.max' => 'Durasi maksimal 300 menit.',
            'rpe.required' => 'Pilih tingkat usaha (RPE).',
            'rpe.min' => 'Nilai RPE minimal 1.',
            'rpe.max' => 'Nilai RPE maksimal 10.',
            'sleep_quality.required' => 'Pilih kualitas tidur semalam.',
            'sleep_quality.min' => 'Kualitas tidur minimal 1.',
            'sleep_quality.max' => 'Kualitas tidur maksimal 10.',
            'notes.max' => 'Catatan maksimal 200 karakter.',
        ];
    }
}
