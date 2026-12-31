<?php

namespace Wirechat\Wirechat\Support;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;

/**
 * An encrypter whose key serves one purpose alone, derived from the application's.
 * What is sealed for a purpose opens nowhere else, and nothing that the rest of the
 * application encrypts opens here.
 */
final class PurposeSeal
{
    public static function for(string $purpose): Encrypter
    {
        return new Encrypter(hash_hmac('sha256', 'wirechat:seal:'.$purpose, Crypt::getKey(), binary: true), 'aes-256-gcm');
    }
}
