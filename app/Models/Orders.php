<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Orders extends Model
{
    protected $fillable = [
        'product_id','quantity','supplier_id','note','file_path','current_step','created_by'
    ];

    public function histories()
    {
        return $this->hasMany(OrderHistory::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
