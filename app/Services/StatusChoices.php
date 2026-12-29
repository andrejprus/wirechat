<?php

namespace Wirechat\Wirechat\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Wirechat\Wirechat\Models\StatusChoice;

/** A person's own list of quick statuses. Every query is bound to the owner. */
class StatusChoices
{
    public const int RECENT = 8;

    public const int OWN = 20;

    /** @return Collection<string, Collection<int, StatusChoice>> by kind, the latest first */
    public function of(Model $owner): Collection
    {
        return $this->query($owner)->latest('updated_at')->latest('id')->get()->toBase()->groupBy('kind');
    }

    public function find(Model $owner, int $id): ?StatusChoice
    {
        return $this->query($owner)->whereIn('kind', ['own', 'recent'])->whereKey($id)->first();
    }

    /**
     * A status that was just set. One that is kept already is not listed twice,
     * and a text is recent once, with the emoji it was last set with.
     */
    public function remember(Model $owner, string $text, ?string $emoji): void
    {
        $this->dropRecent($owner, $text);
        $fingerprint = $this->fingerprint($text, $emoji);

        if ($this->query($owner, 'own')->where('fingerprint', $fingerprint)->exists()) {
            return;
        }

        $this->put($owner, 'recent', $fingerprint, $text, $emoji);
        $this->trim($owner, 'recent', self::RECENT);
    }

    /**
     * Keeps a status until its owner removes it, beyond the few recent ones.
     *
     * @throws ValidationException when the list of kept ones is full
     */
    public function keep(Model $owner, string $text, ?string $emoji): void
    {
        $fingerprint = $this->fingerprint($text, $emoji);

        // One transaction, so that requests sent together cannot pass the limit.
        DB::transaction(function () use ($owner, $fingerprint, $text, $emoji): void {
            if (! $this->query($owner, 'own')->where('fingerprint', $fingerprint)->exists() && $this->query($owner, 'own')->count() >= self::OWN) {
                throw ValidationException::withMessages(['text' => __('wirechat::status.errors.kept', ['max' => self::OWN])]);
            }

            $this->dropRecent($owner, $text);
            $this->put($owner, 'own', $fingerprint, $text, $emoji);
        });
    }

    /**
     * Keeps a status as a new entry. One that is kept already is not written over.
     *
     * @throws ValidationException when it is kept already, or the list is full
     */
    public function add(Model $owner, string $text, ?string $emoji): void
    {
        DB::transaction(function () use ($owner, $text, $emoji): void {
            $this->refuseKept($owner, $this->fingerprint($text, $emoji));
            $this->keep($owner, $text, $emoji);
        });
    }

    /**
     * Rewrites a kept status where it stands. The status in force and the recent ones stay.
     *
     * @throws ValidationException when another kept status reads the same
     */
    public function update(Model $owner, int $id, string $text, ?string $emoji): void
    {
        $fingerprint = $this->fingerprint($text, $emoji);

        DB::transaction(function () use ($owner, $id, $fingerprint, $text, $emoji): void {
            $choice = $this->query($owner, 'own')->whereKey($id)->firstOrFail();
            $this->refuseKept($owner, $fingerprint, $id);

            // The list is ordered by the time kept, which an edit does not change.
            $choice->timestamps = false;
            $choice->fill(['fingerprint' => $fingerprint, 'text' => $text, 'emoji' => $emoji])->save();
        });
    }

    public function forget(Model $owner, int $id): void
    {
        $this->query($owner)->whereIn('kind', ['own', 'recent'])->whereKey($id)->delete();
    }

    public function forgetRecent(Model $owner): void
    {
        $this->query($owner, 'recent')->delete();
    }

    /** Takes a ready status off the owner's list. */
    public function hide(Model $owner, string $preset): void
    {
        $this->put($owner, 'hidden', $preset, null, null);
    }

    public function restore(Model $owner): void
    {
        $this->query($owner, 'hidden')->delete();
    }

    /** @throws ValidationException when a kept status, other than the excepted one, reads the same */
    private function refuseKept(Model $owner, string $fingerprint, ?int $except = null): void
    {
        if ($this->query($owner, 'own')->where('fingerprint', $fingerprint)->when($except, fn (Builder $query) => $query->whereKeyNot($except))->exists()) {
            throw ValidationException::withMessages(['text' => __('wirechat::status.errors.kept_already')]);
        }
    }

    /** Forgets the lately used entries of this text, whatever their emoji. */
    private function dropRecent(Model $owner, string $text): void
    {
        // The text is encrypted, so it is compared once read.
        $ids = $this->query($owner, 'recent')->get()->where('text', $text)->modelKeys();

        if ($ids !== []) {
            $this->query($owner, 'recent')->whereKey($ids)->delete();
        }
    }

    private function put(Model $owner, string $kind, string $fingerprint, ?string $text, ?string $emoji): void
    {
        StatusChoice::query()->updateOrCreate(
            ['owner_type' => $owner->getMorphClass(), 'owner_id' => $owner->getKey(), 'kind' => $kind, 'fingerprint' => $fingerprint],
            ['text' => $text, 'emoji' => $emoji],
        )->touch();
    }

    private function trim(Model $owner, string $kind, int $keep): void
    {
        $gone = $this->query($owner, $kind)->latest('updated_at')->latest('id')->skip($keep)->take($keep)->pluck('id');

        if ($gone->isNotEmpty()) {
            $this->query($owner, $kind)->whereKey($gone->all())->delete();
        }
    }

    private function fingerprint(string $text, ?string $emoji): string
    {
        return hash_hmac('sha256', $emoji."\n".$text, (string) config('app.key'));
    }

    /** @return Builder<StatusChoice> */
    private function query(Model $owner, ?string $kind = null): Builder
    {
        return StatusChoice::query()->where('owner_type', $owner->getMorphClass())->where('owner_id', $owner->getKey())
            ->when($kind, fn (Builder $query) => $query->where('kind', $kind));
    }
}
