<?php

namespace App\Models;

use App\Traits\HasManySyncable;
use Illuminate\Database\Eloquent\Model;

class CheckinItem extends \App\Models\Model
{
    use HasManySyncable;

    public $casts = [
        'price' => 'decimal:2',
    ];

    protected $fillable = [
        'checkin_id', 'item_id', 'weight', 'quantity', 'price', 'unit_id', 'batch_no', 'expiry_date', 'account_id', 'draft', 'warehouse_id',
    ];

    public function checkin()
    {
        return $this->belongsTo(Checkin::class);
    }

    public function createSerials($cId, $serials)
    {
        if ($cId && ! empty($serials)) {
            foreach ($serials as $serial) {
                Serial::updateOrCreate(
                    ['number' => $serial],
                    ['number' => $serial, 'checkin_id' => $cId, 'checkin_item_id' => $this->id, 'item_id' => $this->item_id]
                );
            }
        }
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function scopeOfCategory($query, $category)
    {
        return $query->whereHas('item', fn ($query) => $query->ofCategory($category));
    }

    public function serials()
    {
        return $this->belongsToMany(Serial::class);
    }

    public function stock()
    {
        return $this->hasMany(Stock::class, 'item_id', 'item_id');
    }

    public function stockTrails()
    {
        return $this->morphMany(StockTrail::class, 'subject');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function variations()
    {
        // return $this->hasMany(Variation::class);
        return $this->belongsToMany(Variation::class)->withPivot('weight', 'quantity', 'unit_id');
    }
}
