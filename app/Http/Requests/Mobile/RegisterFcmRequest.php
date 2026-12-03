<?php

namespace App\Http\Requests\Mobile;

use Illuminate\Foundation\Http\FormRequest;

class RegisterFcmRequest extends FormRequest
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
        if ($this->isMethod('DELETE')) {
            return [
                'device_token' => ['required', 'string', 'max:512'],
            ];
        }

        return [
            'fcm_token' => ['nullable', 'string', 'max:512', 'required_without:device_token'],
            'device_token' => ['nullable', 'string', 'max:512', 'required_without:fcm_token'],
            'device_platform' => ['nullable', 'string', 'max:20', 'in:android', 'required_without:platform'],
            'platform' => ['nullable', 'string', 'max:20', 'in:android', 'required_without:device_platform'],
            'device_name' => ['nullable', 'string', 'max:160'],
            'installation_uuid' => ['nullable', 'string', 'max:64'],
            'device_brand' => ['nullable', 'string', 'max:80'],
            'device_model' => ['nullable', 'string', 'max:120'],
            'android_version' => ['nullable', 'string', 'max:30'],
            'app_version' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'device_token.required' => 'Device token wajib diisi.',
            'fcm_token.required_without' => 'FCM token wajib diisi.',
            'device_platform.required_without' => 'Platform device wajib diisi.',
            'platform.required_without' => 'Platform device wajib diisi.',
            'device_platform.in' => 'Platform device hanya mendukung android.',
            'platform.in' => 'Platform device hanya mendukung android.',
        ];
    }
}
