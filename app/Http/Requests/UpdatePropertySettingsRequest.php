<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePropertySettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'property_name' => ['required', 'string', 'max:255'],
            'property_city' => ['required', 'string', 'max:100'],
            'property_province' => ['required', 'string', 'max:100'],
            'property_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:property_longitude'],
            'property_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:property_latitude'],
            'address' => ['nullable', 'string', 'max:5000'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'policy' => ['nullable', 'string', 'max:5000'],
            'user_cancellation_refund_percent' => ['required', 'integer', 'between:0,100'],
            'disaster_refund_percent' => ['required', 'integer', 'between:0,100'],
            'max_reschedule_shift_days' => ['required', 'integer', 'between:1,365'],
            'public_action_link_hours' => ['required', 'integer', 'between:1,720'],
            'property_access_reopened' => ['required', 'boolean'],
        ];
    }
}
