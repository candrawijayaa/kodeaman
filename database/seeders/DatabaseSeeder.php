<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Order;
use App\Models\Voucher;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // Membuat User Dummy
        $user1 = User::create([
            'name' => 'Candra Dwijaya',
            'email' => 'candra@example.com',
            'password' => Hash::make('password123'),
        ]);

        $user2 = User::create([
            'name' => 'Pengguna Kedua',
            'email' => 'pengguna@example.com',
            'password' => Hash::make('password123'),
        ]);

        // Membuat Dompet (Wallet) untuk Masing-Masing User
        Wallet::create([
            'user_id' => $user1->id,
            'balance' => 150000.00,
            'daily_spent' => 0.00,
            'is_suspended' => false,
        ]);

        Wallet::create([
            'user_id' => $user2->id,
            'balance' => 50000.00,
            'daily_spent' => 0.00,
            'is_suspended' => false,
        ]);

        // Membuat Voucher Dummy
        Voucher::create([
            'code' => 'KODEAMAN10',
            'discount_type' => 'percentage',
            'discount_value' => 10.00, // Diskon 10%
            'min_purchase' => 50000.00,
            'max_discount' => 20000.00, // Maksimal potongan 20 ribu
            'max_usage' => 100,
            'usage_count' => 0,
            'valid_from' => now()->subDay(),
            'valid_until' => now()->addDays(30),
        ]);

        Voucher::create([
            'code' => 'POTONGAN50',
            'discount_type' => 'fixed',
            'discount_value' => 50000.00, // Potongan flat 50 ribu
            'min_purchase' => 200000.00,
            'max_discount' => null, 
            'max_usage' => 50,
            'usage_count' => 0,
            'valid_from' => now(),
            'valid_until' => now()->addDays(15),
        ]);

        // Membuat Order Contoh (Beberapa Status Berbeda)
        Order::create([
            'user_id' => $user1->id,
            'amount' => 125000.00,
            'status' => 'pending',
            'order_date' => now(),
        ]);

        Order::create([
            'user_id' => $user1->id,
            'amount' => 75000.00,
            'status' => 'paid',
            'order_date' => now()->subDays(2),
            'paid_at' => now()->subDays(1),
        ]);

        Order::create([
            'user_id' => $user2->id,
            'amount' => 300000.00,
            'status' => 'delivered',
            'order_date' => now()->subDays(5),
            'paid_at' => now()->subDays(4),
            'shipped_at' => now()->subDays(3),
            'delivered_at' => now()->subDay(),
        ]);
        
        Order::create([
            'user_id' => $user2->id,
            'amount' => 50000.00,
            'status' => 'refunded',
            'order_date' => now()->subDays(10),
            'paid_at' => now()->subDays(10),
            'shipped_at' => now()->subDays(9),
            'delivered_at' => now()->subDays(8),
            'refund_requested_at' => now()->subDays(5),
            'refund_reason' => 'Barang rusak saat diterima',
            'refund_amount' => 50000.00,
            'refunded_at' => now()->subDays(2),
        ]);
    }
}
