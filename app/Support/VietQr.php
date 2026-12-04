<?php

namespace App\Support;

/**
 * Dựng chuỗi VietQR (chuẩn EMVCo / NAPAS 247) để app ngân hàng quét chuyển khoản.
 * Không gọi dịch vụ ngoài: trình duyệt chỉ vẽ chuỗi này thành mã QR.
 */
class VietQr
{
    private const NAPAS_GUID = 'A000000727';

    private const SERVICE_ACCOUNT_TRANSFER = 'QRIBFTTA';

    public static function payload(string $bin, string $account, ?int $amount, string $addInfo): string
    {
        $beneficiary = self::tlv('00', $bin).self::tlv('01', $account);
        $merchant = self::tlv('00', self::NAPAS_GUID)
            .self::tlv('01', $beneficiary)
            .self::tlv('02', self::SERVICE_ACCOUNT_TRANSFER);

        $data = self::tlv('00', '01')
            .self::tlv('01', $amount !== null ? '12' : '11')
            .self::tlv('38', $merchant)
            .self::tlv('53', '704')
            .($amount !== null ? self::tlv('54', (string) $amount) : '')
            .self::tlv('58', 'VN')
            .self::tlv('62', self::tlv('08', $addInfo))
            .'6304';

        return $data.self::crc16($data);
    }

    /** CRC16-CCITT-FALSE (poly 0x1021, init 0xFFFF), 4 ký tự hex viết hoa. */
    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= ord($data[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    private static function tlv(string $id, string $value): string
    {
        return $id.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }
}
