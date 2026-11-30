<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * This is only the outer ceiling on the raw upload before AvatarImageProcessor re-encodes
     * it — the 1 MB limit the player actually sees applies to that processed output, enforced
     * there, not here. `image` additionally confirms Laravel's own detection of the file's
     * real content agrees it is a picture, never trusting the client's declared MIME type.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
