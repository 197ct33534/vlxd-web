<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BankTransferMatcher;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayPersonalWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $secret = trim((string) config('services.pay_personal.webhook_secret'));
        $timestamp = (string) $request->header('X-SePay-Timestamp');
        $signature = (string) $request->header('X-SePay-Signature');
        $body = $request->getContent();

        abort_if($secret === '', 503);
        abort_unless(preg_match('/^\d{10}$/D', $timestamp) && abs(time() - (int) $timestamp) <= 300, 401);
        abort_unless(hash_equals('sha256=' . hash_hmac('sha256', $timestamp . '.' . $body, $secret), $signature), 401);
        abort_unless($request->isJson(), 415);

        $payload = json_decode($body, true);
        abort_unless(is_array($payload), 400);

        $data = validator($payload, [
            'id' => 'required|integer|min:1',
            'transferType' => 'required|in:in,out',
            'gateway' => 'required|string|max:100',
            'transactionDate' => 'required|date_format:Y-m-d H:i:s',
            'accountNumber' => 'nullable|string|max:100',
            'transferAmount' => 'required|integer|min:1|max:999999999999',
            'referenceCode' => 'nullable|string|max:255',
            'code' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:4096',
        ])->validate();

        if ($data['transferType'] === 'in') {
            DB::table('bank_transfer_events')->insertOrIgnore([
                'provider_event_id' => $data['id'],
                'bank' => $data['gateway'],
                'transaction_at' => $data['transactionDate'],
                'account_number' => $data['accountNumber'] ?? null,
                'amount' => $data['transferAmount'],
                'reference_code' => $data['referenceCode'] ?? null,
                'payment_code' => $data['code'] ?? null,
                'description' => $data['description'] ?? null,
                'created_at' => now(),
            ]);

            $eventId = DB::table('bank_transfer_events')->where('provider_event_id', $data['id'])->value('id');

            // Đối soát lỗi không được làm SePay gửi lại mãi: giao dịch đã lưu, admin gán tay sau.
            try {
                app(BankTransferMatcher::class)->match((int) $eventId);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return response()->noContent();
    }
}
