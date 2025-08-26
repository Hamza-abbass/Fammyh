<?php

namespace App\Console\Commands;

use App\Models\ApprovalRequest;
use Illuminate\Console\Command;

class CheckApprovalRequests extends Command
{
    protected $signature = 'app:check-approval-requests';
    protected $description = 'Check what approval requests exist in the system';

    public function handle()
    {
        $this->info('Checking existing approval requests...');
        
        $approvalRequests = ApprovalRequest::all();
        
        if ($approvalRequests->isEmpty()) {
            $this->warn('No approval requests found');
            return;
        }
        
        foreach ($approvalRequests as $ar) {
            $this->info("Approval Request: {$ar->module_type}:{$ar->module_id} (Status: {$ar->status})");
        }
    }
}
