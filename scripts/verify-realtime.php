<?php

/*
 * End-to-end check of realtime updates at https://wirechat.test (Reverb must run).
 *
 * A reader subscribes over the public wss:// address, a sender sends and deletes
 * a message through the real chat component, and the events have to arrive.
 *
 *   php scripts/verify-realtime.php              full check, removes its message
 *   php scripts/verify-realtime.php send "text"  send as the sender and keep it
 *   php scripts/verify-realtime.php delete <id>  the sender deletes that message
 *
 * Accounts, by default the seeded ones: WIRECHAT_CHECK_EMAIL (reader),
 * WIRECHAT_CHECK_PEER_EMAIL (sender), WIRECHAT_CHECK_OUTSIDER_EMAIL (in no chat
 * with them) and WIRECHAT_CHECK_PASSWORD (all three).
 */

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Wirechat\Wirechat\Events\MessageCreated;
use Wirechat\Wirechat\Events\MessageDeleted;
use Wirechat\Wirechat\Events\NotifyParticipant;
use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Helpers\MorphClassResolver;

const BASE = 'https://wirechat.test';
const HOST = 'wirechat.test';
const PANEL = 'test';

$projectRoot = dirname(__DIR__);

require $projectRoot.'/vendor/autoload.php';

$ca = getenv('WIRECHAT_CA') ?: getenv('HOME').'/Library/Application Support/envkit/certs/ca.crt';
$ca = is_file($ca) ? $ca : null;

function check(bool $ok, string $label): void
{
    if (! $ok) {
        throw new RuntimeException("FAILED: {$label}");
    }

    echo "ok  {$label}\n";
}

/** One visitor of the site, with its own cookie jar. */
final class Visitor
{
    private readonly CurlHandle $curl;

    public string $csrf = '';

    public function __construct(?string $ca)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_COOKIEFILE => '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 30,
            // PHP builds whose curl uses c-ares do not read the system resolver for .test names.
            CURLOPT_RESOLVE => [HOST.':443:127.0.0.1'],
        ] + ($ca ? [CURLOPT_CAINFO => $ca] : []));
    }

    /** @return array{int, string} */
    public function request(string $url, ?string $body = null, array $headers = []): array
    {
        curl_setopt($this->curl, CURLOPT_URL, $url);
        curl_setopt($this->curl, CURLOPT_HTTPHEADER, $headers);

        if ($body === null) {
            curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        } else {
            curl_setopt($this->curl, CURLOPT_POSTFIELDS, $body);
        }

        $response = curl_exec($this->curl);

        if ($response === false) {
            throw new RuntimeException("FAILED: {$url}: ".curl_error($this->curl));
        }

        return [curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE), $response];
    }

    public function signIn(string $email): static
    {
        [, $form] = $this->request(BASE.'/login');
        preg_match('/name="_token" value="([^"]+)"/', $form, $token);
        [$status, $html] = $this->request(BASE.'/login', http_build_query([
            '_token' => $token[1] ?? '',
            'email' => $email,
            'password' => getenv('WIRECHAT_CHECK_PASSWORD') ?: 'password',
        ]));
        check($status === 200 && str_contains($html, 'wirechat.chats'), "signed in as {$email}");

        return $this;
    }

    /** Opens a chat page and returns what a Livewire request from it needs. */
    public function openChat(int $conversationId): array
    {
        [$status, $html] = $this->request(BASE.'/'.PANEL.'/'.$conversationId);

        if ($status !== 200
            || ! preg_match('/<meta name="csrf-token" content="([^"]+)"/', $html, $csrf)
            || ! preg_match('/data-update-uri="([^"]+)"/', $html, $uri)) {
            throw new RuntimeException("FAILED: chat page {$conversationId} answered {$status}");
        }

        $this->csrf = $csrf[1];
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $snapshots);

        foreach ($snapshots[1] as $encoded) {
            $snapshot = html_entity_decode($encoded, ENT_QUOTES);

            if (json_decode($snapshot, true)['memo']['name'] === 'wirechat.chat') {
                return ['uri' => $uri[1], 'snapshot' => $snapshot];
            }
        }

        throw new RuntimeException('FAILED: no wirechat.chat component on the page');
    }

    /** Calls a method of the chat component; returns the page state after it. */
    public function call(array $chat, string $method, array $params = [], array $updates = []): array
    {
        [$status, $response] = $this->request($chat['uri'], json_encode([
            '_token' => $this->csrf,
            'components' => [[
                'snapshot' => $chat['snapshot'],
                'updates' => (object) $updates,
                'calls' => [['path' => '', 'method' => $method, 'params' => $params]],
            ]],
        ]), ['Content-Type: application/json', 'X-Livewire: 1', 'X-CSRF-TOKEN: '.$this->csrf]);

        if ($status !== 200) {
            throw new RuntimeException("FAILED: {$method} answered {$status}");
        }

        $chat['snapshot'] = json_decode($response, true)['components'][0]['snapshot'];

        return $chat;
    }

    /** @return array{int, string} */
    public function authorizeChannel(string $socketId, string $channel): array
    {
        return $this->request(
            BASE.'/broadcasting/auth',
            http_build_query(['socket_id' => $socketId, 'channel_name' => $channel]),
            ['Accept: application/json', 'X-CSRF-TOKEN: '.$this->csrf],
        );
    }
}

