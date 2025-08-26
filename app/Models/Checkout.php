<?php

namespace App\Models;

use App\Casts\AppDate;
use App\Traits\OrderHelpers;
use App\Traits\HasAttachments;
use App\Traits\HasManySyncable;

class Checkout extends Model
{
    use HasAttachments;
    use HasManySyncable;
    use OrderHelpers;

    public static $hasReference = false; // Disable default reference generation

    public static $hasUser = true;

    protected $fillable = [
        'date', 'reference',  'draft', 'contact_id', 'warehouse_id', 'floor_id', 'area_id', 'sup_location', 'activity_id','category_id','duration', 'user_id',
        'hash', 'approved_by', 'account_id', 'details', 'extra_attributes', 'approved_at', 'approval_status', 'approval_notes',
    ];

    protected $setHash = true;

    protected $setUser = true;

    protected function casts(): array
    {
        return [
            'extra_attributes' => 'array',
            'date'             => AppDate::class,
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
        return $this->hasMany(CheckoutItem::class)->orderBy('id');
    }

    public function scopeSearch($query, $s)
    {
        $query->where(
            fn ($q) => $q->where('id', 'like', "%{$s}%")->orWhere('reference', 'like', "%{$s}%")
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

    public function activity()
    {
        return $this->belongsTo(BusinessActivity::class);
    }
    public function category()
{
    return $this->belongsTo(Category::class);
}

    public function floor()
    {
        return $this->belongsTo(Floor::class);
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * Generate custom reference for checkout
     */
    public static function generateReference()
    {
        try {
            $lastCheckout = self::orderBy('id', 'desc')->first();
            $nextNumber = $lastCheckout ? $lastCheckout->id + 1 : 1;
            
            return 'CO-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        } catch (\Exception $e) {
            // Fallback to timestamp-based reference
            return 'CO-' . str_pad(time() % 100000, 5, '0', STR_PAD_LEFT);
        }
    }

    /**
     * Check if checkout is approved
     */
    public function isApproved()
    {
        return $this->approval_status === 'approved';
    }

    /**
     * Check if checkout is pending approval
     */
    public function isPendingApproval()
    {
        return $this->approval_status === 'pending';
    }

    /**
     * Check if checkout is rejected
     */
    public function isRejected()
    {
        return $this->approval_status === 'rejected';
    }

    /**
     * Scope to get only approved checkouts
     */
    public function scopeApproved($query)
    {
        return $query->where('approval_status', 'approved');
    }

    /**
     * Scope to get only pending checkouts
     */
    public function scopePending($query)
    {
        return $query->where('approval_status', 'pending');
    }

    /**
     * Boot the model and set up event listeners
     */
    protected static function booted()
    {
        parent::booted();
        
        static::creating(function ($checkout) {
            if (!$checkout->reference) {
                $checkout->reference = self::generateReference();
            }
            
            // Ensure account_id is set
            if (empty($checkout->account_id)) {
                $checkout->account_id = auth()->user()->account_id ?? 1;
            }
        });
    }
}
