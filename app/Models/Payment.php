<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'billing_session_id',
        'amount',
        'akumulasi_used',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'akumulasi_used' => 'integer',
        'paid_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function billingSession()
    {
        return $this->belongsTo(BillingSession::class);
    }
}
