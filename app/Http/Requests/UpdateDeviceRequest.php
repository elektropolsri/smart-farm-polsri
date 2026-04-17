<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeviceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $deviceId = $this->route('device');

        return [
            'area_id'    => 'nullable|exists:areas,id',
            'name'       => [
                'required',
                'string',
                'max:255',
                Rule::unique('devices', 'name')->ignore($deviceId)->whereNull('deleted_at')
            ],
            'is_active'  => 'required|boolean',
            'mqtt_topic' => 'nullable|string|max:255',
            'value_path' => 'nullable|string|max:255',
            'type'       => 'required|in:level,rainfall',
            'unit'       => 'required|string|max:20',
        ];
    }

    public function messages(): array
    {
        return [
            'area_id.exists' => 'Area yang dipilih tidak valid.',
        ];
    }
}
