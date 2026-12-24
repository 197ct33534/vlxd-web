<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreInfo extends Model
{
    protected $table = 'store_info';

    public const DEFAULT_THEME = 'premium';
    public const PHOTO_SLOTS = [
        'warehouse' => 'Kho vật liệu',
        'fleet' => 'Đội xe giao hàng',
        'project' => 'Công trình đã cung cấp',
    ];
    public const DEFAULT_NAME = 'Cửa hàng vật liệu xây dựng Sáu Phụng';
    public const STREET = '222 Đường Nguyễn Văn Giáp';
    public const WARD = 'Phường Bình Trưng';
    public const CITY = 'TP. Hồ Chí Minh';
    public const DEFAULT_ADDRESS = self::STREET.', '.self::WARD.', '.self::CITY;
    public const OPENS = '07:00';
    public const CLOSES = '18:00';
    public const HOURS = 'Mở cửa hằng ngày '.self::OPENS.'–'.self::CLOSES;
    public const DEFAULT_PHONE = '0909486474';
    public const DEFAULT_ZALO_URL = 'https://zalo.me/0967847582';

    protected $attributes = ['landing_theme' => self::DEFAULT_THEME];
    protected $casts = ['premium_photos' => 'array'];

    protected $fillable = [
        'landing_theme',
        'premium_brands',
        'legal_name',
        'tax_code',
        'name',
        'address',
        'phone',
        'bank_account',
        'bank_name',
        'bank_bin',
        'bank_owner',
        'note',
        'zalo_oa_id',
        'zalo_oa_url',
    ];

    /**
     * Single-row config: ensure a record exists for admin forms.
     */
    public static function getOrCreateDefault(): self
    {
        $row = self::first();
        if ($row) {
            return $row;
        }

        return self::create([
            'name' => self::DEFAULT_NAME,
            'address' => null,
            'phone' => self::DEFAULT_PHONE,
            'bank_account' => null,
            'bank_name' => null,
            'bank_owner' => null,
            'note' => null,
            'zalo_oa_id' => null,
            'zalo_oa_url' => self::DEFAULT_ZALO_URL,
        ]);
    }

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'name' => self::DEFAULT_NAME,
            'phone' => self::DEFAULT_PHONE,
            'zalo_oa_url' => self::DEFAULT_ZALO_URL,
        ]);
    }

    /** Số tài khoản chỉ còn chữ/số (shop hay gõ "0123.456.789"); dùng cho QR và đối soát. */
    public function bankAccountDigits(): ?string
    {
        $digits = preg_replace('/[^A-Za-z0-9]/', '', (string) $this->bank_account);

        return $digits === '' ? null : $digits;
    }

    /** Đủ thông tin để tạo mã VietQR: ngân hàng có trong danh sách + có số tài khoản. */
    public function qrReady(): bool
    {
        return $this->bankAccountDigits() !== null
            && filled($this->bank_bin)
            && array_key_exists($this->bank_bin, config('vietqr_banks', []));
    }

    public function storefrontAddress(): string
    {
        return trim((string) $this->address) ?: self::DEFAULT_ADDRESS;
    }

    public function mapsUrl(): string
    {
        return $this->storefrontAddress() === self::DEFAULT_ADDRESS
            ? config('site.maps_url')
            : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->storefrontAddress());
    }

    public function mapEmbedUrl(): string
    {
        // A search for the street number alone lands about 94 m from the entrance.
        $query = $this->storefrontAddress() === self::DEFAULT_ADDRESS
            ? implode(',', config('site.map_pin'))
            : $this->storefrontAddress();

        return 'https://maps.google.com/maps?q='.rawurlencode($query).'&z=18&output=embed';
    }

    public function telHref(): ?string
    {
        if (!$this->phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $this->phone);

        return $digits ? 'tel:' . $digits : null;
    }

    public function zaloHref(): ?string
    {
        if ($this->zalo_oa_url) {
            return $this->zalo_oa_url;
        }

        if (!$this->phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $this->phone);

        return $digits ? 'https://zalo.me/' . $digits : null;
    }
}
