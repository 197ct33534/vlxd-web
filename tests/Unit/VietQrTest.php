<?php

use App\Support\VietQr;

/** Tách chuỗi EMVCo top-level thành [id => value], kiểm độ dài từng trường. */
function parseTlv(string $data): array
{
    $fields = [];
    $i = 0;
    while ($i < strlen($data)) {
        $id = substr($data, $i, 2);
        $len = (int) substr($data, $i + 2, 2);
        $fields[$id] = substr($data, $i + 4, $len);
        expect(strlen($fields[$id]))->toBe($len);
        $i += 4 + $len;
    }

    return $fields;
}

it('computes CRC16-CCITT-FALSE on the standard check vector', function () {
    expect(VietQr::crc16('123456789'))->toBe('29B1');
});

it('builds a dynamic VietQR payload with an amount', function () {
    $payload = VietQr::payload('970436', '0123456789', 500000, 'VLXD CT12');

    expect($payload)->toStartWith('000201010212');

    $top = parseTlv($payload);
    expect($top['00'])->toBe('01')
        ->and($top['01'])->toBe('12')
        ->and($top['53'])->toBe('704')
        ->and($top['54'])->toBe('500000')
        ->and($top['58'])->toBe('VN');

    $merchant = parseTlv($top['38']);
    expect($merchant['00'])->toBe('A000000727')
        ->and($merchant['02'])->toBe('QRIBFTTA');

    $beneficiary = parseTlv($merchant['01']);
    expect($beneficiary['00'])->toBe('970436')
        ->and($beneficiary['01'])->toBe('0123456789');

    expect(parseTlv($top['62'])['08'])->toBe('VLXD CT12');

    $body = substr($payload, 0, -4);
    expect($body)->toEndWith('6304')
        ->and(substr($payload, -4))->toBe(VietQr::crc16($body));
});

it('builds a static VietQR payload without an amount', function () {
    $payload = VietQr::payload('970418', '111222333', null, 'VLXD CT7');
    $top = parseTlv($payload);

    expect($top['01'])->toBe('11')
        ->and($top)->not->toHaveKey('54')
        ->and(substr($payload, -4))->toBe(VietQr::crc16(substr($payload, 0, -4)));
});
