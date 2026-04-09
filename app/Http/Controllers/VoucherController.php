<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * MODUL 4: Voucher Controller
 * 
 * MASALAH:
 * 1. Race condition - double redemption possible
 * 2. Tidak ada validasi domain rules
 * 3. Primitive obsession
 * 4. Tidak ada audit trail
 * 5. Invalid state bisa terjadi
 */
class VoucherController extends Controller
{
    public function redeem(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'order_id' => 'required|exists:orders,id',
            'idempotency_key' => 'required|string'
        ]);

        $idempotencyKey = 'voucher_redeem_' . $request->idempotency_key;

        // Pengecekan idempotensi
        if (Cache::has($idempotencyKey)) {
            return response()->json(['message' => 'Permintaan sudah diproses']);
        }

        return DB::transaction(function () use ($request, $idempotencyKey) {
            $voucher = Voucher::where('code', Str::upper(trim($request->code)))->lockForUpdate()->first();
            $order = Order::where('id', $request->order_id)->lockForUpdate()->firstOrFail();

            if (!$voucher) {
                return response()->json(['message' => 'Voucher tidak tersedia'], 400);
            }

            if ($voucher->usage_count >= $voucher->max_usage) {
                return response()->json(['message' => 'Voucher sudah habis digunakan'], 400);
            }

            if ($voucher->valid_until && now()->greaterThan($voucher->valid_until)) {
                return response()->json(['message' => 'Voucher telah kedaluwarsa'], 400);
            }

            if ($voucher->min_purchase > 0 && $order->amount < $voucher->min_purchase) {
                return response()->json(['message' => 'Syarat minimum pembelian tidak terpenuhi'], 400);
            }

            $voucher->usage_count++;
            $voucher->save();

            $discount = $voucher->discount_value;
            // CATATAN: Sebaiknya mencatat jumlah asli di suatu tempat namun di sini disederhanakan
            $order->amount = max(0, $order->amount - $discount);
            $order->save();

            Log::info('Voucher berhasil di-redeem', ['voucher_code' => $voucher->code, 'order_id' => $order->id]);

            Cache::put($idempotencyKey, true, now()->addHours(24));

            return response()->json([
                'message' => 'Voucher diaplikasikan',
                'discount' => $discount
            ]);
        });
    }

    public function apply(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'order_amount' => 'required|numeric'
        ]);

        $voucher = Voucher::where('code', Str::upper(trim($request->code)))->first();

        if (!$voucher || $voucher->usage_count >= $voucher->max_usage || ($voucher->valid_until && now()->greaterThan($voucher->valid_until))) {
            return response()->json(['error' => 'Voucher tidak valid atau sudah kedaluwarsa'], 400);
        }

        if ($voucher->min_purchase > 0 && $request->order_amount < $voucher->min_purchase) {
            return response()->json(['error' => 'Syarat minimum pembelian tidak terpenuhi'], 400);
        }

        $discount = $voucher->discount_value;

        return response()->json(['discount' => $discount]);
    }

    public function create(Request $request)
    {
        $request->validate([
            'code' => 'required|string|unique:vouchers,code',
            'discount_type' => 'required|string|in:fixed,percentage',
            'discount_value' => 'required|numeric|min:0.01',
            'min_purchase' => 'nullable|numeric|min:0',
            'max_discount' => 'nullable|numeric|min:0',
            'max_usage' => 'required|integer|min:1',
            'valid_from' => 'required|date',
            'valid_until' => 'required|date|after:valid_from',
        ]);

        $voucher = Voucher::create([
            'code' => Str::upper(trim($request->code)),
            'discount_type' => $request->discount_type,
            'discount_value' => $request->discount_value,
            'min_purchase' => $request->min_purchase ?? 0,
            'max_discount' => $request->max_discount,
            'max_usage' => $request->max_usage,
            'valid_from' => $request->valid_from,
            'valid_until' => $request->valid_until,
        ]);

        return response()->json($voucher);
    }

    public function checkUsage(Request $request, $code)
    {
        $ip = $request->ip();
        if (RateLimiter::tooManyAttempts('check_voucher_' . $ip, 10)) {
            return response()->json(['error' => 'Terlalu banyak permintaan'], 429);
        }
        RateLimiter::hit('check_voucher_' . $ip, 60);

        $voucher = Voucher::where('code', Str::upper(trim($code)))->first();

        if (!$voucher) {
            return response()->json(['error' => 'Voucher tidak ditemukan'], 404);
        }

        $is_valid = ($voucher->usage_count < $voucher->max_usage) &&
            (!$voucher->valid_until || now()->lessThanOrEqualTo($voucher->valid_until));

        return response()->json([
            'code' => $voucher->code,
            'is_valid' => $is_valid
        ]);
    }
}
