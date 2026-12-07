<?php

namespace App\Services;

use App\Models\Payment;

/** Kết quả một lần đối soát giao dịch tiền vào (BankTransferMatcher::attempt). */
final class MatchOutcome
{
    public const LINKED = 'linked';               // vừa gắn vào công trình, đã ghi phiếu thu

    public const ALREADY_LINKED = 'already_linked'; // đã gắn từ trước (webhook gửi lại)

    public const IGNORED = 'ignored';             // admin đã bỏ qua giao dịch

    public const FOREIGN_ACCOUNT = 'foreign_account'; // tiền vào tài khoản khác tài khoản shop

    public const NO_CODE = 'no_code';             // không tìm thấy mã công trình trong nội dung

    public const AMOUNT_MISMATCH = 'amount_mismatch'; // trùng mã tham chiếu phiếu tay nhưng khác số tiền

    public const NOT_FOUND = 'not_found';         // công trình không tồn tại

    public function __construct(
        public readonly string $status,
        public readonly ?Payment $payment = null,
    ) {
    }

    public function linked(): bool
    {
        return $this->status === self::LINKED;
    }
}
