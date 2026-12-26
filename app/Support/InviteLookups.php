<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Container\Attributes\Scoped;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Panel;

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

    /** @param list<string> $tokens */
    public function loadPreviews(Panel $panel, array $tokens): void
    {
        $prefix = $panel->getId().':';
        $missing = [];
        foreach ($tokens as $token) {
            if (! array_key_exists($prefix.$token, $this->previews)) {
                $missing[$prefix.$token] = $token;
            }
        }

        foreach (array_chunk($missing, 250, preserve_keys: true) as $batch) {
            $invites = Wirechat::inviteModelClass()::query()
                ->where('panel_id', $panel->getId())
                ->whereIn('token', array_values($batch))
                ->with('inviteable')
                ->get()
                ->keyBy('token');

            // Older links may refer to a different group subclass. Load only
            // the relations supported by the actual targets of this batch.
            $relations = [];
            foreach ($invites as $invite) {
                if ($invite->inviteable instanceof Group) {
                    $relations[$invite->inviteable::class] ??= [
                        'cover', 'conversation' => fn ($query) => $query->withCount('participants'),
                    ];
                }
            }
            $invites->loadMorph('inviteable', $relations);

            $folded = array_fill_keys(array_map('strtolower', $invites->keys()->all()), true);
            foreach ($batch as $key => $token) {
                $invite = count($batch) === 1 ? $invites->first() : $invites->get($token);
                // Delegate ambiguous case variants to the database's own collation.
                if (! $invite && isset($folded[strtolower($token)])) {
                    $this->loadPreviews($panel, [$token]);

                    continue;
                }
                $this->previews[$key] = $this->preview($invite, $panel);
            }
        }
    }

    /** @return array<string, mixed>|null */
    private function preview(?Invite $invite, Panel $panel): ?array
    {
        $group = $invite?->inviteable;
        if (! $group instanceof Group || ! $group->conversation) {
            return null;
        }

        return [
            'token' => $invite->token,
            'url' => $panel->inviteRouteIfRegistered($invite->token),
            'name' => $group->name ?: __('wirechat::chat.group.join.lobby.labels.default_group_name'),
            'description' => $group->description,
            'cover_url' => $group->cover_url,
            'members_count' => (int) $group->conversation->participants_count,
        ];
    }
}
