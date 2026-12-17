<?php

namespace App\Http\Requests\Appointments;

use App\Http\Requests\BaseApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentStatusRequest extends BaseApiFormRequest
{
    protected array $multiLineTextFields = ['notes'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['confirmed', 'rescheduled', 'completed', 'cancelled'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
