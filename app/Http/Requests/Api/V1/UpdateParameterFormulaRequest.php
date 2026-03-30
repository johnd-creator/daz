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
            'modbus_address' => 'nullable|integer|min:0',
            'modbus_datatype' => 'nullable|string|max:20',
            'modbus_register_type' => 'nullable|string|max:20',
            'modbus_word_order' => 'nullable|string|in:big,little',
            'modbus_byte_order' => 'nullable|string|in:big,little',
            'modbus_address_base' => 'nullable|integer|min:0',
            'modbus_zero_based' => 'nullable|boolean',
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
            'modbus_address.integer' => 'Alamat Modbus harus berupa angka',
            'modbus_address.min' => 'Alamat Modbus tidak boleh negatif',
            'modbus_datatype.max' => 'Tipe data Modbus maksimal 20 karakter',
            'modbus_register_type.max' => 'Tipe register Modbus maksimal 20 karakter',
            'modbus_word_order.in' => 'Word order Modbus harus big atau little',
            'modbus_byte_order.in' => 'Byte order Modbus harus big atau little',
            'modbus_address_base.integer' => 'Address base Modbus harus berupa angka',
            'modbus_address_base.min' => 'Address base Modbus tidak boleh negatif',
            'modbus_zero_based.boolean' => 'Zero based Modbus harus bernilai boolean',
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
