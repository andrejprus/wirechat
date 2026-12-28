<?php

namespace Wirechat\Wirechat\Livewire\Chat\Group\Join;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Locked;
use PDOException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Wirechat\Wirechat\Enums\JoinRequestStatus;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Livewire\Chat\Group\Info;
use Wirechat\Wirechat\Livewire\Concerns\AnnouncesMemberCount;
use Wirechat\Wirechat\Livewire\Concerns\BoundsPageSize;
use Wirechat\Wirechat\Livewire\Concerns\HasPanel;
use Wirechat\Wirechat\Livewire\Concerns\ModalComponent;
use Wirechat\Wirechat\Livewire\Concerns\ReauthorizesDialog;
use Wirechat\Wirechat\Livewire\Concerns\ReceivesLiveUpdates;
use Wirechat\Wirechat\Livewire\Concerns\RefusesLockedChat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\Services\AgeRestrictions;
use Wirechat\Wirechat\Services\CountryRestrictions;
use Wirechat\Wirechat\Support\Access;
use Wirechat\Wirechat\Support\Enums\ToastType;
use Wirechat\Wirechat\Support\LiveUpdates;
use Wirechat\Wirechat\Support\WriteTransaction;

class Requests extends ModalComponent
{
    use AnnouncesMemberCount;
    use BoundsPageSize;
    use HasPanel;
    use ReauthorizesDialog;
    use ReceivesLiveUpdates;
    use RefusesLockedChat;

    #[Locked]
    public Conversation $conversation;

    #[Locked]
    public int $visibleRequestCount = 5;

    #[Locked]
    public array $loadedRequestIds = [];

    #[Locked]
    public bool $hasMoreRequests = false;

    #[Locked]
    public $group;

    protected ?Participant $authParticipant = null;

    protected int $perPageStep = 5;

    protected int $bulkActionChunkSize = 100;

    #[\Override]
    public static function modalAttributes(): array
    {
        return [
            'closeOnEscape' => true,
            'closeOnEscapeIsForceful' => false,
            'destroyOnClose' => true,
        ];
    }

    public function mount(): void
    {
        $this->initializePanel($this->panel);
        $this->visibleRequestCount = $this->boundedPageSize('visibleRequestCount');
        $this->loadedRequestIds = [];

        abort_unless($this->panel()->hasGroupInvitations(), 404);

        abort_unless(auth()->check(), 401);
        abort_unless(auth()->user()->belongsToConversation($this->conversation), 403);
        abort_if($this->conversation->isPrivate(), 403, __('wirechat::errors.groups_only'));

        $this->conversation = $this->conversation->load('group.cover');
        $this->group = $this->conversation->group;
        $this->authParticipant = $this->conversation->participant(auth()->user());

        abort_unless(Access::group(auth()->user(), 'manageJoinRequests', $this->group, $this->authParticipant), 403, __('wirechat::errors.admins_manage_requests'));
        self::refuseLockedChat($this->conversation);

        $this->syncLoadedRequests();
    }

    public function approve(int $requestId): void
    {
        $reviewedBy = $this->authorizeAdmin();
        $request = $this->pendingRequestsQuery()->findOrFail($requestId);
        $restrictions = app(CountryRestrictions::class);

        // The request stays, so that it can be approved if the list or the country changes.
        if ($request->requester instanceof Model && ! $request->requester->belongsToConversation($this->conversation)
            && ! $restrictions->admits($this->conversation->group, $request->requester)) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $restrictions->refusal($request->requester));

