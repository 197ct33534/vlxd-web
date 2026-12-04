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

        $normalized = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $text));

        // (?!\d): "VLXDCT1" không được khớp phần đầu của "VLXDCT12".
        if (! preg_match_all('/VLXDCT(\d+)(?!\d)/', $normalized, $matches)) {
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
