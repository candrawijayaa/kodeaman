<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * MODUL 4: Voucher Model
 * 
 * MASALAH:
 * 1. Primitive obsession - semua field primitif
 * 2. Boolean flag hell
 * 3. Anemic model - tidak ada business logic
 * 4. Invalid state bisa direpresentasikan
 * 5. Tidak ada domain rules
 */
class Voucher extends Model
{
    // MASALAH: Semua field fillable, tidak ada protection
    protected $fillable = [
        'code',
        'discount_type', // String: "percentage", "fixed", bisa typo
        'discount_value', // Double, bisa negatif
        'min_purchase', // Double, bisa negatif
        'max_discount', // Double, bisa negatif
        'max_usage',
        'usage_count', // Bisa diubah langsung, bypass validation
        'max_usage_per_user',
        'valid_from',
        'valid_until',
    ];
    
    // MASALAH: Boolean flag hell
    protected $casts = [
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'discount_value' => 'decimal:2',
        'min_purchase' => 'decimal:2',
        'max_discount' => 'decimal:2',
    ];
    
    // MASALAH: Tidak ada method untuk:
    // - canBeRedeemedBy(User $user, Order $order)
    // - isActive()
    // - isUsedUp()
    // - calculateDiscount(Money $amount)
    // - meetsMinimumPurchase(Order $order)
    // - redeem(User $user, string $idempotencyKey)
    
    // MASALAH: Tidak ada validasi:
    // - code bisa empty atau format salah
    // - discount_value bisa negatif
    // - valid_until bisa sebelum valid_from
    // - usage_count bisa lebih dari max_usage
    // - discount_type bisa typo
    // - max_usage bisa 0 atau negatif
    
    // MASALAH: Tidak ada enforcement:
    // - Max usage per user
    // - Idempotency
    // - Pessimistic locking untuk race condition
    
    // MASALAH: Tidak ada immutability:
    // - code bisa diubah setelah dibuat
    // - max_usage bisa diubah setelah ada redemption
    // - usage_count bisa dikurangi
    
    // MASALAH: Kombinasi boolean invalid bisa terjadi:
    // - is_active=true tapi is_expired=true
    // - is_used_up=false tapi usage_count >= max_usage

    public function isActive(): bool
    {
        if ($this->valid_from && $this->valid_from->isFuture()) return false;
        if ($this->valid_until && $this->valid_until->isPast()) return false;
        return true;
    }

    public function isUsedUp(): bool
    {
        return $this->usage_count >= $this->max_usage;
    }

    public function meetsMinimumPurchase(float $amount): bool
    {
        return $amount >= $this->min_purchase;
    }

    public function calculateDiscount(float $amount): float
    {
        if ($this->discount_type === 'percentage') {
            $discount = ($amount * $this->discount_value) / 100;
            if ($this->max_discount !== null && $discount > $this->max_discount) {
                return (float) $this->max_discount;
            }
            return (float) $discount;
        }

        return (float) $this->discount_value;
    }

    public function canBeRedeemedBy(User $user, float $orderAmount): bool
    {
        if (!$this->isActive()) return false;
        if ($this->isUsedUp()) return false;
        if (!$this->meetsMinimumPurchase($orderAmount)) return false;
        
        return true; // Extra constraints like max_usage_per_user require repository/query involvement
    }

    public function redeem(User $user, float $orderAmount): float
    {
        if (!$this->canBeRedeemedBy($user, $orderAmount)) {
            throw new \DomainException("Voucher tidak memenuhi syarat untuk diredeem.");
        }
        
        $this->usage_count++;
        $this->save();

        return $this->calculateDiscount($orderAmount);
    }
    
    public function redemptions()
    {
        return $this->hasMany(VoucherRedemption::class);
    }
}
