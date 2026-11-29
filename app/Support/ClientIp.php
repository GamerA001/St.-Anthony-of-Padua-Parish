<?php

namespace App\Support;

use Illuminate\Http\Request;

final class ClientIp
{
    /**
     * Kapag galing sa loopback ang request (cloudflared), gamitin ang CF-Connecting-Ip.
     * Kung hindi, $request->ip().
     */
    public static function get(Request $request): string
    {
        $remote = (string) $request->server->get('REMOTE_ADDR', '');

        if (in_array($remote, ['127.0.0.1', '::1'], true))
        {
            $cf_ip = $request->headers->get('CF-Connecting-IP');

            if (is_string($cf_ip) && filter_var(trim($cf_ip), FILTER_VALIDATE_IP) !== false)
            {
                return trim($cf_ip);
            }
        }

        return (string) $request->ip();
    }
}
