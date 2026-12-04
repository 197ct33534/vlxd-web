<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankTransferEvent;
use App\Models\Project;
use App\Services\BankTransferMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BankTransferController extends Controller
{
    public function index()
    {
        $transfers = BankTransferEvent::query()
            ->with(['project.customer', 'payment'])
            ->latest('id')
            ->paginate(25);

        $projects = Project::query()->with('customer')->orderBy('name')->get();

        return view('admin.bank-transfers.index', compact('transfers', 'projects'));
    }

    public function assign(Request $request, BankTransferEvent $transfer, BankTransferMatcher $matcher): RedirectResponse
    {
        $data = $request->validate(['project_id' => 'required|exists:projects,id']);

        if ($transfer->isMatched()) {
            throw ValidationException::withMessages(['project_id' => 'Giao dịch này đã được gán vào công trình.']);
        }

        $matcher->match($transfer->id, (int) $data['project_id'], 'manual');

        return back()->with('success', 'Đã gán giao dịch và ghi phiếu thu.');
    }

    public function ignore(BankTransferEvent $transfer): RedirectResponse
    {
        if ($transfer->isMatched()) {
            return back()->with('error', 'Giao dịch đã gán vào công trình, không bỏ qua được.');
        }

        $transfer->forceFill(['ignored_at' => now()])->save();

        return back()->with('success', 'Đã bỏ qua giao dịch.');
    }

    public function restore(BankTransferEvent $transfer): RedirectResponse
    {
        $transfer->forceFill(['ignored_at' => null])->save();

        return back()->with('success', 'Đã khôi phục giao dịch về "Chưa gán".');
    }
}
