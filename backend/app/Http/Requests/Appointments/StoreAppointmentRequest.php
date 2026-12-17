<?php

namespace App\Http\Requests\Appointments;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\ServiceLocation;
use App\Models\Ticket;
use Illuminate\Validation\Validator;

class StoreAppointmentRequest extends BaseApiFormRequest
{
    protected array $singleLineTextFields = ['start_time', 'end_time'];

    protected array $multiLineTextFields = ['notes'];

    public function authorize(): bool
    {
        $ticket = Ticket::find($this->route('id'));
        if (! $ticket) {
            return true;
        }

        return $this->user()?->can('manageTechnicalWork', $ticket) ?? false;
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
                $ticket = Ticket::find($this->route('id'));
                $locationId = $this->input('service_location_id');

                if ($ticket && $locationId) {
                    $location = ServiceLocation::find($locationId);
                    if ($location && (int) $location->user_id !== (int) $ticket->requester_id) {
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
