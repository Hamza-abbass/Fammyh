<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Item;
use App\Models\Warehouse;
use App\Models\Adjustment;
use App\Models\Role;
use App\Services\ApprovalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

class TestAdjustmentApprovalSystem extends Command
{
    protected $signature = 'app:test-adjustment-approval-system';
    protected $description = 'Test the adjustment approval system to verify it\'s working correctly';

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
        
        $this->info('Testing Adjustment Approval System...');

        // Test 1: Check if approval is required for current user
        $this->info('1. Checking if approval is required...');
        $this->checkApprovalRequirement();

        // Test 2: Create a test adjustment to see the approval flow
        $this->info('2. Testing adjustment creation with approval...');
        $this->testAdjustmentCreation();

        $this->info('Adjustment approval system testing completed!');
    }

    private function checkApprovalRequirement()
    {
        try {
            $approvalService = new ApprovalService();
            $result = $approvalService->requiresApproval(auth()->id(), 'adjustments');
            
            $this->info("   Approval requirement result: " . json_encode($result));
            
            if ($result['requires'] ?? false) {
                $this->info("   ✓ Approval is required for adjustments");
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
                'reference' => 'TEST-ADJUSTMENT-' . time(),
                'type' => 'addition',
                'warehouse_id' => $warehouse->id,
                'user_id' => auth()->id(),
                'account_id' => auth()->user()->account_id,
                'draft' => false,
                'approval_status' => 'pending',
                'approval_notes' => 'Test adjustment awaiting approval'
            ]);

            $this->info("   Created test adjustment ID: {$adjustment->id}");
            $this->info("   - Reference: {$adjustment->reference}");
            $this->info("   - Type: {$adjustment->type}");
            $this->info("   - Status: {$adjustment->approval_status}");

            // Check if stock is unchanged (should be protected)
            $currentStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity == $initialQuantity) {
                $this->info("   ✓ Stock unchanged for pending adjustment (protected)");
            } else {
                $this->warn("   ✗ Stock changed for pending adjustment (not protected)");
            }

            // Clean up
            $adjustment->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing adjustment creation: " . $e->getMessage());
        }
    }
}
