<?php

namespace Wirechat\Wirechat\Actions\Groups;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Services\GroupRules;
use Wirechat\Wirechat\Services\SecretChats;

/**
 * Creates a group with its settings and members in one transaction. The caller
 * validates the details, authorizes the creator and every member, and rate limits.
 */
class CreateGroup
{
    /**
     * @param  Model|Authenticatable  $creator  Its createGroup() makes the group and makes it the owner.
     * @param  string|null  $rules  Null where the panel has no group rules.
     * @param  list<string>  $countries  None lets everyone in.
     * @param  iterable<Model>  $members  The creator may be among them.
     * @param  (Closure(Group): Invite)|null  $invite  Makes the first link of a group that has a password.
     * @return array{Conversation, Invite|null}
     */
    public function handle(
        Model|Authenticatable $creator,
        string $name,
        ?string $description,
        ?UploadedFile $photo,
        iterable $members,
        bool $encrypted = false,
        ?string $rules = null,
        array $countries = [],
        ?int $minimumAge = null,
        #[\SensitiveParameter] ?string $password = null,
        ?Closure $invite = null,
    ): array {
        return DB::connection(Wirechat::conversationModel()->getConnectionName())->transaction(function () use ($creator, $name, $description, $photo, $members, $encrypted, $rules, $countries, $minimumAge, $password, $invite): array {
            $conversation = $creator->createGroup($name, $description, $photo);
            $link = null;

            if ($encrypted) {
                app(SecretChats::class)->markGroup($conversation->getKey());
            }

            if (app(GroupRules::class)->normalize($rules) !== null) {
                $conversation->group->setRules($rules);
            }

            if ($countries !== []) {
                $conversation->group->restrictToCountries($countries);
            }

            if ($minimumAge !== null) {
                $conversation->group->restrictToAge($minimumAge);
            }

            if ($password !== null) {
                $conversation->group->setPassword($password);
                $link = $invite === null ? null : $invite($conversation->group);
            }

            $this->addMembers($conversation, $members);

            return [$conversation, $link];
        });
    }

    /**
     * Adds those who are not in the new conversation yet, mostly all but the creator.
     * Who is in it is read once, so that the write lock is not held for a query per member.
     *
     * @param  iterable<Model>  $members
     */
    private function addMembers(Conversation $conversation, iterable $members): void
    {
        $present = null;

        foreach ($members as $member) {
            $present ??= $conversation->participants()->toBase()->get(['participantable_type', 'participantable_id'])
                ->mapWithKeys(static fn (object $row): array => [$row->participantable_type.'|'.$row->participantable_id => true])
                ->all();
            $key = $member->getMorphClass().'|'.$member->getKey();

            if (! isset($present[$key])) {
                $conversation->addParticipant($member);
                $present[$key] = true;
            }
        }
    }
}
