<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * MODUL 2: Order Controller
 * 
 * MASALAH:
 * 1. Anemic domain model - semua logic di controller
 * 2. Status bisa diubah langsung tanpa validasi urutan
 * 3. Amount bisa diubah setelah order dibuat
 * 4. Refund bisa di-approve tanpa request dulu
 * 5. Tidak ada audit trail
 * 6. Race condition possible
 */
class OrderController extends Controller
{
    public function create(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01'
        ]);

        $order = Order::create([
            'user_id' => auth()->id(),
            'amount' => $request->amount,
            'status' => 'pending',
            'order_date' => now(),
        ]);

        Log::info('Pesanan berhasil dibuat', ['order_id' => $order->id, 'amount' => $order->amount]);

        return response()->json($order);
    }

    public function pay($id)
    {
        return DB::transaction(function () use ($id) {
            $order = Order::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($order->status !== 'pending') {
                return response()->json(['error' => 'Pesanan tidak berada pada status pending'], 400);
            }

            $order->status = 'paid';
            $order->is_paid = true;
            $order->paid_at = now();
            $order->save();

            Log::info('Pesanan telah dibayar', ['order_id' => $order->id]);

            return response()->json($order);
        });
    }

    public function ship($id)
    {
        return DB::transaction(function () use ($id) {
            $order = Order::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($order->status !== 'paid') {
                return response()->json(['error' => 'Pesanan harus dibayar sebelum dikirim'], 400);
            }

            $order->status = 'shipped';
            $order->is_shipped = true;
            $order->shipped_at = now();
            $order->save();

            Log::info('Pesanan telah dikirim', ['order_id' => $order->id]);

            return response()->json($order);
        });
    }

    public function deliver($id)
    {
        return DB::transaction(function () use ($id) {
            $order = Order::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($order->status !== 'shipped') {
                return response()->json(['error' => 'Pesanan harus dikirim sebelum konfirmasi pengiriman'], 400);
            }

            $order->status = 'delivered';
            $order->is_delivered = true;
            $order->delivered_at = now();
            $order->save();

            Log::info('Pesanan telah diterima', ['order_id' => $order->id]);

            return response()->json($order);
        });
    }

    public function requestRefund(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:255'
        ]);

        return DB::transaction(function () use ($request, $id) {
            $order = Order::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($order->status !== 'delivered') {
                return response()->json(['error' => 'Pengembalian dana hanya bisa diajukan untuk pesanan yang telah diterima'], 400);
            }

            $order->refund_requested_at = now();
            $order->refund_reason = $request->reason;
            $order->save();

            Log::info('Permintaan pengembalian dana diajukan', ['order_id' => $order->id, 'reason' => $order->refund_reason]);

            return response()->json($order);
        });
    }

    public function approveRefund($id)
    {
        return DB::transaction(function () use ($id) {
            $order = Order::where('id', $id)->lockForUpdate()->firstOrFail();

            if (!$order->refund_requested_at || $order->status === 'refunded') {
                return response()->json(['error' => 'Permintaan persetujuan pengembalian dana tidak valid'], 400);
            }

            $order->status = 'refunded';
            $order->is_refunded = true;
            $order->is_refund_approved = true;
            $order->refunded_at = now();
            $order->save();

            Log::info('Pengembalian dana pesanan disetujui', ['order_id' => $order->id]);

            return response()->json($order);
        });
    }

    public function updateAmount(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01'
        ]);

        return DB::transaction(function () use ($request, $id) {
            $order = Order::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($order->status !== 'pending') {
                return response()->json(['error' => 'Tidak bisa mengubah jumlah pesanan setelah pesanan diproses'], 400);
            }

            $order->amount = $request->amount;
            $order->save();

            Log::info('Jumlah pesanan diperbarui', ['order_id' => $order->id, 'new_amount' => $order->amount]);

            return response()->json($order);
        });
    }
}
