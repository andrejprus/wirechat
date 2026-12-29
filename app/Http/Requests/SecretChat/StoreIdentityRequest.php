<?php

namespace Wirechat\Wirechat\Http\Requests\SecretChat;

use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Wirechat\Wirechat\Rules\Base64Url;
use Wirechat\Wirechat\Services\SecretChats;

/** A person's public keys and encrypted key backup. */
#[FailOnUnknownFields(false)]
class StoreIdentityRequest extends FormRequest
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
            'signPublic' => ['required', 'string', Base64Url::rule(87)],
            'recoveryPublic' => ['required', 'string', Base64Url::rule(87)],
            'recoverySignature' => ['required', 'string', Base64Url::rule(86)],
            'backup' => ['required', 'string', 'max:4000', Base64Url::rule()],
            'salt' => ['required', 'string', Base64Url::rule(22)],
            'iv' => ['required', 'string', Base64Url::rule(16)],
            'reset' => ['sometimes', 'boolean'],
        ];
    }
}
