<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\RoleApprovalConfig;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class ApprovalService
{
    /**
     * Check if a user's role requires approval for a specific module
     */
    public function requiresApproval($userId, $moduleType)
    {
        Log::info('=== APPROVAL SERVICE DEBUG ===');
        Log::info('Checking approval for user: ' . $userId . ', module: ' . $moduleType);
        
        $user = User::find($userId);
        if (!$user) {
            Log::info('User not found');
            return ['requires' => false];
        }

        Log::info('User found: ' . $user->name);
        Log::info('User roles: ' . json_encode($user->roles->pluck('id', 'name')->toArray()));

        // Check if user has any role that requires approval for this module
        foreach ($user->roles as $role) {
            Log::info('Checking role: ' . $role->name . ' (ID: ' . $role->id . ')');
            
            $config = RoleApprovalConfig::ofAccount()
                ->active()
                ->ofModule($moduleType)
                ->forRole($role->id)
                ->first();

            Log::info('Config query result: ' . ($config ? 'FOUND' : 'NOT FOUND'));
            if ($config) {
                Log::info('Config details: ' . json_encode($config->toArray()));
                return [
                    'requires' => true,
                    'approver_role_id' => $config->approver_role_id,
                    'approver_role_name' => $config->approverRole->name
                ];
            }
        }

        Log::info('No approval required for any role');
        return ['requires' => false];
    }

    /**
     * Create an approval request
     */
    public function createApprovalRequest($moduleType, $moduleId, $userId, $approverRoleId, $notes = null)
    {
        try {
            $approvalRequest = ApprovalRequest::create([
                'module_type' => $moduleType,
                'module_id' => $moduleId,
                'requested_by' => $userId,
                'approver_role_id' => $approverRoleId,
                'status' => 'pending',
                'notes' => $notes,
                'account_id' => getAccountId(),
            ]);

            // Send notification to approvers
            $this->sendApprovalNotification($approvalRequest);

            Log::info("Approval request created for {$moduleType} #{$moduleId} by user #{$userId}");

            return $approvalRequest;
        } catch (\Exception $e) {
            Log::error("Failed to create approval request: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Process approval (approve or reject)
     */
    public function processApproval($approvalId, $status, $userId, $notes = null)
    {
        try {
            $approvalRequest = ApprovalRequest::find($approvalId);
            if (!$approvalRequest) {
                return false;
            }

            $approvalRequest->update([
                'status' => $status,
                'approved_by' => $userId,
                'approved_at' => now(),
                'notes' => $notes,
            ]);

            // Update the main module record
            $this->updateModuleApprovalStatus($approvalRequest, $status);

            Log::info("Approval request #{$approvalId} {$status} by user #{$userId}");

            return $approvalRequest;
        } catch (\Exception $e) {
            Log::error("Failed to process approval: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Update the main module record's approval status
     */
    protected function updateModuleApprovalStatus($approvalRequest, $status)
    {
        $module = $approvalRequest->module;
        if (!$module) {
            return;
        }

        if ($status === 'approved') {
            $module->update([
                'approved_by' => $approvalRequest->approved_by,
                'approved_at' => $approvalRequest->approved_at,
                'approval_status' => 'approved',
                'approval_notes' => 'Approved via approval system'
            ]);
            
            // Trigger stock update by firing the event again
            if ($approvalRequest->module_type === 'checkins') {
                event(new \App\Events\CheckinEvent($module, 'approved'));
            } elseif ($approvalRequest->module_type === 'checkouts') {
                event(new \App\Events\CheckoutEvent($module, 'approved'));
            } elseif ($approvalRequest->module_type === 'adjustments') {
                event(new \App\Events\AdjustmentEvent($module, 'approved'));
            } elseif ($approvalRequest->module_type === 'transfers') {
                event(new \App\Events\TransferEvent($module, 'approved'));
            }
            // Add similar events for other modules when needed
        } elseif ($status === 'rejected') {
            $module->update([
                'approval_status' => 'rejected',
                'approval_notes' => $approvalRequest->notes ?? 'Rejected via approval system'
            ]);
        }
    }

    /**
     * Send notification to users with the approver role
     */
    protected function sendApprovalNotification($approvalRequest)
    {
        try {
            $approverRole = $approvalRequest->approverRole;
            $approverUsers = User::role($approverRole->name)->get();

            if ($approverUsers->isEmpty()) {
                Log::warning("No users found with role: {$approverRole->name}");
                return;
            }

            // For now, just log the notification
            // You can implement proper email/notification system later
            foreach ($approverUsers as $user) {
                Log::info("Approval notification sent to user: {$user->email} for {$approvalRequest->module_type} #{$approvalRequest->module_id}");
            }

        } catch (\Exception $e) {
            Log::error("Failed to send approval notification: " . $e->getMessage());
        }
    }

    /**
     * Get pending approvals for a specific role
     */
    public function getPendingApprovalsForRole($roleId)
    {
        return ApprovalRequest::ofAccount()
            ->pending()
            ->forRole($roleId)
            ->with(['requester', 'module'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get pending approvals for a specific user
     */
    public function getPendingApprovalsForUser($userId)
    {
        $user = User::find($userId);
        if (!$user) {
            return collect();
        }

        $roleIds = $user->roles->pluck('id');
        
        return ApprovalRequest::ofAccount()
            ->pending()
            ->whereIn('approver_role_id', $roleIds)
            ->with(['requester', 'module'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Check if a module has pending approval
     */
    public function hasPendingApproval($moduleType, $moduleId)
    {
        return ApprovalRequest::ofAccount()
            ->ofModule($moduleType)
            ->where('module_id', $moduleId)
            ->pending()
            ->exists();
    }

    /**
     * Get approval status for a module
     */
    public function getApprovalStatus($moduleType, $moduleId)
    {
        $approvalRequest = ApprovalRequest::ofAccount()
            ->ofModule($moduleType)
            ->where('module_id', $moduleId)
            ->latest()
            ->first();

        if (!$approvalRequest) {
            return 'no_approval_required';
        }

        return [
            'status' => $approvalRequest->status,
            'requested_by' => $approvalRequest->requester->name ?? 'Unknown',
            'requested_at' => $approvalRequest->created_at,
            'approved_by' => $approvalRequest->approver->name ?? null,
            'approved_at' => $approvalRequest->approved_at,
            'notes' => $approvalRequest->notes,
            'approver_role' => $approvalRequest->approverRole->name ?? 'Unknown',
        ];
    }
}
