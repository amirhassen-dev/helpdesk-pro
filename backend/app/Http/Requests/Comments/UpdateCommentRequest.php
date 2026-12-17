<?php

namespace App\Http\Requests\Comments;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\Comment;

class UpdateCommentRequest extends BaseApiFormRequest
{
    protected array $multiLineTextFields = ['message'];

    public function authorize(): bool
    {
        $comment = Comment::find($this->route('id'));
        if (! $comment) {
            return true;
        }

        $user = $this->user();

        return $user !== null
            && ((int) $comment->user_id === (int) $user->id || $user->role === 'admin');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:1', 'max:2000'],
        ];
    }
}
