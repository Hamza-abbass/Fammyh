<?php

namespace App\Models;

use App\Casts\AppDate;
use App\Traits\OrderHelpers;
use App\Traits\HasAttachments;
use App\Traits\HasManySyncable;

class Checkin extends Model
{
    use HasAttachments;
    use HasManySyncable;
    use OrderHelpers;

    public static $hasReference = false; // Disable default reference generation

    public static $hasUser = true;

    protected $fillable = [
        'date', 'reference', 'invoice_no', 'payment_status', 'draft', 'contact_id', 'warehouse_id', 'user_id',
        'hash', 'approved_by', 'account_id', 'details', 'extra_attributes', 'approved_at', 'approval_status', 'approval_notes',
    ];

    protected $setHash = true;

    protected $setUser = true;

    protected function casts(): array
    {
        return [
            'extra_attributes' => 'array',
            'date'             => AppDate::class,
            'payment_status'   => 'string',
            'created_at'       => AppDate::class . ':time',
            'updated_at'       => AppDate::class . ':time',
        ];
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function del()
    {
        $this->items->each->delete();

        return $this->delete();
    }

    public function delP()
    {
        log_activity(__choice('delete_text', ['record' => 'Item']), $this, $this, 'Item');
        $this->items->each->forceDelete();

        return $this->forceDelete();
    }

    public function items()
    {
        return $this->hasMany(CheckinItem::class)->orderBy('id');
    }

    public function scopeSearch($query, $s)
    {
        $query->where(
            fn ($q) => $q->where('id', 'like', "%{$s}%")->orWhere('reference', 'like', "%{$s}%")->orWhere('invoice_no', 'like', "%{$s}%")->orWhere('payment_status', 'like', "%{$s}%")
                ->orWhereHas('contact', fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"))
                ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('username', 'like', "%{$s}%"))
                ->orWhereHas('warehouse', fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%"))
        );
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    /**
     * Generate custom reference for checkin
     */
    public static function generateReference()
    {
        try {
            $lastCheckin = self::orderBy('id', 'desc')->first();
            $nextNumber = $lastCheckin ? $lastCheckin->id + 1 : 1;
            
            return 'CN-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        } catch (\Exception $e) {
            // Fallback to timestamp-based reference
            return 'CN-' . str_pad(time() % 100000, 5, '0', STR_PAD_LEFT);
        }
    }

    /**
     * Check if checkin is approved
     */
    public function isApproved()
    {
        return $this->approval_status === 'approved';
    }

    /**
     * Check if checkin is pending approval
     */
    public function isPendingApproval()
    {
        return $this->approval_status === 'pending';
    }

    /**
     * Check if checkin is rejected
     */
    public function isRejected()
    {
        return $this->approval_status === 'rejected';
    }

    /**
     * Scope to get only approved checkins
     */
    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'approved');
    }

    /**
     * Scope to get only pending checkins
     */
    public function scopePending($query)
    {
        return $query->where('approval_status', 'pending');
    }

    /**
     * Boot method to set custom reference
     */
    protected static function booted()
    {
        parent::booted();
        
        static::creating(function ($checkin) {
            if (empty($checkin->reference)) {
                $checkin->reference = self::generateReference();
            }
            
            // Ensure account_id is set
            if (empty($checkin->account_id)) {
                $checkin->account_id = auth()->user()->account_id ?? 1;
            }
        });
    }
}
