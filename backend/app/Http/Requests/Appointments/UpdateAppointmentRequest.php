<?php

namespace App\Http\Requests\Appointments;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\Appointment;
use App\Models\ServiceLocation;
use Illuminate\Validation\Validator;

class UpdateAppointmentRequest extends BaseApiFormRequest
{
    protected array $singleLineTextFields = ['start_time', 'end_time'];

    protected array $multiLineTextFields = ['notes'];

    public function authorize(): bool
    {
        $appointment = Appointment::with('ticket')->find($this->route('id'));
        if (! $appointment || ! $appointment->ticket) {
            return true;
        }

        return $this->user()?->can('manageTechnicalWork', $appointment->ticket) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'service_location_id' => ['required', 'integer', 'exists:service_locations,id'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $appointment = Appointment::with('ticket')->find($this->route('id'));
                $locationId = $this->input('service_location_id');

                if ($appointment?->ticket && $locationId) {
                    $location = ServiceLocation::find($locationId);
                    if ($location && (int) $location->user_id !== (int) $appointment->ticket->requester_id) {
                        $validator->errors()->add(
                            'service_location_id',
                            'Selected service location does not belong to this ticket requester.'
                        );
                    }
                }
            },
        ];
    }
}
