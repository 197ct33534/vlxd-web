<?php

namespace App\Models;

use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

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

    public static function rememberInSession(Session $session, string $endpointHash): void
    {
        $hashes = (array) $session->get(self::SESSION_KEY, []);
        if (! in_array($endpointHash, $hashes, true)) {
            $hashes[] = $endpointHash;
        }
        $session->put(self::SESSION_KEY, $hashes);
    }

    /** Xóa các đăng ký mà phiên này đã tạo (gọi khi đăng xuất, trước khi hủy session). */
    public static function forgetSessionDevices(Session $session): void
    {
        $hashes = array_filter((array) $session->pull(self::SESSION_KEY, []), 'is_string');
        if ($hashes !== []) {
            self::query()->whereIn('endpoint_hash', $hashes)->delete();
        }
    }
}
