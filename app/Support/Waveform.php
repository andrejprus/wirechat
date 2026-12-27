<?php

namespace Wirechat\Wirechat\Support;

/** The bars a voice message is printed with until the browser has measured the sound. */
class Waveform
{
    /** @return list<int> heights in percent, the same for the same seed */
    public static function bars(string $seed, int $count = 40): array
    {
        $hash = hash('sha512', $seed, true);

        return array_map(static fn (int $bar): int => 20 + ord($hash[$bar % 64]) % 70, range(0, $count - 1));
    }
}
