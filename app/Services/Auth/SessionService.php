<?php

namespace App\Services\Auth;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use JsonException;

class SessionService
{
    public function wipeUserSessions (int $user_id, ?string $except_session_id=null): void
    {
        $query = DB::table('sessions')->where('user_id', $user_id);

        if ($except_session_id !== null)
        {
            $query->where('id', '!=', $except_session_id);
        }

        $query->delete();
    }

    /**
     * I-encrypt ang array at ilagay sa session. Ang `expires_at` ay ise-save bilang
     * integer timestamp (kung Carbon ang ipinasa, kino-convert).
     */
    public function putEncrypted (string $key, array $data): void
    {
        if (($data['expires_at' ?? null]) instanceof CarbonInterface)
        {
            $data['expires_at'] = $data['expires_at']->getTimestamp();
        }

        session()->put($key, Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)));
    }

    /**
     * null kapag missing, hindi ma-decrypt, walang expires_at, o expires_at <= now().
     */
    public function getEncrypted (string $key): ?array
    {
        $payload = session()->get($key);

        if (! is_string($payload) || $payload === '')
        {
            return null;
        }

        try
        {
            $data = json_decode(Crypt::decryptString($payload), true, 512, JSON_THROW_ON_ERROR);
        }
        catch (DecryptException|JsonException)
        {
            return null;
        }

        if (! is_array($data) || ! isset($data['expires_at']) || ! is_numeric($data['expires_at']))
        {
            return null;
        }

        if ((int) $data['expires_at'] <= now()->getTimestamp())
        {
            return null;
        }

        return $data;
    }
}
