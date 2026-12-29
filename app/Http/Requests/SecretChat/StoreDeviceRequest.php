<?php

namespace Wirechat\Wirechat\Http\Requests\SecretChat;

use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Wirechat\Wirechat\Rules\Base64Url;
use Wirechat\Wirechat\Services\SecretChats;

/** The public keys of one browser, certified by its owner's signing key. */
#[FailOnUnknownFields(false)]
class StoreDeviceRequest extends FormRequest
{
    public function authorize(SecretChats $secrets): bool
    {
        // Before validation: without secret chats there is nothing to answer.
        abort_unless($secrets->ready(), 404);

        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'string', 'uuid'],
            'ecdhPublic' => ['required', 'string', Base64Url::rule(87)],
            'signPublic' => ['required', 'string', Base64Url::rule(87)],
            'certificate' => ['required', 'string', Base64Url::rule(86)],
        ];
    }
}
