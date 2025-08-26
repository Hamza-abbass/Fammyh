<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceApproval extends Model
{
    protected $fillable = [
        'checkin_id',
        'checkin_item_id', 
        'item_id',
        'old_price',
        'new_price',
        'price_difference',
        'status',
        'approved_by',
        'approved_at',
        'notes'
    ];

    protected $casts = [
        'old_price' => 'decimal:2',
        'new_price' => 'decimal:2',
        'price_difference' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function checkin()
    {
        return $this->belongsTo(Checkin::class);
    }

    public function checkinItem()
    {
        return $this->belongsTo(CheckinItem::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }
}
