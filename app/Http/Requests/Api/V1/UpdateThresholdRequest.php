<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateThresholdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'warning' => 'nullable|numeric|min:0',
            'critical' => 'nullable|numeric|min:0',
            'maintenance' => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'warning.numeric' => 'Warning threshold harus berupa angka',
            'warning.min' => 'Warning threshold tidak boleh negatif',
            'critical.numeric' => 'Critical threshold harus berupa angka',
            'critical.min' => 'Critical threshold tidak boleh negatif',
            'maintenance.numeric' => 'Maintenance threshold harus berupa angka',
            'maintenance.min' => 'Maintenance threshold tidak boleh negatif',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validasi threshold gagal',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
