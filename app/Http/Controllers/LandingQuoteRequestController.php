<?php

namespace App\Http\Controllers;

use App\Services\QuoteRequestService;
use App\Services\ZaloNotifier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LandingQuoteRequestController extends Controller
{
    public function store(Request $request, QuoteRequestService $quotes, ZaloNotifier $zalo): RedirectResponse
    {
        $quote = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], [
            'phone.required' => __('landing.quote_phone_required'),
            'customer_name.max' => 'Họ tên tối đa 120 ký tự.',
            'message.max' => 'Yêu cầu tối đa 1.000 ký tự.',
        ]);

        $digits = preg_replace('/\D/', '', $quote['phone']);
        if (strlen($digits) < 9 || strlen($digits) > 11) {
            return back()->withErrors(['phone' => __('landing.quote_phone_invalid')])->withInput($quote);
        }

        $quotes->verifyTurnstile($request);
        $quotes->save($quote, $digits);

        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        if ($token && $chatId) {
            $text = "<b>📞 Yêu cầu báo giá (website)</b>\n"
                .'Họ tên: '.e($quote['customer_name'] ?? '—')."\n"
                .'SĐT nhập: '.e($quote['phone'])."\n"
                ."Chuẩn hoá: <code>{$digits}</code>\n"
                .'Yêu cầu: '.e($quote['message'] ?? '—')."\n"
                .'⏰ '.now()->format('d/m/Y H:i:s')."\n"
                .'🌐 IP: '.e($request->ip());

            try {
                $response = Http::timeout(10)->asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);
                if (! $response->successful()) {
                    Log::warning('Quote saved but Telegram rejected notification', ['status' => $response->status()]);
                }
            } catch (ConnectionException) {
                Log::warning('Quote saved but Telegram was unreachable');
            }
        }

        $zalo->notifyQuote($quote, $digits);

        return back()->with('quote_request_success', true);
    }
}
