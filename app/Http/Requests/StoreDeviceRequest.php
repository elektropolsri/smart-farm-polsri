<?php

namespace App\Http\Requests;

use App\Models\Area;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreDeviceRequest extends FormRequest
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
        return [
            'area_id'    => 'nullable|exists:areas,id',
            'name'       => [
                'required',
                'string',
                'max:255',
                Rule::unique('devices', 'name')->whereNull('deleted_at')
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

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            redirect()
                ->back()
                ->withErrors($validator)
                ->withInput()
                ->with('show_create_modal', true)
        );
    }
}
