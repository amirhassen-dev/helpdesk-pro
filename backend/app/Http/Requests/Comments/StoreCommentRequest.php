<?php

namespace App\Http\Requests\Comments;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\Ticket;

class StoreCommentRequest extends BaseApiFormRequest
{
    protected array $multiLineTextFields = ['message'];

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
            'message' => ['required', 'string', 'min:1', 'max:2000'],
            'is_internal' => ['nullable', 'boolean'],
        ];
    }
}
