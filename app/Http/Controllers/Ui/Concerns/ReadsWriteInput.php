<?php

namespace Wirechat\Wirechat\Http\Controllers\Ui\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Wirechat\Wirechat\Actions\Messages\Written;
use Wirechat\Wirechat\Enums\WriteState;
use Wirechat\Wirechat\Support\SendTokens;
use Wirechat\Wirechat\Ui\UiErrors;
use Wirechat\Wirechat\Ui\UiResponse;

/**
 * The body of a write, checked for its shape after the guards of the chat, and
 * the answer to what a write came to.
 */
trait ReadsWriteInput
{
    /** A string of the body: a message's token, a text or a name. */
    private function text(Request $request, string $key, int $bytes = 4000): string
    {
        $value = $request->input($key);
        abort_unless(is_string($value) && strlen($value) <= $bytes, 422);

        return $value;
    }

    private function optionalText(Request $request, string $key, int $bytes = 4000): ?string
    {
        return $request->input($key) === null ? null : $this->text($request, $key, $bytes);
    }

    /** The wanted value of a switch, never "turn it over". */
    private function wanted(Request $request, string $key): bool
    {
        $value = $request->input($key);
        abort_unless(is_bool($value), 422);

        return $value;
    }

    /**
     * The name a send is stored under, without which a repeated request could not
     * be told from a second send.
     */
    private function sendToken(Request $request): string
    {
        $token = SendTokens::clean($request->input('token'));
        abort_unless($token !== null, 422);

        return $token;
    }

    /**
     * A send or an edit that did not throw: its state, or the words of why nothing
     * was written.
     *
     * @param  array<string, mixed>  $data  of an answer that is not a refusal
     */
    private function written(Written $written, array $data = []): UiResponse|JsonResponse
    {
        return match ($written->state) {
            WriteState::Invalid => UiErrors::response(422, 'invalid', errors: $written->invalid?->errors() ?? [], message: $written->warning),
            WriteState::Full => UiErrors::response(422, 'refused', message: $written->warning),
            WriteState::Incomplete => UiErrors::response(422, 'refused'),
            default => UiResponse::make(['state' => strtolower($written->state->name)] + $data),
        };
    }
}
