<?php

namespace App\Http\Requests\Comments;

use App\Models\Comment;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCommentRequest extends FormRequest
{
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
            'message' => ['required', 'string', 'max:5000'],
        ];
    }
}
