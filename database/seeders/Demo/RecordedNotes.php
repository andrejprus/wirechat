<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

/** The speaker, the clip and its follow-up travel together. */
final class RecordedNotes
{
    public const string VIDEO = 'round-trip.mp4';

    public static function lines(string $key, int $remaining): ?array
    {
        if ($key === 'group/2' && $remaining === 4) {
            return [
                [12, 'Can I borrow your diagram for the workshop? People keep asking why a slow connection matters.'],
                [1, 'Sure. Just recorded one round trip from the laptop to the server.', 0],
                [1, null, null, self::VIDEO],
                [12, 'I like how you can follow the response all the way back.', 2],
                [5, 'Can we pause the clip just before the response comes in?'],
                [12, 'Yes, I could ask what the person at the keyboard sees at that point.', 4],
                [9, 'And what happens if they hit send again?'],
                [1, 'Great lead-in to the retry example. I’ll bring that one too.', 6],
            ];
        }
        if ($key === 'group/2' && $remaining === 3) {
            return [
                [1, 'Lukas, did you see an extra query on that last page? I can’t reproduce it with text alone.'],
                [18, null, 0, 'query.mp3'],
                [5, 'The first photo in the whole conversation or just the first one on screen?', 1],
                [18, 'The very first one we sent. The one in the quote.'],
                [1, 'Ah! My copy of that conversation has no replies.', 3],
                [9, 'Try loading the parent and its attachment together.'],
                [1, 'That was it. I can see the difference with the query log open.', 5],
                [18, 'I’ll add the photo case to the checks for tomorrow.'],
            ];
        }
        if ($key === 'group/9' && $remaining === 1) {
            return [
                [5, 'How did the little offline test go? The one with the five questions about receipts.'],
                [18, null, 0, 'offline.mp3'],
                [1, 'Which two? I’ve got a few more handwritten examples.', 1],
                [18, 'The ones with a date but no year, and a total with no currency.'],
                [9, 'Could we count “unknown” as the right answer there?', 3],
                [5, 'Yes, as long as we spell that out in the instructions.'],
                [1, 'I’ll draw up two imaginary receipts, one with the year and one without.'],
                [18, 'Perfect. Keep the amounts the same so we can compare the answers.', 6],
            ];
        }

        return null;
    }
}
