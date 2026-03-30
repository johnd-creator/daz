<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ParameterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $parameterId = $this->route('parameter')?->id;

        return [
            'code' => 'required|string|max:50|unique:parameters,code,'.$parameterId,
            'parameter_code' => 'nullable|string|max:50',
            'legacy_normalization_enabled' => 'sometimes|boolean',
            'legacy_normalize_formula' => 'nullable|string|max:500',
            'legacy_maintenance_enabled' => 'sometimes|boolean',
            'name' => 'required|string|max:255',
            'threshold' => 'nullable|numeric|min:0',
            'unit' => 'required|string|max:20',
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
            'status' => 'required|in:active,inactive,maintenance',
            'cerobong_id' => 'required|integer|exists:cerobongs,id',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode parameter wajib diisi',
            'code.unique' => 'Kode parameter sudah digunakan',
            'name.required' => 'Nama parameter wajib diisi',
            'threshold.numeric' => 'Threshold harus berupa angka',
            'threshold.min' => 'Threshold tidak boleh negatif',
            'unit.required' => 'Satuan unit wajib diisi',
            'status.required' => 'Status wajib diisi',
            'status.in' => 'Status harus salah dari: active, inactive, maintenance',
            'cerobong_id.required' => 'Cerobong wajib dipilih',
            'cerobong_id.exists' => 'Cerobong tidak ditemukan',
            'correction.boolean' => 'Correction harus bernilai boolean',
            'constant.numeric' => 'Constant harus berupa angka',
            'legacy_normalization_enabled.boolean' => 'Legacy normalization harus bernilai boolean',
            'legacy_maintenance_enabled.boolean' => 'Legacy maintenance harus bernilai boolean',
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
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
