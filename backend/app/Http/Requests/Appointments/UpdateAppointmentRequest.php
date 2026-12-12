<?php

namespace App\Http\Requests\Appointments;

use App\Models\Appointment;
use App\Models\ServiceLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAppointmentRequest extends FormRequest
{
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
            'start_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'end_time' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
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

                $startTime = $this->input('start_time');
                $endTime = $this->input('end_time');
                if ($startTime && $endTime && strtotime($endTime) <= strtotime($startTime)) {
                    $validator->errors()->add('end_time', 'End time must be after start time.');
                }
            },
        ];
    }
}
