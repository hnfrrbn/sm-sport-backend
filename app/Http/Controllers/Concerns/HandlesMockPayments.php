<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

trait HandlesMockPayments
{
    /**
     * Ensure the authenticated user owns the transaction or is an admin.
     */
    protected function authorizeTransactionAccess(Transaction $transaction): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            abort(403, 'Unauthorized');
        }

        if (! $user->isAdmin() && $transaction->user_id !== $user->id) {
            abort(403, 'Unauthorized');
        }
    }

    /**
     * Handle simulated payment gateway callbacks only in local/testing environments.
     */
    protected function handleMockWebhook(Request $request): JsonResponse
    {
        abort_unless(
            app()->environment(['local', 'testing']),
            403,
            'Mock payment webhooks are disabled outside local/testing environments.'
        );

        $data = $request->validate([
            'transaction_code' => 'required|string',
            'status' => 'required|string|in:PAID,paid,PENDING,pending,FAILED,failed,CANCELLED,cancelled',
        ]);

        $transaction = Transaction::where('transaction_code', $data['transaction_code'])->first();
        if (! $transaction) {
            return response()->json(['error' => 'Transaction not found'], 404);
        }

        $this->authorizeTransactionAccess($transaction);

        if (strtoupper($data['status']) === 'PAID') {
            $transaction->status = 'paid';
            $transaction->payment_date = now();
        } else {
            $transaction->status = strtolower($data['status']);
        }
        $transaction->save();

        return response()->json(['ok' => true]);
    }
}
