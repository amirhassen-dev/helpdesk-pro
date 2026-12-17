<?php

namespace App\Http\Requests\Attachments;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\Ticket;

class StoreAttachmentRequest extends BaseApiFormRequest
{
    public function authorize(): bool
    {
        $ticket = Ticket::find($this->route('id'));
        if (! $ticket) {
            return true;
        }

        return $this->user()?->can('view', $ticket) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,txt', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.mimes' => 'Only PDF, JPG, PNG, and TXT files are allowed.',
            'file.max' => 'File size must not exceed 5MB.',
        ];
    }
}
