<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;

/**
 * Một trình duyệt/thiết bị đã bật thông báo, thuộc về User (nhân viên, tài xế) hoặc Customer (portal).
 *
 * @property int $id
 * @property string $subscriber_type
 * @property int $subscriber_id
 * @property string $endpoint
 * @property string $endpoint_hash
 * @property string $public_key
 * @property string $auth_token
 * @property string $content_encoding
 */
class PushSubscription extends Model
{
    /** Session giữ hash endpoint mà phiên này đã đăng ký, để đăng xuất thì tắt thông báo của máy này. */
    public const SESSION_KEY = 'push_endpoint_hashes';

    /** Cookie dài hạn (mã hóa) giữ hash endpoint của máy, vì session có thể đã được remember-me tạo lại. */
    public const DEVICE_COOKIE = 'push_devices';

    /** Số máy tối đa mỗi tài khoản; bật thêm thì máy cũ nhất bị bỏ. */
    public const MAX_PER_SUBSCRIBER = 5;

    /** Push service của các trình duyệt lớn. Server chỉ gửi tới các host này (chặn SSRF). */
    private const PUSH_HOSTS = ['fcm.googleapis.com', 'web.push.apple.com'];

    private const PUSH_HOST_SUFFIXES = ['.push.apple.com', '.push.services.mozilla.com', '.notify.windows.com'];

    protected $fillable = [
        'subscriber_type', 'subscriber_id', 'endpoint', 'endpoint_hash',
        'public_key', 'auth_token', 'content_encoding', 'user_agent', 'last_used_at',
    ];

    protected $hidden = ['auth_token', 'public_key'];

    protected $casts = ['last_used_at' => 'datetime'];

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    public function subscriber(): MorphTo
    {
        return $this->morphTo();
    }

    public static function isAllowedEndpoint(string $endpoint): bool
    {
        $parts = parse_url($endpoint);
        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || ! in_array($parts['port'] ?? 443, [443], true)) {
            return false;
        }

        $host = strtolower($parts['host']);
        if (in_array($host, self::PUSH_HOSTS, true)) {
            return true;
        }
        foreach (self::PUSH_HOST_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                return true;
            }
        }

        return false;
    }

    /** p256dh: khóa công khai P-256 uncompressed (65 byte, bắt đầu 0x04), base64url. */
    public static function isValidPublicKey(string $key): bool
    {
        $bytes = self::base64UrlDecode($key);

        return $bytes !== null && strlen($bytes) === 65 && $bytes[0] === "\x04";
    }

    /** auth: bí mật 16 byte, base64url. */
    public static function isValidAuthToken(string $token): bool
    {
        $bytes = self::base64UrlDecode($token);

        return $bytes !== null && strlen($bytes) === 16;
    }

    private static function base64UrlDecode(string $value): ?string
    {
        if ($value === '' || ! preg_match('/^[A-Za-z0-9_\-+\/]+={0,2}$/', $value)) {
            return null;
        }
        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }

    /** Bỏ các máy cũ vượt quá MAX_PER_SUBSCRIBER của một tài khoản. */
    public static function pruneOldest(Model $owner): void
    {
        $keep = self::query()
            ->where('subscriber_type', $owner->getMorphClass())
            ->where('subscriber_id', $owner->getKey())
            ->orderByDesc('updated_at')->orderByDesc('id')
            ->limit(self::MAX_PER_SUBSCRIBER)
            ->pluck('id');

        self::query()
            ->where('subscriber_type', $owner->getMorphClass())
            ->where('subscriber_id', $owner->getKey())
            ->whereNotIn('id', $keep)
            ->delete();
    }

    /** @return list<string> hash endpoint mà trình duyệt này đã đăng ký (session + cookie máy) */
    public static function deviceHashes(Request $request): array
    {
        $fromSession = (array) $request->session()->get(self::SESSION_KEY, []);
        $fromCookie = explode(',', (string) $request->cookie(self::DEVICE_COOKIE, ''));

        return array_values(array_unique(array_filter(
            array_merge($fromSession, $fromCookie),
            fn ($hash) => is_string($hash) && preg_match('/^[a-f0-9]{64}$/', $hash) === 1,
        )));
    }

    /** Ghi nhận máy vừa bật vào session; trả về giá trị mới cho cookie máy. */
    public static function rememberDevice(Request $request, string $endpointHash): string
    {
        $hashes = array_values(array_unique([...self::deviceHashes($request), $endpointHash]));
        $request->session()->put(self::SESSION_KEY, $hashes);

        return implode(',', array_slice($hashes, -self::MAX_PER_SUBSCRIBER));
    }

    /** Đăng xuất: tắt thông báo của máy này cho đúng tài khoản đang đăng xuất. */
    public static function forgetDevicesOf(Request $request, ?Model $owner): void
    {
        $hashes = self::deviceHashes($request);
        $request->session()->forget(self::SESSION_KEY);
        if ($owner === null || $hashes === []) {
            return;
        }

        self::query()
            ->whereIn('endpoint_hash', $hashes)
            ->where('subscriber_type', $owner->getMorphClass())
            ->where('subscriber_id', $owner->getKey())
            ->delete();
    }
}
