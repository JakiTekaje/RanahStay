<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitBookingActionRequest extends FormRequest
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
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'action_type' => ['required', Rule::in(['cancel', 'reschedule'])],
            'cancellation_reason' => [
                'nullable',
                'required_if:action_type,cancel',
                Rule::in(['personal', 'disaster']),
            ],
            'new_check_in' => [
                'nullable',
                'required_if:action_type,reschedule',
                'date_format:Y-m-d',
                'after_or_equal:today',
            ],
            'new_check_out' => [
                'nullable',
                'required_if:action_type,reschedule',
                'date_format:Y-m-d',
                'after:new_check_in',
            ],
        ];
    }
}
