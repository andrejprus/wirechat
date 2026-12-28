<?php

namespace Wirechat\Wirechat\Services;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Models\ContactListMember;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Queries\ParticipantSearch;
use Wirechat\Wirechat\Support\MorphPairs;

/**
 * Personal lists of people. Every method is given the owner, or a list already
 * found among the owner's: the id of another person's list is not found.
 */
class ContactLists
{
    public const int MAX_LISTS = 20;

    public const int MAX_MEMBERS = 200;

    public const int NAME_LENGTH = 40;

    public const string ICON = "\u{1F465}";

    public const array COLOURS = ['zinc', 'red', 'amber', 'emerald', 'sky', 'violet', 'pink'];

    private const int FOUND = 30;

    /** @return EloquentCollection<int, ContactList> */
    public function of(Model $owner): EloquentCollection
    {
        return ContactList::query()->ownedBy($owner)->withCount('members')->orderBy('id')->get();
    }

    public function find(Model $owner, mixed $id): ContactList
    {
        abort_unless(is_int($id) || (is_string($id) && ctype_digit($id)), 404);

        return ContactList::query()->ownedBy($owner)->findOrFail((int) $id);
    }

    /** Exactly one emoji, so that the picture can never carry words. */
    public static function isEmoji(mixed $value): bool
    {
        return is_string($value) && strlen($value) <= 40 && grapheme_strlen($value) === 1
            && preg_match('/\p{Extended_Pictographic}|\p{Regional_Indicator}|\x{20E3}/u', $value) === 1;
    }

    /** A new list, or with `$list` the new name and look of one the owner has. */
    public function save(Model $owner, mixed $name, mixed $icon, mixed $colour, ?ContactList $list = null): ContactList
    {
        $values = Validator::make(
            ['name' => is_string($name) ? trim($name) : $name, 'icon' => $icon, 'colour' => $colour],
            [
                'name' => ['required', 'string', 'max:'.self::NAME_LENGTH],
                'icon' => ['required', 'string', fn (string $attribute, mixed $value, Closure $fail) => self::isEmoji($value) || $fail(__('wirechat::lists.choose_icon'))],
                'colour' => ['required', 'in:'.implode(',', self::COLOURS)],
            ],
            [
                'name.required' => __('wirechat::lists.name_required'),
                'name.max' => __('wirechat::lists.name_long', ['max' => self::NAME_LENGTH]),
            ],
        )->validate();

        if ($list !== null) {
            $list->update($values);

            return $list;
        }

        // One transaction, so that requests sent together cannot pass the limit.
        return DB::transaction(function () use ($owner, $values): ContactList {
            if (ContactList::query()->ownedBy($owner)->count() >= self::MAX_LISTS) {
                throw ValidationException::withMessages(['name' => __('wirechat::lists.limit_lists', ['max' => self::MAX_LISTS])]);
            }

            return ContactList::query()->create($values + ['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->getKey()]);
        });
    }

    /** The list goes; no chat and no person does. */
    public function delete(ContactList $list): void
    {
        DB::transaction(function () use ($list): void {
            $list->members()->delete();
            $list->delete();
        });
    }

    /** Only somebody the owner has a private chat with can be put into a list. */
    public function add(Model $owner, ContactList $list, Model $peer): void
    {
        abort_unless($this->isPartner($owner, $peer), 403, __('wirechat::errors.resource_forbidden'));

        DB::transaction(function () use ($list, $peer): void {
            $values = ['contact_list_id' => $list->getKey(), 'peer_type' => $peer->getMorphClass(), 'peer_id' => $peer->getKey()];

            if (ContactListMember::query()->where($values)->exists()) {
                return;
            }

            if ($list->members()->count() >= self::MAX_MEMBERS) {
                throw ValidationException::withMessages(['members' => __('wirechat::lists.limit_members', ['max' => self::MAX_MEMBERS])]);
            }

            ContactListMember::query()->create($values);
        });
    }

    public function remove(ContactList $list, mixed $member): void
    {
        abort_unless(is_int($member) || (is_string($member) && ctype_digit($member)), 422);

        $list->members()->whereKey((int) $member)->delete();
    }

    /** @return Collection<int, ContactListMember> With their people; an account that is gone is left out. */
    public function members(ContactList $list): Collection
    {
        return $list->members()->with('peer')->orderBy('id')->get()
            ->filter(fn (ContactListMember $member): bool => $member->peer !== null)->values();
    }

    /** @return EloquentCollection<int, ContactList> The owner's lists this person is in. */
    public function containing(Model $owner, Model $peer): EloquentCollection
    {
        return ContactList::query()->ownedBy($owner)
            ->whereHas('members', fn (Builder $members) => MorphPairs::one($members, $peer, 'peer'))
            ->get();
    }

    /** Leaves the chat list with the private chats of the people in the list. */
    public function filter(Builder $conversations, ContactList $list): Builder
    {
        $participants = Wirechat::participantModelTable();
        $members = (new ContactListMember)->getTable();
        $conversation = Wirechat::conversationModel();

        return $conversations->where($conversation->qualifyColumn('type'), ConversationType::PRIVATE)->whereExists(fn ($query) => $query
            ->from($participants)
            ->join($members, fn ($join) => $join
                ->on($members.'.peer_type', '=', $participants.'.participantable_type')
                ->on($members.'.peer_id', '=', $participants.'.participantable_id'))
            ->whereColumn($participants.'.conversation_id', $conversation->getQualifiedKeyName())
            ->where($members.'.contact_list_id', $list->getKey()));
    }

    /**
     * People with a private chat with the owner, whose name or username holds the text.
     *
     * @return Collection<int, Model>
     */
    public function partners(Model $owner, Panel $panel, string $search): Collection
    {
        $search = trim($search);
        $others = $this->others($owner);

        // Nothing typed yet: the first of them, so that the choice is never empty.
        if ($search === '') {
            return $this->people($others);
        }

        $columns = [];
        $matching = new ParticipantSearch($panel->getSearchableAttributes(), mb_substr($search, 0, 100),
            function ($table, $field, &$cache) use (&$columns): bool {
                $columns[$table] ??= Schema::getColumnListing($table);

                return in_array($field, $columns[$table], true);
            });

        return $this->people($others->whereHas('participantable', $matching->apply(...)));
    }

    /** @return Collection<int, Model> */
    private function people(Builder $participants): Collection
    {
        return $participants->with('participantable')->orderByDesc('id')->limit(self::FOUND)->get()
            ->map(fn (Model $participant): ?Model => $participant->getRelation('participantable'))->filter()
            ->unique(fn (Model $person): string => $person->getMorphClass().'|'.$person->getKey())->values()->toBase();
    }

    public function isPartner(Model $owner, Model $peer): bool
    {
        if ($owner->is($peer)) {
            return false;
        }

        $others = $this->others($owner);
        MorphPairs::one($others, $peer, 'participantable');

        return $others->exists();
    }

    /** The other side of each of the owner's private chats. */
    private function others(Model $owner): Builder
    {
        $conversation = Wirechat::conversationModel();

        return Wirechat::participantModelClass()::query()->withoutGlobalScopes()
            ->whereIn('conversation_id', $conversation->newQueryWithoutScopes()->privateChats()
                ->whereHasParticipant($owner->getKey(), $owner->getMorphClass())
                ->select($conversation->getQualifiedKeyName()))
            ->withoutParticipantable($owner);
    }
}
