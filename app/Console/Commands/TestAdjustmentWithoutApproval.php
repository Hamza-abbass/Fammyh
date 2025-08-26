<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Item;
use App\Models\Warehouse;
use App\Models\Adjustment;
use App\Services\ApprovalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

class TestAdjustmentWithoutApproval extends Command
{
    protected $signature = 'app:test-adjustment-without-approval';
    protected $description = 'Test adjustment creation when approval is not required';

    public function handle()
    {
        // Authenticate first
        $user = User::first();
        if (!$user) {
            $this->error("No users found in the system");
            return;
        }
        
        Auth::login($user);
        $this->info("Authenticated as user: {$user->name}");
        
        $this->info('Testing Adjustment Creation Without Approval...');

        // Test 1: Temporarily remove approval requirement
        $this->info('1. Temporarily removing approval requirement...');
        $this->removeApprovalRequirement();

        // Test 2: Check if approval is still required
        $this->info('2. Checking if approval is still required...');
        $this->checkApprovalRequirement();

        // Test 3: Create adjustment to see if it gets approved automatically
        $this->info('3. Creating adjustment to test automatic approval...');
        $this->testAdjustmentCreation();

        $this->info('Test completed!');
    }

    private function removeApprovalRequirement()
    {
        try {
            // Find and deactivate the adjustment approval config for Supervisor role
            $config = \App\Models\RoleApprovalConfig::where('role_id', 2) // Supervisor role ID
                ->where('module_type', 'adjustments')
                ->first();

            if ($config) {
                $config->update(['is_active' => false]);
                $this->info("   ✓ Deactivated approval requirement for Supervisor role");
            } else {
                $this->warn("   No approval config found for Supervisor role");
            }
            
        } catch (\Exception $e) {
            $this->error("   Error removing approval requirement: " . $e->getMessage());
        }
    }

    private function checkApprovalRequirement()
    {
        try {
            $approvalService = new ApprovalService();
            $result = $approvalService->requiresApproval(auth()->id(), 'adjustments');
            
            $this->info("   Approval requirement result: " . json_encode($result));
            
            if ($result['requires'] ?? false) {
                $this->warn("   ✗ Approval is still required for adjustments");
                $this->info("   - Approver Role ID: {$result['approver_role_id']}");
                $this->info("   - Approver Role Name: {$result['approver_role_name']}");
            } else {
                $this->info("   ✓ No approval required for adjustments");
            }
            
        } catch (\Exception $e) {
            $this->error("   Error checking approval requirement: " . $e->getMessage());
        }
    }

    private function testAdjustmentCreation()
    {
        try {
            // Get required data
            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping adjustment creation test");
                return;
            }

            $warehouse = Warehouse::first();
            if (!$warehouse) {
                $this->warn("   No warehouses found, skipping adjustment creation test");
                return;
            }

            // Record initial stock
            $initialStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $initialQuantity = $initialStock ? $initialStock->quantity : 0;
            $this->info("   Initial stock: {$initialQuantity}");

            // Create a test adjustment
            $adjustment = Adjustment::create([
                'date' => now(),
                'reference' => 'NO-APPROVAL-TEST-' . time(),
                'type' => 'addition',
                'warehouse_id' => $warehouse->id,
                'user_id' => auth()->id(),
                'account_id' => auth()->user()->account_id,
                'draft' => false,
                'approval_status' => 'approved', // Set as approved since no approval needed
                'approved_by' => auth()->id(),
                'approved_at' => now()
            ]);

            $this->info("   Created test adjustment ID: {$adjustment->id}");
            $this->info("   - Reference: {$adjustment->reference}");
            $this->info("   - Type: {$adjustment->type}");
            $this->info("   - Status: {$adjustment->approval_status}");

            // Manually fire the event to trigger stock update
            event(new \App\Events\AdjustmentEvent($adjustment, 'created'));

            // Check if stock was updated
            $currentStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity != $initialQuantity) {
                $this->info("   ✓ Stock updated: {$initialQuantity} → {$currentQuantity}");
            } else {
                $this->warn("   ✗ Stock not updated");
            }

            // Clean up
            $adjustment->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing adjustment creation: " . $e->getMessage());
        }
    }
}
