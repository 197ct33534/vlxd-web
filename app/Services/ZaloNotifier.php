<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZaloNotifier
{
    public function notifyQuote(array $quote, string $digits): void
    {
        $token = config('zalo.bot_token');
        $chatId = config('zalo.quote_chat_id');
        if (! $token || ! $chatId) {
            return;
        }

        $text = "📞 Yêu cầu báo giá (website)\n"
            .'Họ tên: '.($quote['customer_name'] ?? '—')."\n"
            ."SĐT: {$digits}\n"
            .'Yêu cầu: '.($quote['message'] ?? '—')."\n"
            .'⏰ '.now()->format('d/m/Y H:i:s');

        try {
            $response = Http::connectTimeout(2)->timeout(5)
                ->post("https://bot-api.zaloplatforms.com/bot{$token}/sendMessage", [
                    'chat_id' => (string) $chatId,
                    'text' => $text,
                ]);
            if (! $response->successful() || $response->json('ok') !== true) {
                Log::warning('Quote saved but Zalo rejected notification', [
                    'status' => $response->status(),
                    'error_code' => $response->json('error_code'),
                ]);
            }
        } catch (\Illuminate\Http\Client\ConnectionException) {
            Log::warning('Quote saved but Zalo was unreachable');
        }
    }

    public function notifyOrderStatus(Order $order, string $event): bool
    {
        $token = config('zalo.oa_access_token');
        $templateId = config('zalo.zns_templates.' . $event);

        $payload = [
            'event' => $event,
            'order_code' => $order->code,
            'status' => $order->status,
            'customer_phone' => $order->customer?->phone,
            'template_id' => $templateId,
        ];

        if (!$token || !$templateId) {
            Log::info('ZaloNotifier skipped (missing config)', $payload);
            return false;
        }

        try {
            $response = Http::withToken($token)
                ->timeout(8)
                ->post(config('zalo.zns_endpoint'), [
                    'phone' => preg_replace('/\D+/', '', (string) $order->customer?->phone),
                    'template_id' => $templateId,
                    'template_data' => [
                        'order_code' => $order->code,
                        'status' => $order->statusLabel(),
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('ZaloNotifier failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('ZaloNotifier exception', ['message' => $e->getMessage()]);
            return false;
        }
    }
}
