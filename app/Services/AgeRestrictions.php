<?php

namespace Wirechat\Wirechat\Services;

use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelRegistry;

/**
 * Who may take part in a group with a minimum age. The limit holds for members
 * too, not only for newcomers, and the age is worked out when it is asked.
 * Bound as scoped: the limited groups are read once per request or job.
 */
class AgeRestrictions
{
    /** The limits a group can have. */
    public const array AGES = [13, 16, 18, 21];

    /** @var array<int|string, int>|null conversation id => minimum age */
    private ?array $limited = null;

    /**
     * A group belongs to no panel, so a request without a current one (an
     * administrator's page, a job, the console) still has to be checked.
     */
    private function panel(): ?Panel
    {
        $registry = app(PanelRegistry::class);

        foreach ([$registry->getCurrent(), ...array_values($registry->all())] as $panel) {
            if ($panel?->hasAgeRestrictions()) {
                return $panel;
            }
        }

        return null;
    }

    public function enabled(): bool
    {
        return $this->panel() !== null;
    }

    /** The limit a select or a caller chose: null for none, and 422 for anything that is not offered. */
    public function choice(mixed $value): ?int
    {
        if ($value === '' || $value === null) {
            return null;
        }

        abort_unless(is_numeric($value) && in_array((int) $value, self::AGES, true), 422);

        return (int) $value;
    }

    /** Full years on a day. Someone born on 29 February has a birthday on 1 March in other years. */
    public static function years(DateTimeInterface $born, DateTimeInterface $on): int
    {
        return (int) $on->format('Y') - (int) $born->format('Y') - ($on->format('md') < $born->format('md') ? 1 : 0);
    }

    public function ageOf(Model|Authenticatable $participant): ?int
    {
        $born = $this->panel()?->participantBirthDate($participant);

        return $born === null ? null : self::years($born, now());
    }

    public function allows(?int $minimum, Model|Authenticatable $participant): bool
    {
        if ($minimum === null || ! $this->enabled()) {
            return true;
        }

        $age = $this->ageOf($participant);

        return $age !== null && $age >= $minimum;
    }

    public function admits(?Group $group, Model|Authenticatable $participant): bool
    {
        return $group === null || $this->allows($group->minimumAge(), $participant);
    }

    /** Whether the age limit of this conversation shuts the participant out. */
    public function locks(Conversation $conversation, Model|Authenticatable $participant): bool
    {
        $minimum = $this->limited()[$conversation->getKey()] ?? null;

        return $minimum !== null && ! $this->allows($minimum, $participant);
    }

    /** @return list<int|string> the conversations to leave out of what the participant is shown */
    public function lockedConversations(Model|Authenticatable $participant): array
    {
        $limited = $this->limited();

        if ($limited === []) {
            return [];
        }

        $age = $this->ageOf($participant);

        return array_keys(array_filter($limited, fn (int $minimum): bool => $age === null || $age < $minimum));
    }

    /** Loads what the birth date is read from, for a list of participants. */
    public function preload(iterable $participants): void
    {
        $relations = $this->panel()?->birthDateRelations() ?? [];
        $models = collect($participants)->filter(fn (mixed $participant): bool => $participant instanceof Model);

        if ($relations !== [] && $models->isNotEmpty()) {
            $models->groupBy(fn (Model $model): string => $model::class)
                ->each(fn ($same) => (new Collection($same->all()))->loadMissing($relations));
        }
    }

    /**
     * Why someone cannot enter. Others never learn how old a person is, or
     * whether the age or something missing is the reason.
     */
    public function refusal(Model|Authenticatable $participant): string
    {
        $viewer = auth()->user();

        if ($viewer instanceof Model && $participant instanceof Model && $viewer->is($participant)) {
            return __('wirechat::age.'.($this->ageOf($participant) === null ? 'own_unset' : 'own_refused'));
        }

        return __('wirechat::age.member_refused', [
            'member' => data_get($participant, 'wirechat_name', __('wirechat::chat.labels.user')),
        ]);
    }

    public function ensureAdmits(?Group $group, Model|Authenticatable $participant): void
    {
        abort_unless($this->admits($group, $participant), 403, $this->refusal($participant));
    }

    /** Why the author of a limit cannot set it, or null: they have to meet it themselves. */
    public function problemForAuthor(?int $minimum, Model|Authenticatable $author): ?string
    {
        if ($this->allows($minimum, $author)) {
            return null;
        }

        return __('wirechat::age.'.($this->ageOf($author) === null ? 'creator_unset' : 'creator_young'));
    }

    public function forget(): void
    {
        $this->limited = null;
    }

    /** @return array<int|string, int> */
    private function limited(): array
    {
        if (! $this->enabled()) {
            return [];
        }

        return $this->limited ??= Wirechat::groupModelClass()::query()->withoutGlobalScopes()
            ->whereNotNull('minimum_age')->toBase()->pluck('minimum_age', 'conversation_id')
            ->map(fn (mixed $age): int => (int) $age)->all();
    }
}
