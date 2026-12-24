<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuoteRequestService
{
    public function verifyTurnstile(Request $request): void
    {
        $siteKey = config('services.turnstile.site_key');
        $secret = config('services.turnstile.secret_key');
        if (blank($siteKey) && blank($secret)) {
            return;
        }

        $unavailable = 'Tạm thời không thể xác minh. Vui lòng thử lại hoặc liên hệ qua Zalo.';
        if (blank($siteKey) || blank($secret)) {
            throw ValidationException::withMessages(['captcha' => $unavailable]);
        }

        $token = $request->input('cf-turnstile-response');
        if (!is_string($token) || blank($token) || strlen($token) > 2048) {
            throw ValidationException::withMessages(['captcha' => 'Vui lòng hoàn tất xác minh trước khi gửi.']);
        }

        try {
            $response = Http::asForm()->connectTimeout(3)->timeout(6)->withoutRedirecting()
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['captcha' => $unavailable]);
        }

        if (!$response->successful()) {
            throw ValidationException::withMessages(['captcha' => $unavailable]);
        }

        if ($response->json('success') !== true
            || $response->json('hostname') !== $request->getHost()
            || $response->json('action') !== 'quote_request') {
            throw ValidationException::withMessages(['captcha' => 'Xác minh không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.']);
        }
    }

    public function save(array $quote, string $digits): void
    {
        // Dùng chung hạn mức cho 09…, +849… và số di động bỏ số 0 đầu.
        $phone = preg_replace('/^(?:84|0)(?=\d{9}$)/', '', $digits);
        $key = 'landing-quote:'.hash_hmac('sha256', $phone, config('app.key'));
        $message = Str::lower(Str::squish($quote['message'] ?? ''));
        $fingerprint = hash('sha256', $message);

        // Chỉ giữ dấu vết của tối đa ba yêu cầu đã lưu trong 15 phút qua.
        $saved = Cache::lock($key.':lock', 10)->get(function () use ($key, $quote, $fingerprint) {
            $now = now();
            $recent = array_filter(Cache::get($key, []), fn ($entry) => $entry['time'] > $now->timestamp - 900);
            foreach ($recent as $entry) {
                if ($entry['time'] > $now->timestamp - 300 && $entry['message'] === $fingerprint) {
                    throw ValidationException::withMessages([
                        'message' => 'Cửa hàng đã nhận yêu cầu này trong 5 phút qua. Bạn không cần gửi lại.',
                    ]);
                }
            }
            if (count($recent) >= 3) {
                throw ValidationException::withMessages([
                    'phone' => 'Số điện thoại này đã gửi 3 yêu cầu trong 15 phút qua. Vui lòng thử lại sau.',
                ]);
            }

            DB::table('quote_requests')->insert($quote + ['created_at' => $now]);
            $recent[] = ['time' => $now->timestamp, 'message' => $fingerprint];
            Cache::put($key, array_values($recent), 900);

            return true;
        });

        if (!$saved) {
            throw ValidationException::withMessages(['phone' => 'Yêu cầu cho số điện thoại này đang được xử lý.']);
        }
    }
}
