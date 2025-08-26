<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessActivity extends Model
{
    use SoftDeletes;
    
    protected $table = 'business_activities';

    protected $fillable = [
        'name', 'code', 'description'
    ];

    public $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];



    public function scopeSearch($query, $search)
    {
        return $query->where(function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
        });
    }

    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['search'] ?? null, fn ($q, $search) => $q->search($search))
              ->when($filters['trashed'] ?? null, fn ($q, $trashed) => $q->{$trashed . 'Trashed'}());
    }

    public function del()
    {
        // Check if there are any related records that prevent deletion
        // For now, allow deletion as BusinessActivity might not have strict dependencies
        return $this->delete();
    }

    public function delP()
    {
        log_activity(__choice('delete_text', ['record' => 'Activity']), $this, $this, 'BusinessActivity');
        return $this->forceDelete();
    }
}