/** Just enough of a WebSocket client to speak the Pusher protocol with Reverb. */
final class PusherSocket
{
    /** @var resource */
    private $stream;

    private string $buffer = '';

    public string $socketId;

    public function __construct(?string $ca)
    {
        $context = stream_context_create(['ssl' => ['peer_name' => HOST] + ($ca ? ['cafile' => $ca] : [])]);
        $this->stream = stream_socket_client('ssl://'.HOST.':443', $errno, $error, 10, STREAM_CLIENT_CONNECT, $context)
            ?: throw new RuntimeException("FAILED: cannot connect: {$error}");
        stream_set_timeout($this->stream, 10);

        fwrite($this->stream, implode("\r\n", [
            'GET /app/'.config('broadcasting.connections.reverb.key').'?protocol=7 HTTP/1.1',
            'Host: '.HOST,
            'Origin: '.BASE,
            'Connection: Upgrade',
            'Upgrade: websocket',
            'Sec-WebSocket-Version: 13',
            'Sec-WebSocket-Key: '.base64_encode(random_bytes(16)),
        ])."\r\n\r\n");

        $status = fgets($this->stream);

        if (! str_contains((string) $status, ' 101 ')) {
            throw new RuntimeException('FAILED: no WebSocket upgrade ('.trim((string) $status).'). Is Reverb running?');
        }

        while (($line = fgets($this->stream)) !== false && $line !== "\r\n");

        $this->socketId = $this->waitFor('pusher:connection_established')['data']['socket_id'];
    }

    public function send(string $event, array $data): void
    {
        $this->write(0x1, json_encode(['event' => $event, 'data' => $data]));
    }

    /** @return array{event: string, channel: ?string, data: array} */
    public function waitFor(string $event, ?string $channel = null, int $seconds = 10): array
    {
        $deadline = time() + $seconds;

        while (time() < $deadline) {
            [$opcode, $payload] = $this->read();

            if ($opcode === 0x9) {
                $this->write(0xA, $payload);

                continue;
            }

            $message = json_decode($payload, true);

            if (($message['event'] ?? null) === 'pusher:ping') {
                $this->send('pusher:pong', []);
            }

            if (($message['event'] ?? null) === $event && ($channel === null || ($message['channel'] ?? null) === $channel)) {
                $data = $message['data'] ?? [];

                return [
                    'event' => $event,
                    'channel' => $message['channel'] ?? null,
                    'data' => is_string($data) ? json_decode($data, true) : $data,
                ];
            }
        }

        throw new RuntimeException("FAILED: no {$event} within {$seconds}s");
    }

    private function write(int $opcode, string $payload): void
    {
        $length = strlen($payload);
        $mask = random_bytes(4);
        $header = chr(0x80 | $opcode).($length < 126 ? chr(0x80 | $length) : chr(0x80 | 126).pack('n', $length));

        fwrite($this->stream, $header.$mask.($payload ^ str_pad('', $length, $mask)));
    }

    /** @return array{int, string} opcode and payload of the next (unfragmented) frame */
    private function read(): array
    {
        $head = $this->bytes(2);
        $length = ord($head[1]) & 0x7F;

        if ($length === 126) {
            $length = unpack('n', $this->bytes(2))[1];
        } elseif ($length === 127) {
            $length = unpack('J', $this->bytes(8))[1];
        }

        return [ord($head[0]) & 0x0F, $this->bytes($length)];
    }

    private function bytes(int $length): string
    {
        while (strlen($this->buffer) < $length) {
            $chunk = fread($this->stream, 8192);

            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('FAILED: nothing received from the socket');
            }

            $this->buffer .= $chunk;
        }

        $bytes = substr($this->buffer, 0, $length);
        $this->buffer = substr($this->buffer, $length);

        return $bytes;
    }
}

$status = 0;
$sent = null;
$command = $argv[1] ?? 'check';

