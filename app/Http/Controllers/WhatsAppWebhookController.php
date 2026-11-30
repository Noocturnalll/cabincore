<?php

namespace App\Http\Controllers;

use App\Services\WhatsApp\WhatsAppEvidenceProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    /**
     * Handle incoming webhook requests from WhatsApp gateway.
     */
    public function handle(Request $request, WhatsAppEvidenceProcessor $processor): JsonResponse
    {
        // Always fail-closed: webhook secret must be configured and match in constant time
        $secret = (string) config('services.whatsapp.webhook_secret', '');
        $headerSecret = (string) ($request->header('X-WhatsApp-Token') ?? $request->header('X-Hub-Signature-256') ?? '');
        if ($secret === '' || ! hash_equals($secret, $headerSecret)) {
            return response()->json(['error' => 'Unauthorized webhook token'], 401);
        }

        $payload = $request->all();

        // Support webhook verification challenges safely as plain text (no arbitrary JSON reflection)
        if ($request->has('hub_challenge')) {
            $challenge = $request->input('hub_challenge');

            return response()->json(is_scalar($challenge) ? mb_substr((string) $challenge, 0, 256) : '');
        }

        try {
            $result = $processor->process($payload);

            return response()->json([
                'status' => 'success',
                'result' => $result,
            ]);
        } catch (\Exception $e) {
            Log::error('WhatsApp Webhook Processing Exception: '.$e->getMessage(), [
                'payload_keys' => array_keys($payload),
                'ip' => $request->ip(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => config('app.debug') ? $e->getMessage() : 'Internal webhook processing error.',
            ], 500);
        }
    }
}
