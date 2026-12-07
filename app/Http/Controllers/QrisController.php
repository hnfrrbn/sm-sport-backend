<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesMockPayments;
use App\Models\Transaction;
use Illuminate\Http\Request;

class QrisController extends Controller
{
    use HandlesMockPayments;

    /**
     * Show QRIS payment page for a transaction (mock)
     */
    public function show(Transaction $transaction)
    {
        $this->authorizeTransactionAccess($transaction);

        // mark transaction as pending QRIS
        $transaction->payment_method = 'QRIS';
        $transaction->status = 'pending';
        $transaction->save();

        $qrData = urlencode('QRIS:' . $transaction->transaction_code);
        $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=400x400&data={$qrData}";

        return view('payments.qris', compact('transaction', 'qrUrl'));
    }

    /**
     * Polling endpoint to check payment status
     */
    public function status(Transaction $transaction)
    {
        $this->authorizeTransactionAccess($transaction);

        return response()->json([
            'status' => $transaction->status,
            'payment_method' => $transaction->payment_method,
            'payment_date' => $transaction->payment_date,
        ]);
    }

    /**
     * Webhook endpoint (simulate provider callback in local/testing only)
     * Expect JSON: { transaction_code: 'TRX...', status: 'PAID' }
     */
    public function webhook(Request $request)
    {
        return $this->handleMockWebhook($request);
    }
}
