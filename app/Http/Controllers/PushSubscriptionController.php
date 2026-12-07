<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PushSubscription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Bật/tắt Web Push cho thiết bị hiện tại. Dùng chung cho nhân viên (auth) và khách (portal). */
class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'endpoint' => ['required', 'string', 'url', 'starts_with:https://', 'max:2000', function (string $attribute, mixed $value, \Closure $fail) {
                if (! PushSubscription::isAllowedEndpoint((string) $value)) {
                    $fail('Trình duyệt này chưa được hỗ trợ nhận thông báo.');
                }
            }],
            'keys.p256dh' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if (! PushSubscription::isValidPublicKey((string) $value)) {
                    $fail('Khóa thông báo không hợp lệ.');
                }
            }],
            'keys.auth' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if (! PushSubscription::isValidAuthToken((string) $value)) {
                    $fail('Khóa thông báo không hợp lệ.');
                }
            }],
            'contentEncoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
        ]);

        $owner = $this->owner($request);
        $hash = PushSubscription::hashEndpoint($data['endpoint']);

        // Cùng endpoint đăng ký lại (đổi tài khoản trên cùng máy) → chuyển chủ sở hữu.
        PushSubscription::query()->updateOrCreate(['endpoint_hash' => $hash], [
            'subscriber_type' => $owner->getMorphClass(),
            'subscriber_id' => $owner->getKey(),
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255) ?: null,
        ]);

        PushSubscription::pruneOldest($owner);
        $devices = PushSubscription::rememberDevice($request, $hash);

        return response()->json(['ok' => true], 201)
            ->withCookie(cookie()->forever(PushSubscription::DEVICE_COOKIE, $devices));
    }

    public function destroy(Request $request): Response
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        $owner = $this->owner($request);

        PushSubscription::query()
            ->where('endpoint_hash', PushSubscription::hashEndpoint($data['endpoint']))
            ->where('subscriber_type', $owner->getMorphClass())
            ->where('subscriber_id', $owner->getKey())
            ->delete();

        return response()->noContent();
    }

    private function owner(Request $request): Model
    {
        $customer = $request->attributes->get('portalCustomer');
        if ($request->routeIs('portal.*') && $customer instanceof Customer) {
            return $customer;
        }

        $user = $request->user();
        abort_unless($user !== null, 401);

        return $user;
    }
}
