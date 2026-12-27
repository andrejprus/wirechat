<?php

namespace App\View\Composers;

use Illuminate\Mail\TextMessage;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class AuthMail
{
    public function compose(View $view): void
    {
        $data = $view->getData();
        $message = $data['message'] ?? null;
        if ($message instanceof TextMessage) {
            $view->with('plainText', true);

            return;
        }

        // The mailer embeds each PNG once. A browser preview has no MIME message.
        $art = dirname(__DIR__, 3).'/public/brand/mail/';
        $image = static fn (string $file): string => $message?->embed($art.$file)
            ?? 'data:image/png;base64,'.base64_encode(File::get($art.$file));

        $view->with([
            'plainText' => false,
            'mark' => $image('mark.png'),
            'picture' => $image($data['verification'] ? 'verify.png' : 'reset.png'),
            'clock' => $image('time.png'),
            'linkHelp' => __(
                "If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\ninto your web browser:",
                ['actionText' => $data['actionText']],
            ),
        ]);
    }
}
