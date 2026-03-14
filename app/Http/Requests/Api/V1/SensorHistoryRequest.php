<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class SensorHistoryRequest extends FormRequest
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
            'from' => 'required|date|before_or_equal:to',
            'to' => 'required|date|after_or_equal:from',
            'interval' => 'nullable|in:5min,1hour,1day',
            'limit' => 'nullable|integer|min:1|max:10000',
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
            'from.required' => 'Tanggal awal wajib diisi',
            'from.date' => 'Format tanggal awal tidak valid',
            'from.before_or_equal' => 'Tanggal awal harus sebelum atau sama dengan tanggal akhir',
            'to.required' => 'Tanggal akhir wajib diisi',
            'to.date' => 'Format tanggal akhir tidak valid',
            'to.after_or_equal' => 'Tanggal akhir harus setelah atau sama dengan tanggal awal',
            'interval.in' => 'Interval harus salah dari: 5min, 1hour, 1day',
            'limit.integer' => 'Limit harus berupa angka',
            'limit.min' => 'Minimal limit adalah 1',
            'limit.max' => 'Maksimal limit adalah 10000',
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

    public function getInterval(): string
    {
        return $this->interval ?? '5min';
    }

    public function getLimit(): int
    {
        return (int) ($this->limit ?? 1000);
    }
}
