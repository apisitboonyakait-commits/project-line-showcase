<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyLineSignature
{
    /**
     * ตรวจลายเซ็น X-Line-Signature ด้วย HMAC-SHA256 + hash_equals ป้องกันการยิง Webhook ปลอม
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.line.channel_secret', '');
        $signature = (string) $request->header('X-Line-Signature', '');

        if ($secret === '' || $signature === '') {
            return response()->json(['message' => 'Unauthorized signature'], 401);
        }

        $expected = base64_encode(hash_hmac('sha256', $request->getContent(), $secret, true));

        if (! hash_equals($expected, $signature)) {
            return response()->json(['message' => 'Invalid LINE signature'], 401);
        }

        return $next($request);
    }
}
