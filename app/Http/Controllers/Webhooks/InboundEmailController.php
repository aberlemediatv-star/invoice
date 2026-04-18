<?php

namespace App\Http\Controllers\Webhooks;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

/**
 * Stub for SendGrid/Mailgun-style inbound parse.
 */
class InboundEmailController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.inbound_email.webhook_secret');

        if (! $secret || ! hash_equals($secret, (string) $request->header('X-Webhook-Secret', ''))) {
            abort(403, 'Invalid webhook secret.');
        }

        Log::info('Inbound email webhook (stub)', [
            'from' => $request->input('from'),
            'subject' => $request->input('subject'),
        ]);

        return response()->json(['ok' => true, 'received' => true]);
    }
}
