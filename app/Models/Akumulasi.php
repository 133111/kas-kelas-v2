<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Akumulasi extends Model
{
    use HasFactory;

    protected $table = 'akumulasi';

    protected $fillable = [
        'student_id',
        'total_bayar',
        'sisa_saldo',
    ];

    protected $casts = [
        'total_bayar' => 'integer',
        'sisa_saldo' => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