            return;
        }

        $ages = app(AgeRestrictions::class);

        if ($request->requester instanceof Model && ! $request->requester->belongsToConversation($this->conversation)
            && ! $ages->admits($this->conversation->group, $request->requester)) {
            $this->dispatch('wirechat-toast', type: ToastType::Error->value, message: $ages->refusal($request->requester));

            return;
        }

        $this->reviewRequest($request, $reviewedBy);

        $this->syncLoadedRequests();
        $this->refreshSurfaces();
        if ($request->requester instanceof Model) {
            $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat.group.join.requests.messages.approved_success'));
        } else {
            $this->dispatch('wirechat-toast', type: ToastType::Warning->value, message: __('wirechat::chat.group.join.requests.messages.dismissed_success'));
        }
    }

    public function dismiss(int $requestId): void
    {
        $reviewedBy = $this->authorizeAdmin();
        $request = $this->pendingRequestsQuery()->findOrFail($requestId);

        WriteTransaction::run($this->conversation, function () use ($request, $reviewedBy): void {
            $pending = $this->lockPendingRequest($request->getKey());

            if ($request->requester instanceof Model) {
                $this->group->dismissPendingJoinRequest($request->requester, $reviewedBy);
            } else {
                $pending->dismiss($reviewedBy);
            }
        });

        $this->syncLoadedRequests();
        $this->refreshSurfaces();
        $this->dispatch('wirechat-toast', type: ToastType::Success->value, message: __('wirechat::chat.group.join.requests.messages.dismissed_success'));
    }

    public function approveAll(): void
    {
        $reviewedBy = $this->authorizeAdmin();
        $approvedCount = 0;
        $dismissedCount = 0;
        $refusedCount = 0;

        $this->group->pendingJoinRequests()
            ->with(['requester', 'invite'])
            ->orderBy('id')
            ->chunkById($this->bulkActionChunkSize, function ($requests) use (&$approvedCount, &$dismissedCount, &$refusedCount, $reviewedBy) {
                foreach ($requests as $request) {
                    // A full group or a dead link leaves that request pending.
                    try {
                        $this->reviewRequest($request, $reviewedBy);
                        if ($request->requester instanceof Model) {
                            $approvedCount++;
                        } else {
                            $dismissedCount++;
                        }
                    } catch (HttpException) {
                        $refusedCount++;
                    } catch (PDOException $exception) {
                        // A locked database leaves this request pending and does not stop the others.
                        throw_unless($this->causedByConcurrencyError($exception), $exception);
                        report($exception);
                        $refusedCount++;
                    }
                }
            });

        $this->syncLoadedRequests();
        $this->refreshSurfaces();

        $messages = [];

        if ($approvedCount > 0) {
            $messages[] = trans_choice('wirechat::chat.group.join.requests.messages.approved_all_success', $approvedCount, ['count' => $approvedCount]);
        }

        if ($dismissedCount > 0) {
            $messages[] = trans_choice('wirechat::chat.group.join.requests.messages.dismissed_all_success', $dismissedCount, ['count' => $dismissedCount]);
        }

        if ($refusedCount > 0) {
            $messages[] = __('wirechat::chat.group.join.requests.messages.not_approved', ['count' => $refusedCount]);
        }

        if ($messages !== []) {
            $this->dispatch(
                'wirechat-toast',
                type: ($refusedCount > 0 || $dismissedCount > 0 ? ToastType::Warning : ToastType::Success)->value,
                message: implode(' ', $messages),
            );
        }
    }

    public function dismissAll(): void
    {
        $reviewedBy = $this->authorizeAdmin();
        // Only rows that are still pending change, and only those are counted.
        $dismissedCount = WriteTransaction::run($this->conversation, function () use ($reviewedBy): int {
            $requesters = $this->group->pendingJoinRequests()->get(['id', 'requester_type', 'requester_id']);

            $count = $this->group->pendingJoinRequests()->update([
                'status' => JoinRequestStatus::DISMISSED,
                'reviewed_by_id' => $reviewedBy->getKey(),
                'reviewed_by_type' => $reviewedBy->getMorphClass(),
                'reviewed_at' => now(),
            ]);

            // A bulk update fires no model events.
            foreach ($requesters as $request) {
                app(LiveUpdates::class)->joinRequest($request, $this->conversation->getKey(), (string) $request->requester_type, $request->requester_id);
            }

            return $count;
        });

        $this->syncLoadedRequests();
        $this->refreshSurfaces();

        if ($dismissedCount > 0) {
            $this->dispatch(
                'wirechat-toast',
                type: ToastType::Success->value,
                message: trans_choice('wirechat::chat.group.join.requests.messages.dismissed_all_success', $dismissedCount, ['count' => $dismissedCount]),
            );
        }
    }

    public function loadMore(): void
    {
        $this->visibleRequestCount += $this->perPageStep;
        $this->syncLoadedRequests();
    }

    public function render()
    {
        $requests = empty($this->loadedRequestIds)
            ? collect()
            : $this->pendingRequestsQuery()
                ->whereKey($this->loadedRequestIds)
                ->get();

        $pendingRequestsCount = $this->group->pendingJoinRequests()->count();

        $restrictions = app(CountryRestrictions::class);

        $ages = app(AgeRestrictions::class);

        if ($this->group->minimumAge() !== null) {
            $ages->preload($requests->map->requester);
        }

        $refusals = [];
        foreach ($requests as $request) {
            if (! $request->requester instanceof Model) {
                continue;
            }

            if (! $restrictions->admits($this->group, $request->requester)) {
                $refusals[$request->getKey()] = __('wirechat::countries.member_label');
            } elseif (! $ages->admits($this->group, $request->requester)) {
                $refusals[$request->getKey()] = __('wirechat::age.member_label');
            }
        }

        return view('wirechat::livewire.chat.group.join.requests', [
            'refusals' => $refusals,
            'requests' => $requests,
            'hasMoreRequests' => $this->hasMoreRequests,
            'pendingRequestsCount' => $pendingRequestsCount,
        ]);
    }

    protected function pendingRequestsQuery()
    {
        return $this->group->pendingJoinRequests()
            ->with(['requester', 'invite'])
            ->latest()
            ->orderByDesc('id');
    }

    protected function authorizeAdmin(): Model|Authenticatable
    {
        $reviewedBy = auth()->user();

        abort_unless(Access::group($reviewedBy, 'manageJoinRequests', $this->conversation->group), 403, __('wirechat::errors.admins_manage_requests'));

        return $reviewedBy;
    }

    protected function reviewRequest($request, Model|Authenticatable $reviewedBy): void
    {
        $requester = $request->requester;

        WriteTransaction::run($this->conversation, function () use ($request, $requester, $reviewedBy): void {
            $pending = $this->lockPendingRequest($request->getKey());

            if (! $requester instanceof Model) {
                $pending->dismiss($reviewedBy);

                return;
            }

            $this->conversation->unsetRelation('participants');

            if ($requester->belongsToConversation($this->conversation)) {
                $this->group->acceptPendingJoinRequest($requester, $reviewedBy);

                return;
            }

            // A request made through a link dies with the link.
            if ($pending->invite_id !== null) {
                $invite = $this->group->inviteLinks()->whereKey($pending->invite_id)->useWritePdo()->first();

                abort_unless((bool) $invite?->isActive(), 410, __('wirechat::chat.group.join.requests.messages.invite_inactive'));
            }

            $this->conversation->join($requester, $reviewedBy);
        });
    }

    /** Aborts when the request was approved or dismissed in the meantime. */
    protected function lockPendingRequest(int|string $requestId): JoinRequest
    {
        /** @var JoinRequest|null $pending */
        $pending = $this->group->pendingJoinRequests()->whereKey($requestId)->useWritePdo()->first();

        abort_if(! $pending, 404);

        return $pending;
    }

    protected function refreshSurfaces(): void
    {
        $this->dispatch('refreshGroupInfo')->to(Info::class);
        // Broadcasts skip this tab, so the header under the dialog is told here.
        $this->announceMemberCount($this->conversation);
        [$pendingCount, $latestRequestId] = $this->group->pendingJoinRequestSummary();

        $this->dispatch(
            'wirechat-join-requests-banner-updated',
            conversationId: $this->conversation->id,
            count: $pendingCount,
            summary: trans_choice('wirechat::chat.group.join.requests.labels.summary', $pendingCount, ['count' => $pendingCount]),
            latestRequestId: $latestRequestId,
            panel: $this->panel,
            viewer: $this->wirechatViewer,
        );
    }

    protected function syncLoadedRequests(): void
    {
        // Eloquent pluck hydrates a model for each cast ID. A host model
        // or query override may rely on that cast or an afterQuery hook.
        $plainIds = static::class === self::class && Wirechat::joinRequestModelClass() === JoinRequest::class;
        if ($this->loadedRequestIds !== []) {
            $current = $this->group->pendingJoinRequests()->whereKey($this->loadedRequestIds);
            $this->loadedRequestIds = ($plainIds ? $current->toBase() : $current)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        // Refill gaps after a review. The extra id answers hasMoreRequests
        // without hydrating a requester or issuing a separate existence check.
        $missing = max(0, $this->visibleRequestCount - count($this->loadedRequestIds));
        $next = $this->pendingRequestsQuery()
            ->when($this->loadedRequestIds !== [], fn ($query) => $query->whereNotIn('id', $this->loadedRequestIds))
            ->limit($missing + 1);
        $ids = ($plainIds ? $next->toBase() : $next)->pluck('id');

        $this->hasMoreRequests = $ids->count() > $missing;
        $this->loadedRequestIds = [...$this->loadedRequestIds, ...$ids->take($missing)->map(fn ($id) => (int) $id)->all()];
    }

    #[\Override]
    protected function authorizeDialog(): void
    {
        self::authorizeDialogAccess($this->panel(), ['conversation' => $this->conversation]);
        abort_unless($this->group?->is($this->conversation->group), 404);
    }

    #[\Override]
    public static function authorizeDialogAccess(Panel $panel, array $arguments): void
    {
        abort_unless($panel->hasGroupInvitations(), 404);
        abort_unless(Access::group(auth()->user(), 'manageJoinRequests', $arguments['conversation']->group), 403, __('wirechat::errors.admins_manage_requests'));
        self::refuseLockedChat($arguments['conversation']);
    }

    protected function liveScopes(): array
    {
        // 'members': a demotion closes the dialog at once.
        return ['conversation' => ['join-requests', 'members']];
    }

    /** The newest requests come first, so the visible ones are chosen again. */
    protected function applyLiveState(array $scopes): void
    {
        $this->loadedRequestIds = [];
        $this->syncLoadedRequests();
    }
}
