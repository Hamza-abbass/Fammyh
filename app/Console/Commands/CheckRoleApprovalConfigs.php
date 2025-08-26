<?php

namespace App\Console\Commands;

use App\Models\RoleApprovalConfig;
use Illuminate\Console\Command;

class CheckRoleApprovalConfigs extends Command
{
    protected $signature = 'app:check-role-approval-configs';
    protected $description = 'Check the current role approval configurations';

    public function handle()
    {
        $this->info('Checking Role Approval Configurations...');
        
        $configs = RoleApprovalConfig::with(['role', 'approverRole'])->get();
        
        if ($configs->isEmpty()) {
            $this->info('No role approval configurations found.');
            return;
        }
        
        foreach ($configs as $config) {
            $this->info("Role: {$config->role->name} | Module: {$config->module_type} | Approver: {$config->approverRole->name} | Active: " . ($config->is_active ? 'Yes' : 'No'));
        }
    }
}
