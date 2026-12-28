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
use Wirechat\Wirechat\Helpers\MorphClassResolver;
use Wirechat\Wirechat\Models\ContactList;
use Wirechat\Wirechat\Models\ContactListChat;
use Wirechat\Wirechat\Models\ContactListMember;
use Wirechat\Wirechat\Models\Conversation;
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

    /** Levels of lists within lists, the outermost included. */
    public const int MAX_DEPTH = 3;

    public const int NAME_LENGTH = 40;

    public const int DESCRIPTION_LENGTH = 200;

    public const string ICON = "\u{1F465}";

    public const array COLOURS = ['zinc', 'red', 'amber', 'emerald', 'sky', 'violet', 'pink'];

    private const int FOUND = 30;

    /** @return EloquentCollection<int, ContactList> */
    public function of(Model $owner): EloquentCollection
    {
        return ContactList::query()->ownedBy($owner)->withCount('members')->orderBy('position')->orderBy('id')->get();
    }

    /**
     * Every list of these, each followed by the lists inside it.
     *
     * @param  Collection<int, ContactList>  $lists  all of one owner's, in their order
     * @return list<array{list: ContactList, depth: int}> depth counted from 1
     */
    public function tree(Collection $lists): array
    {
        $inside = $lists->groupBy(fn (ContactList $list): int => (int) $list->parent_id);
        $rows = [];
        $walk = function (int $parent, int $depth) use (&$walk, &$rows, $inside): void {
            foreach ($inside->get($parent, []) as $list) {
                $rows[] = ['list' => $list, 'depth' => $depth];
                $walk($list->getKey(), $depth + 1);
            }
        };
        $walk(0, 1);

        return $rows;
    }

    /**
     * The id of the list and of every list inside it.
     *
     * @param  Collection<int, ContactList>  $lists  all of one owner's
     * @return list<int>
     */
    public function subtree(Collection $lists, int $id): array
    {
        $ids = [$id];

        foreach ($lists->where('parent_id', $id) as $child) {
            $ids = [...$ids, ...$this->subtree($lists, $child->getKey())];
        }

        return $ids;
    }

    /**
     * The lists from the outermost one down to this one.
     *
     * @param  Collection<int, ContactList>  $lists  all of one owner's
     * @return list<ContactList>
     */
    public function path(Collection $lists, ContactList $list): array
    {
        $path = [$list];

        while (count($path) < self::MAX_DEPTH && ($parent = $lists->firstWhere('id', $path[0]->parent_id)) !== null) {
            array_unshift($path, $parent);
        }

        return $path;
    }

    /**
     * Where this list may go: not inside itself, and not deeper than the limit
     * with what it holds. A new list is given as null.
     *
     * @param  Collection<int, ContactList>  $lists
     * @return list<array{list: ContactList, depth: int}>
     */
    public function parentsFor(Collection $lists, ?ContactList $list): array
    {
        $own = $list === null ? [] : $this->subtree($lists, $list->getKey());
        $height = 1;

        foreach ($this->tree($lists) as $row) {
            if (in_array($row['list']->getKey(), $own, true)) {
                $height = max($height, count($this->path($lists, $row['list'])) - count($this->path($lists, $list)) + 1);
            }
        }

        return array_values(array_filter($this->tree($lists), fn (array $row): bool => ! in_array($row['list']->getKey(), $own, true)
            && $row['depth'] + $height <= self::MAX_DEPTH));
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

    /**
     * A new list, or with `$list` the new values of one the owner has.
     *
     * @param  array<string, mixed>  $input  name, icon, colour, description, shows_chip, is_default
     */
    public function save(Model $owner, array $input, ?ContactList $list = null): ContactList
    {
        foreach (['name', 'description'] as $text) {
            if (is_string($input[$text] ?? null)) {
                $input[$text] = trim($input[$text]);
            }
        }

        $values = Validator::make($input, [
            'name' => ['required', 'string', 'max:'.self::NAME_LENGTH],
            'icon' => ['required', 'string', fn (string $attribute, mixed $value, Closure $fail) => self::isEmoji($value) || $fail(__('wirechat::lists.choose_icon'))],
            'colour' => ['required', 'in:'.implode(',', self::COLOURS)],
            'description' => ['nullable', 'string', 'max:'.self::DESCRIPTION_LENGTH],
            'shows_chip' => ['required', 'boolean'],
            'is_default' => ['required', 'boolean'],
            'parent_id' => ['nullable', 'integer'],
        ], [
            'name.required' => __('wirechat::lists.name_required'),
            'name.max' => __('wirechat::lists.name_long', ['max' => self::NAME_LENGTH]),
            'description.max' => __('wirechat::lists.description_long', ['max' => self::DESCRIPTION_LENGTH]),
        ])->validate();

        $values['description'] = ($values['description'] ?? '') === '' ? null : $values['description'];

        // One transaction, so that requests sent together cannot pass the limit or name two defaults.
        return DB::transaction(function () use ($owner, $values, $list): ContactList {
            $values['parent_id'] = isset($values['parent_id']) ? (int) $values['parent_id'] : null;

            // Checked against the lists as they are now, so that no circle can form.
            if ($values['parent_id'] !== null && ! in_array($values['parent_id'], array_map(fn (array $row): int => $row['list']->getKey(), $this->parentsFor($this->of($owner), $list)), true)) {
                throw ValidationException::withMessages(['parent' => __('wirechat::lists.too_deep', ['max' => self::MAX_DEPTH])]);
            }

            if ($values['is_default']) {
                ContactList::query()->ownedBy($owner)->where('is_default', true)->update(['is_default' => false]);
            }

            if ($list === null) {
                return $this->create($owner, $values);
            }

            // Read again: the stored flag may just have been cleared behind the model's back.
            $list->refresh()->update($values);

            return $list;
        });
    }

    /** @param  array<string, mixed>  $values */
    private function create(Model $owner, array $values): ContactList
    {
        if (ContactList::query()->ownedBy($owner)->count() >= self::MAX_LISTS) {
            throw ValidationException::withMessages(['name' => __('wirechat::lists.limit_lists', ['max' => self::MAX_LISTS])]);
        }

        return ContactList::query()->create($values + [
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => $owner->getKey(),
            'position' => (int) ContactList::query()->ownedBy($owner)->max('position') + 1,
        ]);
    }

    /**
     * Puts the list at this place of the tree as it is shown, counted from 0.
     * It stays inside the same list: only the order among its neighbours changes.
     */
    public function move(Model $owner, ContactList $list, int $place): void
    {
        $shown = array_values(array_filter(
            array_map(fn (array $row): ContactList => $row['list'], $this->tree($this->of($owner))),
            fn (ContactList $other): bool => $other->getKey() !== $list->getKey(),
        ));
        $before = count(array_filter(array_slice($shown, 0, max(0, $place)), fn (ContactList $other): bool => $other->parent_id === $list->parent_id));
        $this->order($owner, $list, $before);
    }

    /** One place up or down among the lists beside it. */
    public function step(Model $owner, ContactList $list, int $step): void
    {
        $beside = $this->of($owner)->where('parent_id', $list->parent_id)->values();
        $this->order($owner, $list, (int) $beside->search(fn (ContactList $other): bool => $other->getKey() === $list->getKey()) + $step);
    }

    private function order(Model $owner, ContactList $list, int $place): void
    {
        $ids = $this->of($owner)->where('parent_id', $list->parent_id)->modelKeys();
        $ids = array_values(array_diff($ids, [$list->getKey()]));
        array_splice($ids, max(0, $place), 0, [$list->getKey()]);

        DB::transaction(function () use ($owner, $ids): void {
            foreach ($ids as $position => $id) {
                ContactList::query()->ownedBy($owner)->whereKey($id)->update(['position' => $position]);
            }
        });
    }

    public function duplicate(Model $owner, ContactList $list): ContactList
    {
        return DB::transaction(function () use ($owner, $list): ContactList {
            $suffix = ' '.__('wirechat::lists.copy_suffix');
            $copy = $this->create($owner, [
                'name' => mb_substr($list->name, 0, self::NAME_LENGTH - mb_strlen($suffix)).$suffix,
                'icon' => $list->icon,
                'colour' => $list->colour,
                'description' => $list->description,
                'shows_chip' => $list->shows_chip,
                'parent_id' => $list->parent_id,
            ]);
            $this->copy($list, $copy, $list->members()->pluck('id')->all());
            $this->copyChats($list, $copy);

            return $copy;
        });
    }

    /**
     * The lists go; no chat and no person does. The lists inside them move up,
     * unless they are to go too.
     */
    public function delete(Model $owner, bool $withInner, ContactList ...$lists): void
    {
        DB::transaction(function () use ($owner, $withInner, $lists): void {
            foreach ($lists as $list) {
                // Read again: deleting another of them may have moved this one.
                $list = ContactList::query()->ownedBy($owner)->find($list->getKey());

                if ($list === null) {
                    continue;
                }

                if ($withInner) {
                    $this->delete($owner, true, ...ContactList::query()->ownedBy($owner)->where('parent_id', $list->getKey())->get()->all());
                } else {
                    ContactList::query()->ownedBy($owner)->where('parent_id', $list->getKey())->update(['parent_id' => $list->parent_id]);
                }

                $list->members()->delete();
                $list->chats()->delete();
                $list->delete();
            }
        });
    }

    /** Everything in the other lists joins the first one, and the others go. */
    public function merge(Model $owner, ContactList $into, ContactList ...$others): void
    {
        DB::transaction(function () use ($owner, $into, $others): void {
            foreach ($others as $other) {
                $this->copy($other, $into, $other->members()->pluck('id')->all());
                $this->copyChats($other, $into);
            }

            $this->delete($owner, false, ...$others);
        });
    }

    private function copyChats(ContactList $from, ContactList $to): void
    {
        foreach ($from->chats()->pluck('conversation_id') as $conversation) {
            ContactListChat::query()->firstOrCreate(['contact_list_id' => $to->getKey(), 'conversation_id' => $conversation]);
        }
    }

    /**
     * Puts a chat into the list, or takes it out. A private chat is its person;
     * a group or one's own chat is put in by itself.
     */
    public function toggleChat(Model $owner, ContactList $list, Conversation $chat): void
    {
        $peer = $chat->isPrivate() ? $chat->peerParticipant($owner)?->participantable : null;

        if ($peer instanceof Model) {
            $members = $list->members()->getQuery();
            MorphPairs::one($members, $peer, 'peer');

            if ($members->delete() === 0) {
                $this->add($owner, $list, $peer);
            }

            return;
        }

        $values = ['contact_list_id' => $list->getKey(), 'conversation_id' => $chat->getKey()];

        if (ContactListChat::query()->where($values)->delete() === 0) {
            abort_unless($chat->participant($owner) !== null, 403);
            ContactListChat::query()->create($values);
        }
    }

    /**
     * Which of these lists the chat is in itself, not counting inner lists.
     *
     * @param  EloquentCollection<int, ContactList>  $lists
     * @return list<int>
     */
    public function holding(Model $owner, EloquentCollection $lists, Conversation $chat): array
    {
        $peer = $chat->isPrivate() ? $chat->peerParticipant($owner)?->participantable : null;

        if ($peer instanceof Model) {
            return array_values($this->containing($owner, $peer)->modelKeys());
        }

        return ContactListChat::query()->whereIn('contact_list_id', $lists->modelKeys())->where('conversation_id', $chat->getKey())
            ->pluck('contact_list_id')->map(intval(...))->values()->all();
    }

    /**
     * Puts members of one list into another of the same owner; all or none.
     *
     * @param  array<array-key, mixed>  $members  ids of rows of the first list
     */
    public function copy(ContactList $from, ContactList $to, array $members): void
    {
        DB::transaction(function () use ($from, $to, $members): void {
            foreach ($from->members()->whereKey($members)->get() as $member) {
                ContactListMember::query()->firstOrCreate([
                    'contact_list_id' => $to->getKey(), 'peer_type' => $member->peer_type, 'peer_id' => $member->peer_id,
                ]);
            }

            $this->assertRoom($to);
        });
    }

    /** @param  array<array-key, mixed>  $members */
    public function removeMany(ContactList $list, array $members): void
    {
        $list->members()->whereKey($members)->delete();
    }

    private function assertRoom(ContactList $list): void
    {
        if ($list->members()->count() > self::MAX_MEMBERS) {
            throw ValidationException::withMessages(['members' => __('wirechat::lists.limit_members', ['max' => self::MAX_MEMBERS])]);
        }
    }

    /** The person behind a key of the picker, if the owner has a private chat with them. */
    public function partner(Model $owner, string $key): ?Model
    {
        [$type, $id] = array_pad(explode('.', $key, 2), 2, '');

        if ($id === '' || ! ctype_xdigit($type) || strlen($type) % 2 !== 0) {
            return null;
        }

        $others = $this->others($owner);
        $others->where('participantable_type', MorphClassResolver::decode($type))->where('participantable_id', $id);

        return $others->with('participantable')->first()?->getRelation('participantable');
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

            ContactListMember::query()->create($values);
            $this->assertRoom($list);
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
        $members = $list->members()->with('peer')->orderBy('id')->get()
            ->filter(fn (ContactListMember $member): bool => $member->peer !== null)->values();

        // Usernames are searched and can live in a relation: one query for each kind of account.
        foreach ($members->pluck('peer')->groupBy(fn (Model $peer): string => $peer::class) as $class => $peers) {
            if (method_exists($class, 'wirechatIdentityRelations')) {
                (new EloquentCollection($peers->all()))->loadMissing($class::wirechatIdentityRelations());
            }
        }

        return $members;
    }

    /** @return EloquentCollection<int, ContactList> The owner's lists this person is in. */
    public function containing(Model $owner, Model $peer): EloquentCollection
    {
        return ContactList::query()->ownedBy($owner)
            ->whereHas('members', fn (Builder $members) => MorphPairs::one($members, $peer, 'peer'))
            ->get();
    }

    /**
     * Leaves the chat list with what these lists hold: the private chats of
     * their people, and the chats put in by themselves.
     *
     * @param  list<int>  $lists  ids of the owner's lists
     */
    public function filter(Builder $conversations, array $lists): Builder
    {
        $participants = Wirechat::participantModelTable();
        $members = (new ContactListMember)->getTable();
        $conversation = Wirechat::conversationModel();

        return $conversations->where(fn (Builder $held) => $held
            ->whereIn($conversation->getQualifiedKeyName(), ContactListChat::query()->whereIn('contact_list_id', $lists)->select('conversation_id'))
            ->orWhere(fn (Builder $private) => $private
                ->where($conversation->qualifyColumn('type'), ConversationType::PRIVATE)
                ->whereExists(fn ($query) => $query
                    ->from($participants)
                    ->join($members, fn ($join) => $join
                        ->on($members.'.peer_type', '=', $participants.'.participantable_type')
                        ->on($members.'.peer_id', '=', $participants.'.participantable_id'))
                    ->whereColumn($participants.'.conversation_id', $conversation->getQualifiedKeyName())
                    ->whereIn($members.'.contact_list_id', $lists))));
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

        $username = ltrim(mb_substr($search, 0, 100), '@');

        return $this->people($others->whereHas('participantable', fn (Builder $accounts) => $accounts->where(function (Builder $either) use ($matching, $username): void {
            $matching->apply($either);
            $account = $either->getModel();

            if ($username !== '' && method_exists($account, 'applyWirechatUsernameSearch')) {
                $account->applyWirechatUsernameSearch($either, $username);
            }
        })));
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
