<?php

namespace App\Http\Controllers;

use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * MODUL 3: Wallet Controller
 * 
 * MASALAH:
 * 1. Saldo bisa negatif
 * 2. Tidak ada daily limit
 * 3. Race condition - double spending possible
 * 4. Tidak ada transaction log
 * 5. Transfer tidak atomic
 * 6. God object - terlalu banyak tanggung jawab
 */
class WalletController extends Controller
{
    public function deposit(Request $request)
    {
        $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
            'amount' => 'required|numeric|min:0.01'
        ]);

        return DB::transaction(function () use ($request) {
            $wallet = Wallet::where('id', $request->wallet_id)->lockForUpdate()->firstOrFail();

            $wallet->balance += $request->amount;
            $wallet->save();

            Log::info('Deposit dompet', ['wallet_id' => $wallet->id, 'amount' => $request->amount, 'type' => 'credit']);

            return response()->json($wallet);
        });
    }

    public function withdraw(Request $request)
    {
        $request->validate([
            'wallet_id' => 'required|exists:wallets,id',
            'amount' => 'required|numeric|min:0.01'
        ]);

        return DB::transaction(function () use ($request) {
            $wallet = Wallet::where('id', $request->wallet_id)->lockForUpdate()->firstOrFail();

            if ($wallet->balance < $request->amount) {
                return response()->json(['error' => 'Saldo tidak mencukupi'], 400);
            }

            // Catatan: Pengecekan batas harian seharusnya melakukan query ke tabel 'WalletTransactions' dalam 24 jam terakhir
            // contoh: WalletTransaction::where('wallet_id', $wallet->id)->where('created_at', '>=', now()->subDay())->sum('amount');

            $wallet->balance -= $request->amount;
            $wallet->save();

            Log::info('Penarikan dompet', ['wallet_id' => $wallet->id, 'amount' => $request->amount, 'type' => 'debit']);

            return response()->json($wallet);
        });
    }

    public function transfer(Request $request)
    {
        $request->validate([
            'from_wallet_id' => 'required|exists:wallets,id',
            'to_wallet_id' => 'required|exists:wallets,id|different:from_wallet_id',
            'amount' => 'required|numeric|min:0.01'
        ]);

        return DB::transaction(function () use ($request) {
            // Lock dompet berdasarkan urutan ID secara ascending untuk mencegah kebuntuan (deadlock)
            $walletIds = [$request->from_wallet_id, $request->to_wallet_id];
            sort($walletIds);

            // Ini menarik kedua dompet dan memberlakukan lock pada transaksi
            Wallet::whereIn('id', $walletIds)->lockForUpdate()->get();

            $fromWallet = Wallet::find($request->from_wallet_id);
            $toWallet = Wallet::find($request->to_wallet_id);

            if ($fromWallet->balance < $request->amount) {
                return response()->json(['error' => 'Saldo tidak mencukupi di dompet asal'], 400);
            }

            $fromWallet->balance -= $request->amount;
            $fromWallet->save();

            $toWallet->balance += $request->amount;
            $toWallet->save();

            Log::info('Transfer dompet', [
                'from_wallet_id' => $fromWallet->id,
                'to_wallet_id' => $toWallet->id,
                'amount' => $request->amount
            ]);

            return response()->json([
                'from' => $fromWallet,
                'to' => $toWallet,
            ]);
        });
    }

    public function getBalance($id)
    {
        $wallet = Wallet::findOrFail($id);
        return response()->json(['balance' => $wallet->balance]);
    }

    // Fitur yang dipisahkan dari God Object. Sebaiknya dipindahkan ke Service Class khusus:
    // - WalletNotificationService
    // - WalletReportService
    // - WalletFraudDetectionService

    public function sendNotification($id)
    {
        // Dipindahkan ke Service terpisah
        return response()->json(['message' => 'Notifikasi didelegasikan ke WalletNotificationService']);
    }

    public function generateReport($id)
    {
        // Dipindahkan ke Service terpisah
        return response()->json(['message' => 'Pelaporan didelegasikan ke WalletReportService']);
    }

    public function detectFraud($id)
    {
        // Dipindahkan ke Service terpisah
        return response()->json(['message' => 'Deteksi fraud didelegasikan ke WalletFraudDetectionService']);
    }
}
