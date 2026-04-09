<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * MODUL 3: Wallet Model
 * 
 * MASALAH:
 * 1. Anemic model - hanya data container
 * 2. Tidak ada domain rules (saldo negatif, daily limit)
 * 3. Tidak ada value object untuk Money
 * 4. God object - terlalu banyak tanggung jawab
 * 5. Tidak ada protection dari race condition
 */
class Wallet extends Model
{
    // MASALAH: Semua field fillable
    protected $fillable = [
        'user_id',
        'balance',
        'daily_spent',
        'daily_spent_date',
        'is_suspended',
        'suspended_reason',
        'suspended_at',
    ];
    
    protected $casts = [
        'balance' => 'decimal:2',
        'daily_spent' => 'decimal:2',
        'daily_spent_date' => 'date',
        'is_suspended' => 'boolean',
        'suspended_at' => 'datetime',
    ];
    
    // MASALAH: Tidak ada field untuk:
    // - daily_limit
    // - daily_spent
    // - is_suspended
    // - suspended_reason
    
    // MASALAH: Tidak ada method untuk:
    // - debit(Money $amount)
    // - credit(Money $amount)
    // - canDebit(Money $amount)
    // - exceedsDailyLimit(Money $amount)
    // - suspend(string $reason)
    
    // MASALAH: Tidak ada validasi:
    // - balance bisa negatif
    // - tidak ada daily limit enforcement
    
    // MASALAH: God object - semua logic di satu class
    // Seharusnya ada separation:
    // - Wallet (domain logic)
    // - WalletTransferService (transfer logic)
    // - WalletNotificationService (notification)
    // - WalletReportService (reporting)
    
    public function canDebit($amount): bool
    {
        if ($this->is_suspended) return false;
        if ($amount < 0) return false;
        return $this->balance >= $amount;
    }

    public function exceedsDailyLimit($amount, $limit = 500000): bool
    {
        // Reset daily spent if it's a new day
        if ($this->daily_spent_date && !$this->daily_spent_date->isToday()) {
            $this->daily_spent = 0;
            $this->daily_spent_date = now()->startOfDay();
        }
        
        return ($this->daily_spent + $amount) > $limit;
    }

    public function suspend(string $reason): void
    {
        $this->is_suspended = true;
        $this->suspended_reason = $reason;
        $this->suspended_at = now();
        $this->save();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    // MASALAH: Method ini seharusnya di service terpisah
    public function withdraw($amount)
    {
        if (!$this->canDebit($amount)) throw new \DomainException("Saldo tidak mencukupi atau dompet ditangguhkan.");
        $this->balance -= $amount;
        $this->save();
    }
    
    public function deposit($amount)
    {
        if ($amount < 0) throw new \DomainException("Jumlah deposit harus positif (lebih besar dari nol).");
        $this->balance += $amount;
        $this->save();
    }
    
    public function transfer($toWallet, $amount)
    {
        if (!$this->canDebit($amount)) throw new \DomainException("Saldo tidak mencukupi.");
        $this->balance -= $amount;
        $toWallet->balance += $amount;
        $this->save();
        $toWallet->save();
    }
    
    // MASALAH: Notification logic di model
    public function sendNotification($message)
    {
        // ...
    }
    
    // MASALAH: Report logic di model
    public function generateReport()
    {
        // ...
    }
    
    // MASALAH: Fraud detection di model
    public function detectFraud()
    {
        // ...
    }
}
