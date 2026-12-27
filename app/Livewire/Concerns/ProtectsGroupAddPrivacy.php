<?php

namespace Wirechat\Wirechat\Livewire\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Wirechat\Wirechat\Enums\ConversationType;
use Wirechat\Wirechat\Enums\PrivacySetting;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Services\Privacy;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\MorphPairs;

trait ProtectsGroupAddPrivacy
{
    /** @var array<string, bool> */
    protected array $groupContacts = [];

    /** @var array<string, bool> */
    protected array $groupAddSettings = [];

    /**
     * @return Collection<int, Model>
     */
    protected function groupAddableSearchResultModels(): Collection
    {
        if (blank($this->search)) {
            return collect();
        }

        $models = $this->panelSearchModels();

        $this->loadGroupAddSettings($models);

        $models = $models
            ->filter(fn (Model $model): bool => $this->allowsGroupAdds($model))
            ->values();

        $this->loadGroupContacts($models);

        return $models;
    }

    protected function resolveGroupAddableSearchResult($id, string $class): ?Model
    {
        $model = $this->resolvePanelSearchResult($id, $class);

        if ($model && $this->needsContactBeforeGroupAdd($model)) {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: $this->groupContactsOnlyMessage($model));

            return null;
        }

        if ($model) {
            $this->authorizeCanBeAddedToGroups($model);
        }

        return $model;
    }

    protected function authorizeCanBeAddedToGroups(Model $model): void
    {
        abort_unless(
            $this->canBeAddedToGroups($model),
            403,
            __('wirechat::chat.group.add_members.messages.group_add_privacy_denied', [
                'member' => data_get($model, 'wirechat_name', __('wirechat::chat.labels.user')),
            ])
        );
    }

    protected function canBeAddedToGroups(Model $model): bool
    {
        return $this->allowsGroupAdds($model) && ! $this->needsContactBeforeGroupAdd($model);
    }

    protected function allowsGroupAdds(Model $model): bool
    {
        if (app(Privacy::class)->enabled()) {
            $this->loadGroupAddSettings(collect([$model]));
        }

        // Settings are read from the database, so look each user up once per request.
        return $this->groupAddSettings[$this->groupContactKey($model->getMorphClass(), $model->getKey())]
            ??= Wirechat::settings($model)->groups_can_add_me;
    }

    /**
     * @param  Collection<int, Model>  $models
     */
    protected function loadGroupAddSettings(Collection $models): void
    {
        $privacy = app(Privacy::class);
        $viewer = auth()->user();

        // Blocks, "my contacts" and exceptions, where a panel offers them.
        if ($privacy->enabled() && $viewer instanceof Model) {
            $unknown = $models->reject(fn (Model $model): bool => isset($this->groupAddSettings[$this->groupContactKey($model->getMorphClass(), $model->getKey())]));

            if ($unknown->isNotEmpty()) {
                $this->groupAddSettings += $privacy->allowedAmong($unknown->values(), $viewer, PrivacySetting::GROUPS);
            }

            return;
        }

        foreach (Wirechat::settingsManager()->forMany($models) as $key => $settings) {
            $this->groupAddSettings[$key] = $settings->groups_can_add_me;
        }
    }

    /** Recheck a locked selection on submission, after Livewire restores its models. */
    private function loadSelectionPrivacy(): void
    {
        $members = collect($this->selectedMembers)->filter(fn ($member) => $member instanceof Model);
        foreach ($members->chunk(250) as $batch) {
            $this->loadGroupAddSettings($batch);
            $this->loadGroupContacts($batch);
        }
    }

    /**
     * With message requests on, only people the user already shares a private
     * chat with can be added. Everyone else joins through an invite link.
     */
    protected function needsContactBeforeGroupAdd(Model $model): bool
    {
        // The user's own privacy setting is reported first.
        if (! $this->panel()->hasMessageRequests() || $model->is(auth()->user()) || ! $this->allowsGroupAdds($model)) {
            return false;
        }

        $this->loadGroupContacts(collect([$model]));

        return ! $this->groupContacts[$this->groupContactKey($model->getMorphClass(), $model->getKey())];
    }

    protected function groupContactsOnlyMessage(Model $model): string
    {
        $key = $this->panel()->hasGroupInvitations() ? 'group_add_contacts_only_invite' : 'group_add_contacts_only';

        return __('wirechat::chat.group.add_members.messages.'.$key, [
            'member' => data_get($model, 'wirechat_name', __('wirechat::chat.labels.user')),
        ]);
    }

    /**
     * Looks up all given users at once. A pending request is not a contact,
     * because its recipient is not a participant yet.
     *
     * @param  Collection<int, Model>  $models
     */
    protected function loadGroupContacts(Collection $models): void
    {
        if (! $this->panel()->hasMessageRequests()) {
            return;
        }

        $unknown = $models->reject(
            fn (Model $model): bool => isset($this->groupContacts[$this->groupContactKey($model->getMorphClass(), $model->getKey())])
        );

        if ($unknown->isEmpty()) {
            return;
        }

        foreach ($unknown as $model) {
            $this->groupContacts[$this->groupContactKey($model->getMorphClass(), $model->getKey())] = false;
        }

        $participants = Wirechat::participantModelClass();
        $conversation = Wirechat::conversationModel();

        $shared = $conversation->newQueryWithoutScopes()
            ->where('type', ConversationType::PRIVATE)
            ->whereIn($conversation->getKeyName(), $participants::withoutGlobalScopes()
                ->whereParticipantable(auth()->user())
                ->select('conversation_id'))
            ->select($conversation->getKeyName());

        $contacts = $participants::withoutGlobalScopes()->whereIn('conversation_id', $shared);
        MorphPairs::constrain($contacts, $unknown, 'participantable');

        $query = $participants === Participant::class ? $contacts->toBase() : $contacts;
        $query->get(['participantable_type', 'participantable_id'])
            ->each(function ($participant): void {
                $this->groupContacts[$this->groupContactKey($participant->participantable_type, $participant->participantable_id)] = true;
            });
    }

    private function groupContactKey(string $type, int|string $id): string
    {
        return $type.'|'.$id;
    }
}
