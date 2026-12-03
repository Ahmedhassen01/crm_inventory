<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REFUNDED = 'refunded';

    public const PAYMENT_METHODS = ['cash', 'card', 'bank', 'mobile'];

    public const PAYMENT_UNPAID = 'unpaid';

    public const PAYMENT_PARTIAL = 'partial';

    public const PAYMENT_PAID = 'paid';

    public const PAYMENT_REFUNDED = 'refunded';

    protected $fillable = [
        'customer_id',
        'user_id',
        'branch_id',
        'total_amount',
        'amount_paid',
        'payment_method',
        'payment_reference',
        'status',
        'refund_amount',
        'refunded_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'amount_paid' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'refunded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Sale $sale) {
            if ($sale->amount_paid === null) {
                $sale->amount_paid = $sale->total_amount;
            }
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class)->latest('paid_at');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isRefunded(): bool
    {
        return $this->status === self::STATUS_REFUNDED;
    }

    public function getBalanceDueAttribute(): float
    {
        if ($this->isRefunded()) {
            return 0.0;
        }

        return max(round((float) $this->total_amount - (float) $this->amount_paid, 2), 0.0);
    }

    public function getPaymentStatusAttribute(): string
    {
        if ($this->isRefunded()) {
            return self::PAYMENT_REFUNDED;
        }

        $paid = (float) $this->amount_paid;

        if ($paid <= 0) {
            return self::PAYMENT_UNPAID;
        }

        if ($paid < (float) $this->total_amount) {
            return self::PAYMENT_PARTIAL;
        }

        return self::PAYMENT_PAID;
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_PARTIAL => 'Partially paid',
            self::PAYMENT_UNPAID => 'Unpaid',
            self::PAYMENT_REFUNDED => 'Refunded',
            default => 'Paid',
        };
    }

    public function paymentStatusTone(): string
    {
        return match ($this->payment_status) {
            self::PAYMENT_PARTIAL => 'amber',
            self::PAYMENT_UNPAID => 'rose',
            self::PAYMENT_REFUNDED => 'slate',
            default => 'emerald',
        };
    }

    public function getInvoiceNumberAttribute(): string
    {
        return 'INV-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'card' => 'Card',
            'bank' => 'Bank transfer',
            'mobile' => 'Mobile money',
            default => 'Cash',
        };
    }
}
