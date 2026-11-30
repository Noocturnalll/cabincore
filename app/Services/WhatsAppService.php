<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Get base URL for whatsapp service.
     */
    private function getBaseUrl(): string
    {
        $url = config('services.whatsapp.url', 'http://127.0.0.1:3001');

        return rtrim(preg_replace('#/send-message/?$#', '', $url), '/');
    }

    private function client(int $timeout = 8): PendingRequest
    {
        $request = Http::timeout($timeout);
        $secret = (string) config('services.whatsapp.service_secret', '');
        if ($secret !== '') {
            $request = $request->withHeaders(['X-WA-Service-Secret' => $secret]);
        }

        return $request;
    }

    /**
     * Check if WhatsApp service is running and ready.
     *
     * @return array{ready: bool, message: string, qr_data_uri: ?string}
     */
    public function getStatus(): array
    {
        try {
            $response = $this->client(5)->get($this->getBaseUrl().'/status');
            if ($response->successful()) {
                $qrUri = $response->json('qr_data_uri');
                $safeQrUri = is_string($qrUri) && str_starts_with($qrUri, 'data:image/svg+xml;base64,') ? $qrUri : null;

                return [
                    'ready' => (bool) $response->json('ready'),
                    'qr_data_uri' => $safeQrUri,
                    'message' => (string) $response->json('message'),
                ];
            }

            return ['ready' => false, 'qr_data_uri' => null, 'message' => 'Layanan WhatsApp tidak merespons (HTTP '.$response->status().')'];
        } catch (\Exception $e) {
            Log::warning('WhatsApp getStatus connection error: '.$e->getMessage());

            return ['ready' => false, 'qr_data_uri' => null, 'message' => 'Layanan WhatsApp sedang offline.'];
        }
    }

    /**
     * Request WhatsApp service to restart client for re-pairing.
     *
     * @return array{success: bool, message: string}
     */
    public function restart(): array
    {
        try {
            $response = $this->client(6)->post($this->getBaseUrl().'/restart');
            if ($response->successful()) {
                return ['success' => true, 'message' => 'Client WhatsApp di-restart, silakan tunggu QR code.'];
            }

            return ['success' => false, 'message' => 'Gagal restart service (HTTP '.$response->status().')'];
        } catch (\Exception $e) {
            Log::warning('WhatsApp restart connection error: '.$e->getMessage());

            return ['success' => false, 'message' => 'Gagal terhubung ke layanan WhatsApp.'];
        }
    }

    /**
     * Fetch list of WhatsApp groups joined by the bot.
     *
     * @return array<int, array{id: string, name: string}>
     */
    public function getGroups(): array
    {
        try {
            $response = $this->client(8)->get($this->getBaseUrl().'/groups');
            if ($response->successful()) {
                return $response->json('groups') ?? [];
            }

            Log::warning('WhatsApp getGroups response error: '.$response->body());

            return [];
        } catch (\Exception $e) {
            Log::warning('WhatsApp getGroups connection error: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Send a WhatsApp message to a specific number or group JID.
     *
     * @param  string  $number  Phone number or group JID (e.g. '120363029182391238@g.us')
     * @param  string  $message  The message content
     * @return bool True if successful, false otherwise
     */
    public function sendMessage(string $number, string $message): bool
    {
        try {
            $url = $this->getBaseUrl().'/send-message';

            $response = $this->client(12)->post($url, [
                'number' => $number,
                'message' => $message,
            ]);

            if ($response->successful()) {
                Log::info("WhatsApp message sent to {$number}");

                return true;
            }

            Log::error('WhatsApp API Error: '.$response->body());

            return false;
        } catch (\Exception $e) {
            Log::error('WhatsApp Connection Error: '.$e->getMessage());

            return false;
        }
    }
}
