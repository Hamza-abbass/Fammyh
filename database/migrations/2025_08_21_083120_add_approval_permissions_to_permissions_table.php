<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add new approval permissions to the permissions table
        $permissions = [
            'required-approval-checkins',
            'required-approval-checkouts', 
            'required-approval-adjustments',
            'required-approval-transfers'
        ];

        foreach ($permissions as $permission) {
            \Spatie\Permission\Models\Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web'
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove the approval permissions
        $permissions = [
            'required-approval-checkins',
            'required-approval-checkouts', 
            'required-approval-adjustments',
            'required-approval-transfers'
        ];

        foreach ($permissions as $permission) {
            \Spatie\Permission\Models\Permission::where('name', $permission)->delete();
        }
    }
};
