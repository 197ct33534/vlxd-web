<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class BankTransferController extends Controller
{
    public function index()
    {
        $transfers = DB::table('bank_transfer_events')->latest('id')->paginate(25);

        return view('admin.bank-transfers.index', compact('transfers'));
    }
}
