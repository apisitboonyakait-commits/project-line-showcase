<?php

namespace App\Http\Controllers\Line;

use App\Http\Controllers\Controller;
use App\Services\Line\LineWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function __construct(private readonly LineWebhookService $webhookService) {}

    /**
     * รับ Event จาก LINE Messaging API (ผ่าน Middleware VerifyLineSignature แล้ว)
     */
    public function handle(Request $request): JsonResponse
    {
        $events = $request->input('events', []);

        if (is_array($events) && $events !== []) {
            $this->webhookService->handleEvents($events);
        }

        return response()->json(['ok' => true]);
    }
}
