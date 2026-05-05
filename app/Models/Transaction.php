<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;
    
    protected $fillable = ['card_id', 'order_id', 'status', 'snap_token'];

    public function card()
    {
        return $this->belongsTo(Card::class);
    }
}
