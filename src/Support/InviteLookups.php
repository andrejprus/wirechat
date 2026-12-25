<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Container\Attributes\Scoped;

/**
 * What the messages of one request or queued job looked up about invite links.
 *
 * The container starts it over for the next one, also in long-lived processes
 * (Octane, queue workers), so a renamed group or a deleted link is seen there.
 */
#[Scoped]
class InviteLookups
{
    /** @var array<string, array<string, mixed>|null> Previews by panel and token. */
    public array $previews = [];

    /** @var array<string, string|null> Tokens found in a message body, by panel, message and body. */
    public array $tokens = [];
}
