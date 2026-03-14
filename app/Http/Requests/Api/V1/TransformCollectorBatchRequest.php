<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class TransformCollectorBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stack_id' => 'required|string|exists:cerobongs,stack_id',
            'waktu' => 'nullable|date',
            'readings' => 'required|array|min:1',
            'readings.*' => 'nullable|numeric',
        ];
    }
}
