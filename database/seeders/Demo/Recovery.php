<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Models\User;
use App\Services\Account\ProfileDetails;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Wirechat\Wirechat\Support\WriteTransaction;

/**
 * An interrupted transaction needs only its checkpoint. An externally missing
 * leaf needs stronger proof: the original ID, the unchanged inputs and either
 * an identical persisted digest or a verified episode for fresh encryption.
 */
final readonly class Recovery
{
    private const array ORDER = ['profile', 'setting', 'message', 'attachment', 'reaction'];

    public function __construct(private Manifest $m, private SocialGraph $graph, private MediaLibrary $media) {}

    /** Never synthesize lost tokens, ownership, participants, moderation or review decisions. */
    public function plan(array $absent): void
    {
        foreach ($absent as $kind => $count) {
            $missing = $this->m->missing($kind);
            if (in_array($kind, ['profile', 'setting'], true)) {
                continue;
            }
            if (in_array($kind, self::ORDER, true)) {
                $missing->where('fixture', 'not like', 'story/%');
            }
            if ($row = $missing->first()) {
                Dataset::ensure(false, "Missing {$kind} #{$row->record_id} at {$row->fixture}. Rebuilding this record requires --refresh.");
            }
        }
        if (isset($absent['message'])) {
            $state = json_decode($this->m->checkpoints()->where('step', 'visibility')->value('result') ?? '[]', true, flags: JSON_THROW_ON_ERROR);
            $protected = array_filter([$state['deleted_parent'] ?? null, $state['deleted_for_me'] ?? null, ...($state['kept'] ?? [])]);
            $missing = $this->m->missing('message')->where(function ($query) use ($protected, $state): void {
                $query->whereIn('record_id', $protected);
                foreach (array_filter($state['timers'] ?? []) as $key => $period) {
                    $query->orWhere('fixture', 'like', "story/{$key}/%");
                }
            })->first();
            if ($missing) {
                Dataset::ensure(false, "Missing protected message #{$missing->record_id} at {$missing->fixture}. Never replay timed or removed content. Use --refresh.");
            }
        }
    }

    public function run(array $absent): int
    {
        $m = $this->m;
        $messages = null;
        $chats = [];
        $restored = 0;
        foreach (self::ORDER as $kind) {
            $remaining = $absent[$kind] ?? 0;
            $account = $kind === 'profile' || $kind === 'setting';
            if ($remaining && ! $account && ! $messages) {
                $messages = new Messages($m, $this->graph, Accounts::load($m), $this->media);
                $chats = $this->chats();
            }
            while ($remaining > 0) {
                $clock = Carbon::getTestNow();
                try {
                    $done = WriteTransaction::run($m->models['user'], function () use ($m, $kind, $account, $messages, $chats, $remaining): int {
                        $rows = $m->missing($kind)->orderByRaw('cast(record_id as integer)')->limit(min(128, $remaining))->get();
                        Dataset::ensure($rows->isNotEmpty(), 'The dataset changed during recovery. Retry.');
                        if ($account) {
                            foreach ($rows as $row) {
                                $this->details($row);
                            }
                        } else {
                            $messages->replay($chats, $rows->all());
                        }
                        foreach ($rows as $row) {
                            $item = DB::table($m->table($kind))->where('id', $row->record_id)->first();
                            Dataset::ensure($item && ($kind === 'message' || hash_equals($row->digest, Manifest::digest($kind, $item))),
                                "Cannot reproduce {$kind} #{$row->record_id} at {$row->fixture} exactly.");
                        }

                        return $rows->count();
                    }, attempts: 1);
                } finally {
                    Carbon::setTestNow($clock);
                }
                $restored += $done;
                $remaining -= $done;
            }
        }

        return $restored;
    }

    private function details(object $row): void
    {
        $i = (int) explode('/', $row->fixture)[1];
        $id = $this->m->records('user')->where('fixture', 'person/'.$i)->value('record_id');
        $user = User::findOrFail($id);
        Carbon::setTestNow($user->email_verified_at);
        $directory = $this->graph->directory;
        $item = $row->kind === 'profile'
            ? $user->profile()->make(ProfileDetails::validate($user, $directory->people[$i]))
            : $user->wirechatSettings()->make(['data' => $directory->settings($i)->changed()]);
        $item->forceFill(['id' => $row->record_id])->saveOrFail();
    }

    /** Re-read completed relationship checkpoints in their original logical order. */
    private function chats(): array
    {
        $chats = [];
        $checkpoints = $this->m->checkpoints()->where(function ($query): void {
            $query->where('step', 'like', 'group/%')->orWhere('step', 'like', 'pairs/%')->orWhere('step', 'like', 'saved/%');
        });
        foreach ($checkpoints->cursor() as $row) {
            $result = json_decode($row->result, true, flags: JSON_THROW_ON_ERROR);
            $chats += str_starts_with($row->step, 'group/') ? [$row->step => $result] : $result;
        }
        uksort($chats, strnatcmp(...));
        $s = $this->m->spec;
        Dataset::ensure(count($chats) === $s->groups + $s->private + $s->saved, 'Incomplete conversation checkpoints.');

        return $chats;
    }
}
