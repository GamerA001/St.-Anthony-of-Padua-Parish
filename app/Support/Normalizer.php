<?php

namespace App\Support;

use Illuminate\Support\Str;

final class Normalizer
{
    /**
     * trim + lowercase. Gamit sa user lookup.
    */
    public static function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }

    /**
     * normalizeEmail + gmail dots at +tag removal. Gamit sa rate-limit keys lang.
    */
    public static function providerNormalize(string $email): string
    {
        $email = self::normalizeEmail($email);
        
        if (! str_contains($email, '@'))
        {
            return $email;
        }

        [$local, $domain] = explode('@', $email, 2);

        // +tag removal (lahat ng domain)
        $local = explode('+', $local, 2)[0];

        // gmail: tanggalin ang dots at pag-isahin ang googlemail.com
        if ($domain === 'gmail.com' || $domain === 'googlemail.com')
        {
            $local = str_replace('.', '', $local);
            $domain = 'gmail.com';
        }

        return $local.'@'.$domain;
    }

    public static function emailHash(string $email): string
    {
        return hash_hmac('sha256', self::providerNormalize($email), (string) config('app.key'));
    }
}
