<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\AcceptHeader;
use Symfony\Component\HttpFoundation\Response;
use Wirechat\Wirechat\Ui\UiRequest;

/**
 * Gzips the replies of Livewire updates and of Vue screens, which the web server sends as they are.
 *
 * Such a reply can hold a secret beside text that other people wrote, and the
 * size of compressed text tells how much of it repeats (BREACH). The session
 * token and invite tokens are therefore compressed on their own, and the length
 * of the reply is blurred by a random one.
 */
class CompressLivewireUpdates
{
    private const int MIN_BYTES = 1024;

    /** Downloads travel inside the same JSON, in Base64. */
    private const int MAX_BYTES = 4 * 1024 * 1024;

    /**
     * An invite token in its address, escaped as often as the JSON nests, or as the text of an
     * element, or alone as `inviteToken` in the answer of a Vue screen.
     */
    private const string INVITE_TOKEN = '(?<=>|invites.|invites..|invites....)[A-Za-z0-9]{22}(?![A-Za-z0-9])'
        .'|(?<="inviteToken":")[A-Za-z0-9]{16,64}(?![A-Za-z0-9])';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! ($request->routeIs('*livewire.update') || UiRequest::matches($request)) || ! $response instanceof JsonResponse
            || $response->headers->has('Content-Encoding') || ini_get('zlib.output_compression')
            || ! AcceptHeader::fromString($request->headers->get('Accept-Encoding'))->get('gzip')?->getQuality()) {
            return $response;
        }

        $content = (string) $response->getContent();

        if (strlen($content) < self::MIN_BYTES || strlen($content) > self::MAX_BYTES) {
            return $response;
        }

        $compressed = $this->gzip($content, $request->hasSession() ? (string) $request->session()->token() : '');

        if ($compressed !== null) {
            $response->setContent($compressed);
            $response->headers->set('Content-Encoding', 'gzip');
            $response->headers->remove('Content-Length');
            $response->setVary('Accept-Encoding', false);
        }

        return $response;
    }

    private function gzip(string $content, string $token): ?string
    {
        $secrets = ($token === '' ? '' : preg_quote($token, '~').'|').self::INVITE_TOKEN;
        $parts = preg_split("~({$secrets})~", $content, flags: PREG_SPLIT_DELIM_CAPTURE);
        $context = deflate_init(ZLIB_ENCODING_GZIP, ['level' => 5]);

        if ($parts === false || $context === false) {
            return null;
        }

        $compressed = '';

        // A full flush forgets what came before: nothing can refer into or out of a part.
        foreach ($parts as $index => $part) {
            $chunk = deflate_add($context, $part, $index === array_key_last($parts) ? ZLIB_FINISH : ZLIB_FULL_FLUSH);

            if ($chunk === false) {
                return null;
            }

            $compressed .= $chunk;
        }

        // The padding is a file name in the gzip header, which every reader skips.
        $compressed[3] = "\x08";

        return substr_replace($compressed, str_repeat('a', random_int(1, 100))."\0", 10, 0);
    }
}
