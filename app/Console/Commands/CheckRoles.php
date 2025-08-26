<?php

namespace App\Console\Commands;

use App\Models\Role;
use Illuminate\Console\Command;

class CheckRoles extends Command
{
    protected $signature = 'app:check-roles';
    protected $description = 'Check what roles exist in the system';

    public function handle()
    {
        $this->info('Checking existing roles...');
        
        $roles = Role::all();
        
        if ($roles->isEmpty()) {
            $this->warn('No roles found');
            return;
        }
        
        foreach ($roles as $role) {
            $this->info("Role: {$role->name} (ID: {$role->id})");
        }
    }
}
