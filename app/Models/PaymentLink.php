<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentLink extends Model
{
    protected $table = 'tr06_payment_links';
    protected $primaryKey = 'tr06_payment_link_id';

    protected $fillable = [
        'tr06_token',
        'tr06_reference_no',
        'm07_customer_id',
        'tr06_sample_ids',
        'tr06_payer_email',
        'tr06_amount',
        'tr06_status',
        'tr06_payment_id',
        'tr06_created_by',
        'tr06_expires_at',
        'tr06_sent_at',
        'tr06_paid_at',
    ];

    protected $casts = [
        'tr06_sample_ids' => 'array',
        'tr06_amount' => 'decimal:2',
        'tr06_expires_at' => 'datetime',
        'tr06_sent_at' => 'datetime',
        'tr06_paid_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'm07_customer_id', 'm07_customer_id');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'tr06_payment_id', 'tr02_payment_id');
    }

    public function samples()
    {
        $ids = is_array($this->tr06_sample_ids) ? $this->tr06_sample_ids : [];
        if (empty($ids)) {
            return collect();
        }
        return SampleRegistration::whereIn('tr04_sample_registration_id', $ids)->get();
    }

    public function isExpired(): bool
    {
        if (strtoupper((string) $this->tr06_status) === 'EXPIRED') {
            return true;
        }
        return $this->tr06_expires_at !== null && $this->tr06_expires_at->isPast();
    }

    public function isPaid(): bool
    {
        return strtoupper((string) $this->tr06_status) === 'PAID';
    }
}
