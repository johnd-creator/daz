<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateParameterFormulaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'formula' => 'nullable|string|max:500',
            'normalize' => 'nullable|string|max:500',
            'correction' => 'boolean',
            'adjust' => 'nullable|string|max:500',
            'constant' => 'nullable|numeric',
            'color' => 'nullable|string|max:20',
        ];
    }

    public function messages(): array
    {
        return [
            'formula.max' => 'Formula utama maksimal 500 karakter',
            'normalize.max' => 'Formula normalize maksimal 500 karakter',
            'adjust.max' => 'Formula adjust maksimal 500 karakter',
            'correction.boolean' => 'Correction harus bernilai boolean',
            'constant.numeric' => 'Constant harus berupa angka',
            'color.max' => 'Warna maksimal 20 karakter',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validasi formula gagal',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
