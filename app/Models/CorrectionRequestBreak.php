<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CorrectionRequestBreak extends Model
{
    use HasFactory;

    protected $fillable = [
        'correction_request_id',
        'break_id',
        'proposed_break_in',
        'proposed_break_out'
    ];

    public function correctionRequest()
    {
    return $this->belongsTo(CorrectionRequest::class);
    }
}
