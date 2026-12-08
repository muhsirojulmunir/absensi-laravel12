<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockReconciliation extends Model
{
    protected $fillable = [
        'location_id',
        'user_id',
        'sales_input_id',
        'sale_date',
        'sku',
        'kode_barang',
        'warna',
        'size',
        'satuan',
        'sold_qty',
        'shortfall_qty',
        'nominal',
        'status',
        'resolution_note',
        'resolved_by',
        'resolved_at',
    ];

    protected $casts = [
        'sale_date' => 'date',
        'resolved_at' => 'datetime',
    ];

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
