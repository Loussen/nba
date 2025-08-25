<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderHistory extends Model
{
    protected $fillable = [
        'order_id','event_type','user_id','from_step','to_step','note'
    ];

    public function order()
    {
        return $this->belongsTo(Orders::class);
    }
}
