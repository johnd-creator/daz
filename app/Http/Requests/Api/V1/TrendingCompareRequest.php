<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class TrendingCompareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stack_id' => 'required|string|exists:cerobongs,stack_id',
            'parameters' => 'required|array|min:1|max:10',
            'parameters.*' => 'required|string|exists:parameters,code',
            'period1_start' => 'required|date|before_or_equal:period1_end',
            'period1_end' => 'required|date|after_or_equal:period1_start',
            'period2_start' => 'required|date|before_or_equal:period2_end',
            'period2_end' => 'required|date|after_or_equal:period2_start',
            'resolution' => 'nullable|in:raw,5min,1hour,1day',
        ];
    }

    public function messages(): array
    {
        return [
            'stack_id.required' => 'ID cerobong wajib diisi',
            'stack_id.exists' => 'Cerobong tidak ditemukan',
            'parameters.required' => 'Minimal 1 parameter harus dipilih',
            'parameters.array' => 'Parameter harus berupa array',
            'parameters.min' => 'Minimal 1 parameter harus dipilih',
            'parameters.max' => 'Maksimal 10 parameter sekaligus',
            'parameters.*.required' => 'Parameter tidak boleh kosong',
            'parameters.*.exists' => 'Parameter :input tidak ditemukan',
            'period1_start.required' => 'Period 1: Tanggal awal wajib diisi',
            'period1_start.date' => 'Period 1: Format tanggal awal tidak valid',
            'period1_start.before_or_equal' => 'Period 1: Tanggal awal harus sebelum atau sama dengan tanggal akhir',
            'period1_end.required' => 'Period 1: Tanggal akhir wajib diisi',
            'period1_end.date' => 'Period 1: Format tanggal akhir tidak valid',
            'period1_end.after_or_equal' => 'Period 1: Tanggal akhir harus setelah atau sama dengan tanggal awal',
            'period2_start.required' => 'Period 2: Tanggal awal wajib diisi',
            'period2_start.date' => 'Period 2: Format tanggal awal tidak valid',
            'period2_start.before_or_equal' => 'Period 2: Tanggal awal harus sebelum atau sama dengan tanggal akhir',
            'period2_end.required' => 'Period 2: Tanggal akhir wajib diisi',
            'period2_end.date' => 'Period 2: Format tanggal akhir tidak valid',
            'period2_end.after_or_equal' => 'Period 2: Tanggal akhir harus setelah atau sama dengan tanggal awal',
            'resolution.in' => 'Resolusi harus salah dari: raw, 5min, 1hour, 1day',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422)
        );
    }

    public function getParameters(): array
    {
        return is_array($this->parameters)
            ? $this->parameters
            : explode(',', $this->parameters);
    }

    public function getResolution(): string
    {
        return $this->resolution ?? '5min';
    }
}
