<?php

namespace Wirechat\Wirechat\Tests\Performance\Phase07;

use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Queries\MessageHistory;
use Wirechat\Wirechat\Queries\UnreadMessages;
use Wirechat\Wirechat\Tests\Performance\Schema\Fixture;

/** Deterministic SQLite profiles, generated 5,000 IDs at a time. No host files, accounts or credentials. */
final readonly class Profiles
{
    /** users = dialogs, messages = 10 * dialogs, actions = dialogs, attachments and reactions as specified. */
    public const array SIZES = [
        'XS' => [10, 10, 0],
        'SMALL' => [100, 50, 0],
        'MEDIUM' => [1000, 500, 500],
        'LARGE' => [10000, 5000, 10000],
        'XL' => [20000, 10000, 50000],
        'XXL' => [100000, 50000, 500000],
    ];

    private Connection $db;

    public function __construct(private Experiment $run)
    {
        $this->db = $run->db;
        Fixture::check($this->db->getDriverName() === 'sqlite' && $this->db->getDatabaseName() === ':memory:', 'Expected isolated SQLite');
        $this->db->getSchemaBuilder()->create('users', fn (Blueprint $t) => $t->id());
    }

    private function seed(string $name, int $count, string $projection, array $bindings = []): void
    {
        $table = $this->db->getQueryGrammar()->wrapTable($name);
        $source = str_contains($projection, ' from n') ? '' : ' from n';
        for ($i = 1; $i <= $count; $i += 5000) {
            $this->db->statement("with recursive n(i) as (select ? union all select i+1 from n where i < ?)
                insert into {$table} {$projection}{$source}", [$i, min($i + 4999, $count), ...$bindings]);
        }
        Fixture::check($this->db->table($name)->count() === $count, 'Unexpected row count for '.$name);
    }

    public function mixed(string $profile): void
    {
        [$n, $attachments, $reactions] = self::SIZES[$profile];
        $participating = min(1000, $n - 1);
        $this->seed('users', $n, '(id) select i');
        $this->seed(Wirechat::conversationModelTable(), $n, "(id, type, created_at, updated_at, meta)
            select i, 'private', datetime(1735689600+i/2,'unixepoch'), datetime(1767225600+i/2,'unixepoch'), json_object('origin',i)");
        $this->seed(Wirechat::participantModelTable(), $n * 2, "(id,conversation_id,participantable_id,participantable_type,role,conversation_read_at)
            select i,(i+1)/2,case when i%2=0 then (i/2)%(?-1)+2 when (i+1)/2 <= ? then 1 else ((i+1)/2+1)%(?-1)+2 end, ?,
              'participant', case when i%7=0 then null else datetime(1767225598+(i+1)/4,'unixepoch') end", [$n, $participating, $n, User::class]);
        $this->seed(Wirechat::messageModelTable(), 10 * $n, "(id,conversation_id,participant_id,reply_id,body,created_at,updated_at,meta)
            select i,1+(i-1)/10,1+2*((i-1)/10)+(i%3!=0),case when i%10=0 then i-1 end,'synthetic text '||i,
            datetime(1767225596+(1+(i-1)/10)/2+((i-1)%10)/2,'unixepoch'),datetime(1767225600+(1+(i-1)/10)/2,'unixepoch'),
            case when i%100=0 then json_object('sample', i) end");
        $this->seed(Wirechat::actionModelTable(), $n, "(id,actionable_id,actionable_type,actor_id,actor_type,type)
            select i,10*i,?,2*i-1,?,case when i%4=0 then 'archive' else 'delete' end", [Message::class, Participant::class]);
        $this->seed(Wirechat::attachmentModelTable(), $attachments, "(id,attachable_id,attachable_type,file_name,file_path,original_name,url,mime_type,meta)
            select i,10*i-1,?,'sample','fixture-'||i,'file','/fixture/'||i,'image/png',json_object('width',640,'height',480)", [Message::class]);
        $this->seed(Wirechat::messageReactionModelTable(), $reactions, "(id,message_id,participant_id,emoji)
            select i,2*i,1+2*((2*i-1)/10),case when i%4=0 then '❤️' else '🤝' end");
        $this->seed(Wirechat::settingModelTable(), $n, "(id,owner_id,owner_type,data) select i,i,?,json_object('mute',i%2)", [User::class]);
        $this->seed(Wirechat::messageRequestModelTable(), intdiv($n, 5), "(id,conversation_id,recipient_id,recipient_type,sender_id,sender_type,status,created_at)
            select i,i*5,case when i%2=0 then p.a else p.b end,?,case when i%2=0 then p.b else p.a end,?,
            case when i%7=0 then 'accepted' else 'pending' end,datetime(1767225600+i,'unixepoch')
            from (select i,case when i*5<=? then 1 else (i*5+1)%(?-1)+2 end a, (i*5)%(?-1)+2 b from n) p", [User::class, User::class, $participating, $n, $n]);
    }

    public function mixedReads(): array
    {
        $reader = $this->run->viewer(1);
        $peer = (new User)->newFromBuilder(['id' => 7]);
        $request = fn () => Wirechat::messageRequestModelClass()::query();
        $requests = $request()->pending()->whereRecipient($reader)->whereHas('conversation');
        $query = [
            'list' => Workload::dialogs($reader),
            'last_page' => Conversation::query()->whereBetween('id', [1, 10])->withLastMessageId()->orderBy('id'),
            'history' => Conversation::findOrFail(1)->messages()->latest()->orderByDesc('id')->limit(50),
            'member' => Participant::query()->where('conversation_id', 1)->whereParticipantable($reader)->limit(1),
            'membership' => Participant::query()->whereParticipantable($reader)->orderBy('conversation_id')->select('conversation_id'),
            'marker' => Participant::query()->where('conversation_id', 1)->whereParticipantable($reader)->limit(1)->select('conversation_read_at'),
            'unread' => Conversation::query()->whereKey(1)->withUnreadCountFor($reader)->withUnreadExistsFor($reader),
            'unread_total' => (new UnreadMessages($reader))->forAggregate()->selectRaw('count(*) as aggregate'),
            'attachment' => Wirechat::attachmentModelClass()::query()->where('attachable_type', Message::class)->whereIn('attachable_id', [9, 19, 29, 39])->orderBy('id'),
            'reaction' => Wirechat::messageReactionModelClass()::query()->where('message_id', 2)->where('participant_id', 1),
            'reaction_group' => Wirechat::messageReactionModelClass()::query()->where('message_id', 2)->groupBy('emoji')->selectRaw('emoji, count(*) as aggregate'),
            'owner' => Wirechat::settingModelClass()::query()->where('owner_type', User::class)->where('owner_id', 1),
            'request_recipient' => (clone $requests)->latest('created_at')->latest('id'),
            'request_sender' => $request()->pending()->whereSender($reader)->whereHas('conversation')->latest('created_at')->latest('id'),
            'request_pair' => $request()->whereInvolvesPair($reader, $peer)->orderBy('id'),
            'request_last' => Conversation::query()->whereIn('id', (clone $requests)->select('conversation_id'))->withLastMessageId()->orderBy('id'),
            'request_total' => $request()->whereHas('conversation')->where(fn ($q) => $q
                ->where(fn ($inner) => $inner->whereRecipient($reader)->pending())
                ->orWhere(fn ($inner) => $inner->whereSender($reader)->pending()))->selectRaw('count(*) as aggregate'),
        ];

        return $query;
    }

    public function history(int $n): void
    {
        $this->seed('users', 5, '(id) select i');
        $this->seed(Wirechat::conversationModelTable(), 1, "(id,type,created_at,updated_at) select i,'group',datetime(1700000000,'unixepoch'),datetime(1800000000,'unixepoch')");
        $this->seed(Wirechat::groupModelTable(), 1, "(id,conversation_id,name) select i,1,'Group'");
        $this->seed(Wirechat::participantModelTable(), 5, "(id,conversation_id,participantable_id,participantable_type,role,exited_at)
            select i,1,i,?,case when i=1 then 'owner' else 'participant' end,case when i=5 then datetime(1800000000,'unixepoch') end", [User::class]);
        $this->seed(Wirechat::messageModelTable(), $n, "(id,conversation_id,participant_id,reply_id,body,created_at,updated_at) select i,1,
            case when i<=3 then 3 when i%3=0 then 1 else 2 end,
            case when i%10=0 then i-1 end, 'sample '||i,datetime(1700000000+(i-1)/4,'unixepoch'),datetime(1700000000+(i-1)/4,'unixepoch')");
        $this->seed(Wirechat::messageReactionModelTable(), intdiv($n, 5), "(id,message_id,participant_id,emoji) select i,5*i,case when i%2=0 then 2 else 4 end,'❤️'");
        $this->seed(Wirechat::actionModelTable(), intdiv($n, 10), "(id,actionable_id,actionable_type,actor_id,actor_type,type)
            select i,?+1-i,?,1,?,'delete'", [$n, Message::class, Participant::class]);
    }

    public function historyReads(int $n): array
    {
        $this->run->viewer(1);
        $chat = Conversation::findOrFail(1);
        $history = new MessageHistory($chat);
        $mid = intdiv($n, 2) + 2;
        $cursor = gmdate('Y-m-d H:i:s', 1700000000 + intdiv($mid - 1, 4));
        $reads = [
            'latest_10' => $chat->messages()->latest()->orderByDesc('id')->limit(10),
            'latest_50' => $chat->messages()->latest()->orderByDesc('id')->limit(50),
            'before' => $history->before($cursor, $mid)->latest()->orderByDesc('id')->limit(20),
            'after' => $history->after($cursor, $mid)->oldest()->orderBy('id')->limit(20),
            'after_inclusive' => $history->after($cursor, $mid, true)->oldest()->orderBy('id')->limit(20),
            'oldest' => $chat->messages()->oldest()->orderBy('id')->limit(1),
            'last_visible' => Conversation::query()->whereKey(1)->withLastMessageId(),
            'jump' => $chat->messages()->whereKey($mid),
            'reply' => $chat->messages()->where('reply_id', 9),
        ];
        Fixture::check((clone $reads['before'])->pluck('id')->all() === range($mid - 1, $mid - 20), 'Incorrect older window');
        Fixture::check((clone $reads['after'])->pluck('id')->all() === range($mid + 1, $mid + 20), 'Incorrect newer window');
        Fixture::check((clone $reads['after_inclusive'])->pluck('id')->all() === range($mid, $mid + 19), 'Incorrect inclusive window');
        Fixture::check((clone $reads['last_visible'])->firstOrFail()->getAttribute('wirechat_last_message_id') === $n - intdiv($n, 10), 'Visibility mismatch');

        return $reads;
    }
}