try {
    // Booted only to look up the accounts and to encrypt message ids like the page does.
    // Inside the try: a boot error must end in a non-zero exit code.
    $app = require $projectRoot.'/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    $reader = User::where('email', getenv('WIRECHAT_CHECK_EMAIL') ?: 'alice@example.test')->firstOrFail();
    $peer = User::where('email', getenv('WIRECHAT_CHECK_PEER_EMAIL') ?: 'bob@example.test')->firstOrFail();
    $conversationId = $peer->createConversationWith($reader)->getKey();

    $sender = (new Visitor($ca))->signIn($peer->email);
    $chat = $sender->openChat($conversationId);

    if ($command === 'delete') {
        $sender->call($chat, 'deleteForEveryone', [encrypt((int) $argv[2])]);
        check(Wirechat::messageModelClass()::find((int) $argv[2]) === null, "deleted message {$argv[2]}");
        exit(0);
    }

    $body = $command === 'send' ? $argv[2] : 'Realtime check '.bin2hex(random_bytes(4));

    if ($command === 'send') {
        $sender->call($chat, 'sendMessage', updates: ['body' => $body]);
        echo Wirechat::messageModelClass()::where('body', $body)->latest('id')->firstOrFail()->getKey()."\n";
        exit(0);
    }

    $listener = (new Visitor($ca))->signIn($reader->email);
    $listener->openChat($conversationId);
    $socket = new PusherSocket($ca);

    $conversationChannel = 'private-'.PANEL.'.conversation.'.$conversationId;
    $participantChannel = 'private-'.PANEL.'.participant.'.MorphClassResolver::encode($reader->getMorphClass()).'.'.$reader->getKey();

    foreach ([$conversationChannel, $participantChannel] as $channel) {
        [$code, $response] = $listener->authorizeChannel($socket->socketId, $channel);
        check($code === 200, "the reader may join {$channel}");
        $socket->send('pusher:subscribe', ['channel' => $channel] + json_decode($response, true));
        $socket->waitFor('pusher_internal:subscription_succeeded', $channel);
    }

    // Rejections: a non-participant, another user's channel, a visitor without a session.
    $guest = (new Visitor($ca))->signIn(getenv('WIRECHAT_CHECK_OUTSIDER_EMAIL') ?: 'carol@example.test');
    [, $html] = $guest->request(BASE.'/'.PANEL);
    preg_match('/<meta name="csrf-token" content="([^"]+)"/', $html, $csrf);
    $guest->csrf = $csrf[1] ?? '';

    [$code] = $guest->authorizeChannel($socket->socketId, $conversationChannel);
    check($code === 403, "a non-participant is refused the conversation channel ({$code})");
    [$code] = $sender->authorizeChannel($socket->socketId, $participantChannel);
    check($code === 403, "the sender is refused the reader's participant channel ({$code})");
    [$code, $response] = (new Visitor($ca))->authorizeChannel($socket->socketId, $conversationChannel);
    check(! str_contains($response, '"auth"'), "a visitor without a session gets no signature ({$code})");

    $intruder = new PusherSocket($ca);
    $intruder->send('pusher:subscribe', ['channel' => $conversationChannel, 'auth' => config('broadcasting.connections.reverb.key').':'.str_repeat('0', 64)]);
    $error = $intruder->waitFor('pusher:error');
    check(true, 'Reverb rejects a forged signature: '.($error['data']['message'] ?? 'error'));

    $chat = $sender->call($chat, 'sendMessage', updates: ['body' => $body]);
    $sent = Wirechat::messageModelClass()::where('body', $body)->latest('id')->firstOrFail();

    $created = $socket->waitFor(MessageCreated::class, $conversationChannel);
    check($created['data']['message']['id'] == $sent->getKey(), "MessageCreated arrived (message {$sent->getKey()})");

    $notified = $socket->waitFor(NotifyParticipant::class, $participantChannel);
    check($notified['data']['message']['body'] === $body, 'NotifyParticipant arrived with the text (chat list update)');

    $sender->call($chat, 'deleteForEveryone', [encrypt($sent->getKey())]);
    $deleted = $socket->waitFor(MessageDeleted::class, $conversationChannel);
    check($deleted['data']['message']['id'] == $sent->getKey(), 'MessageDeleted arrived');

    echo "Realtime broadcasting verified\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage()."\n");
    $status = 1;
} finally {
    // Never leave the check's own message behind.
    if ($command === 'check' && $sent) {
        Wirechat::messageModelClass()::whereKey($sent->getKey())->first()?->forceDelete();
    }
}

exit($status);
