<?php

namespace App\Models;

use App\Traits\LogActivity;
use App\Traits\Paginatable;
use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ApprovalRequest extends Model
{
    use HasFactory;
    use LogActivity;
    use Paginatable;
    use SoftDeletes;

    protected $fillable = [
        'module_type',
        'module_id',
        'requested_by',
        'approver_role_id',
        'approved_by',
        'status',
        'notes',
        'approved_at',
        'account_id',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approverRole()
    {
        return $this->belongsTo(Role::class, 'approver_role_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    // Polymorphic relationship to get the actual module record
    public function module()
    {
        return $this->morphTo('module', 'module_type', 'module_id');
    }



    // Scopes for filtering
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

    public function scopeOfModule($query, $moduleType)
    {
        return $query->where('module_type', $moduleType);
    }

    public function scopeForRole($query, $roleId)
    {
        return $query->where('approver_role_id', $roleId);
    }

    public function scopeOfAccount($query, $account = null)
    {
        return $query->where('account_id', $account ?: getAccountId());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnlyDirty();
    }

    protected static function booted()
    {
        static::creating(function ($model) {
            if (!$model->account_id) {
                $model->account_id = getAccountId();
            }
        });

        // Set up morph map for polymorphic relationships
        \Illuminate\Database\Eloquent\Relations\Relation::morphMap([
            'checkins' => \App\Models\Checkin::class,
            'checkouts' => \App\Models\Checkout::class,
            'adjustments' => \App\Models\Adjustment::class,
            'transfers' => \App\Models\Transfer::class,
        ]);
    }
}
