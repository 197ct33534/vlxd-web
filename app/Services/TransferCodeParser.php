<?php

namespace App\Services;

use App\Models\Project;

/**
 * Đọc mã chuyển khoản "VLXD CT{id}" từ giao dịch ngân hàng.
 * Ngân hàng hay bỏ dấu cách, đổi chữ hoa/thường, thêm gạch nối → chuẩn hóa trước khi khớp.
 */
class TransferCodeParser
{
    public function projectId(?string $paymentCode, ?string $description): ?int
    {
        foreach ([$paymentCode, $description] as $text) {
            $id = $this->firstExistingProjectId($text);
            if ($id !== null) {
                return $id;
            }
        }

        return null;
    }

    private function firstExistingProjectId(?string $text): ?int
    {
        if (blank($text)) {
            return null;
        }

        // Chỉ bỏ ký tự phân cách TRONG tiền tố "VLXD CT"; không xóa khoảng trắng sau số,
        // để "VLXD CT1 2tr" không thành CT12 (ghi nhầm sang công trình khác).
        // (?!\d): "CT1" không được khớp phần đầu của "CT12".
        if (! preg_match_all('/VLXD[^A-Z0-9]*CT[^A-Z0-9]*(\d+)(?!\d)/', strtoupper($text), $matches)) {
            return null;
        }

        foreach ($matches[1] as $id) {
            if (Project::query()->whereKey((int) $id)->exists()) {
                return (int) $id;
            }
        }

        return null;
    }
}
