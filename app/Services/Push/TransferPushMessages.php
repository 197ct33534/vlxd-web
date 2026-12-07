<?php

namespace App\Services\Push;

use App\Models\BankTransferEvent;
use App\Models\Project;

/** Nội dung thông báo khi có tiền chuyển khoản về. */
class TransferPushMessages
{
    public static function receivedForCustomer(BankTransferEvent $event, Project $project): PushMessage
    {
        $debt = (int) ceil((float) $project->total_debt);
        $body = "Công trình {$project->name}: đã trừ vào công nợ."
            .($debt > 0 ? ' Còn nợ '.self::money($debt).'.' : ' Đã hết nợ.');

        return new PushMessage('Đã nhận '.self::money($event->amount), $body, route('portal.home'), 'transfer-'.$event->id);
    }

    public static function matchedForAdmins(BankTransferEvent $event, Project $project): PushMessage
    {
        $project->loadMissing('customer');

        return new PushMessage(
            'Tiền về đã tự trừ nợ: '.self::money($event->amount),
            trim(($project->customer->name ?? '').' · '.$project->name, ' ·'),
            route('admin.bank-transfers.index'),
            'transfer-'.$event->id,
        );
    }

    public static function unassignedForAdmins(BankTransferEvent $event, string $reason): PushMessage
    {
        $why = $reason === 'amount_mismatch' ? 'Khác số tiền phiếu nhập tay cùng mã tham chiếu.' : 'Không thấy mã công trình trong nội dung.';
        $description = trim((string) $event->description);

        return new PushMessage(
            'Tiền về chưa gán: '.self::money($event->amount),
            $why.($description !== '' ? ' "'.mb_strimwidth($description, 0, 80, '…').'"' : ''),
            route('admin.bank-transfers.index'),
            'transfer-'.$event->id,
        );
    }

    private static function money(int $amount): string
    {
        return number_format($amount, 0, ',', '.').'đ';
    }
}
