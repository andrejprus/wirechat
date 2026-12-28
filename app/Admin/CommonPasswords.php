<?php

declare(strict_types=1);

namespace App\Admin;

/** The passwords tried first by anyone guessing, those of eight characters and more. */
final class CommonPasswords
{
    private const string LIST = <<<'LIST'
        12345678 123456789 1234567890 12341234 11223344 12121212 123123123 123321123 87654321 987654321
        0987654321 11111111 00000000 22222222 55555555 66666666 77777777 88888888 99999999 123456789a
        a123456789 1234567a 12345678a a12345678 123456abc abc123456 1234qwer qwer1234 q1w2e3r4 q1w2e3r4t5
        1q2w3e4r 1q2w3e4r5t 1qaz2wsx 1qazxsw2 zaq12wsx qazwsxedc qazwsx123 qweasdzxc qwertyui qwertyuiop
        qwerty12 qwerty123 qwerty1234 qwerty12345 asdfghjk asdfghjkl asdf1234 zxcvbnm1 zxcvbnm123 abcd1234
        abc12345 abcdefgh aa123456 password password1 password12 password123 password1234 passw0rd p@ssw0rd
        p@ssword pass1234 passport iloveyou iloveyou1 sunshine sunshine1 princess princess1 football football1
        baseball baseball1 basketball superman superman1 trustno1 welcome1 welcome12 welcome123 monkey123
        dragon123 master123 letmein1 letmein123 admin123 admin1234 administrator changeme changeme123
        secret12 secret123 test1234 computer internet whatever whatever1 starwars michelle jennifer
        charlie1 liverpool chocolate butterfly corvette mercedes samsung1 pokemon1 killer123 hello123
        freedom1 google123 maverick jordan23 asshole1 fuckyou1 babygirl lovelove 1234554321 147258369
        159753456 789456123 741852963 1234512345 1111111111 0123456789 parol123 parol1234 privet123
        qwertyu1 qazxswedc marina123 natasha1 andrey123 alexander 123qweasd qwe123qwe 123qwe123
        йцукенгш йцукенгшщз пароль123 пароль12 wirechat wirechat1 wirechat123
        LIST;

    public static function has(string $password): bool
    {
        static $list = null;
        $list ??= array_flip(preg_split('/\s+/', self::LIST, flags: PREG_SPLIT_NO_EMPTY) ?: []);
        $password = mb_strtolower($password);

        // One character over and over is no better.
        return isset($list[$password]) || preg_match('/\A(.)\1*\z/us', $password) === 1;
    }
}
