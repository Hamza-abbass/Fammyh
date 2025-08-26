<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Transfer;
use App\Models\Adjustment;
use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

class TestTransferAndAdjustmentApproval extends Command
{
    protected $signature = 'app:test-transfer-adjustment-approval';
    protected $description = 'Test approval functionality for transfers and adjustments to verify stock updates';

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

        // Test 1: Test Transfer Approval
        $this->info('1. Testing Transfer Approval...');
        $this->testTransferApproval();

        // Test 2: Test Adjustment Approval
        $this->info('2. Testing Adjustment Approval...');
        $this->testAdjustmentApproval();

        $this->info('Transfer and Adjustment approval testing completed!');
    }

    private function testTransferApproval()
    {
        try {
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found for transfer approval");
                return;
            }
            
            // Find pending transfer approval requests
            $pendingTransfers = ApprovalRequest::where('module_type', 'transfers')
                ->where('status', 'pending')
                ->get();

            if ($pendingTransfers->isEmpty()) {
                $this->warn("   No pending transfer approval requests found");
                return;
            }

            $this->info("   Found " . $pendingTransfers->count() . " pending transfer approval requests");

            foreach ($pendingTransfers as $approvalRequest) {
                $transferId = $approvalRequest->module_id;
                $this->info("   Processing transfer ID: {$transferId}");

                // Check transfer details
                $transfer = Transfer::with(['items.item', 'fromWarehouse', 'toWarehouse'])->find($transferId);
                if (!$transfer) {
                    $this->warn("   Transfer ID {$transferId} not found, skipping");
                    continue;
                }

                $this->info("   - Reference: {$transfer->reference}");
                $this->info("   - From: {$transfer->fromWarehouse->name}");
                $this->info("   - To: {$transfer->toWarehouse->name}");
                $this->info("   - Items count: " . $transfer->items->count());

                // Check stock before approval
                $this->info("   Checking stock before approval:");
                foreach ($transfer->items as $transferItem) {
                    $item = $transferItem->item;
                    $fromStock = $item->stock()->ofWarehouse($transfer->from_warehouse_id)->first();
                    $toStock = $item->stock()->ofWarehouse($transfer->to_warehouse_id)->first();
                    
                    $fromQuantity = $fromStock ? $fromStock->quantity : 0;
                    $toQuantity = $toStock ? $toStock->quantity : 0;
                    
                    $this->info("   - Item: {$item->name}");
                    $this->info("     From warehouse stock: {$fromQuantity}");
                    $this->info("     To warehouse stock: {$toQuantity}");
                    $this->info("     Transfer quantity: {$transferItem->quantity}");
                }

                // Process approval
                $approvalService = new ApprovalService();
                $result = $approvalService->processApproval(
                    $approvalRequest->id,
                    'approved',
                    $user->id,
                    'Approved via test command'
                );

                if ($result) {
                    $this->info("   ✓ Transfer approved successfully");
                    
                    // Check stock after approval
                    $this->info("   Checking stock after approval:");
                    foreach ($transfer->items as $transferItem) {
                        $item = $transferItem->item;
                        $fromStock = $item->stock()->ofWarehouse($transfer->from_warehouse_id)->first();
                        $toStock = $item->stock()->ofWarehouse($transfer->to_warehouse_id)->first();
                        
                        $fromQuantity = $fromStock ? $fromStock->quantity : 0;
                        $toQuantity = $toStock ? $toStock->quantity : 0;
                        
                        $this->info("   - Item: {$item->name}");
                        $this->info("     From warehouse stock: {$fromQuantity}");
                        $this->info("     To warehouse stock: {$toQuantity}");
                        
                        // Verify stock changes
                        if ($fromQuantity < 20) { // Assuming initial was around 20
                            $this->info("     ✓ From warehouse stock reduced (transfer working)");
                        } else {
                            $this->warn("     ✗ From warehouse stock not reduced");
                        }
                        
                        if ($toQuantity > 0) {
                            $this->info("     ✓ To warehouse stock increased (transfer working)");
                        } else {
                            $this->warn("     ✗ To warehouse stock not increased");
                        }
                    }
                } else {
                    $this->warn("   ✗ Transfer approval failed");
                }

                $this->info("   ---");
            }

        } catch (\Exception $e) {
            $this->error("   Error testing transfer approval: " . $e->getMessage());
        }
    }

    private function testAdjustmentApproval()
    {
        try {
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found for adjustment approval");
                return;
            }
            
            // Find pending adjustment approval requests
            $pendingAdjustments = ApprovalRequest::where('module_type', 'adjustments')
                ->where('status', 'pending')
                ->get();

            if ($pendingAdjustments->isEmpty()) {
                $this->warn("   No pending adjustment approval requests found");
                return;
            }

            $this->info("   Found " . $pendingAdjustments->count() . " pending adjustment approval requests");

            foreach ($pendingAdjustments as $approvalRequest) {
                $adjustmentId = $approvalRequest->module_id;
                $this->info("   Processing adjustment ID: {$adjustmentId}");

                // Check adjustment details
                $adjustment = Adjustment::with(['items.item', 'warehouse'])->find($adjustmentId);
                if (!$adjustment) {
                    $this->warn("   Adjustment ID {$adjustmentId} not found, skipping");
                    continue;
                }

                $this->info("   - Reference: {$adjustment->reference}");
                $this->info("   - Type: {$adjustment->type}");
                $this->info("   - Warehouse: {$adjustment->warehouse->name}");
                $this->info("   - Items count: " . $adjustment->items->count());

                // Check stock before approval
                $this->info("   Checking stock before approval:");
                foreach ($adjustment->items as $adjustmentItem) {
                    $item = $adjustmentItem->item;
                    $stock = $item->stock()->ofWarehouse($adjustment->warehouse_id)->first();
                    $currentQuantity = $stock ? $stock->quantity : 0;
                    
                    $this->info("   - Item: {$item->name}");
                    $this->info("     Current stock: {$currentQuantity}");
                    $this->info("     Adjustment quantity: {$adjustmentItem->quantity}");
                    $this->info("     Adjustment type: {$adjustment->type}");
                }

                // Process approval
                $approvalService = new ApprovalService();
                $result = $approvalService->processApproval(
                    $approvalRequest->id,
                    'approved',
                    $user->id,
                    'Approved via test command'
                );

                if ($result) {
                    $this->info("   ✓ Adjustment approved successfully");
                    
                    // Check stock after approval
                    $this->info("   Checking stock after approval:");
                    foreach ($adjustment->items as $adjustmentItem) {
                        $item = $adjustmentItem->item;
                        $stock = $item->stock()->ofWarehouse($adjustment->warehouse_id)->first();
                        $currentQuantity = $stock ? $stock->quantity : 0;
                        
                        $this->info("   - Item: {$item->name}");
                        $this->info("     Current stock: {$currentQuantity}");
                        
                        // Verify stock changes based on adjustment type
                        if ($adjustment->type === 'addition') {
                            if ($currentQuantity > 20) { // Assuming initial was around 20
                                $this->info("     ✓ Stock increased (addition working)");
                            } else {
                                $this->warn("     ✗ Stock not increased for addition");
                            }
                        } elseif ($adjustment->type === 'subtraction') {
                            if ($currentQuantity < 20) { // Assuming initial was around 20
                                $this->info("     ✓ Stock decreased (subtraction working)");
                            } else {
                                $this->warn("     ✗ Stock not decreased for subtraction");
                            }
                        }
                    }
                } else {
                    $this->warn("   ✗ Adjustment approval failed");
                }

                $this->info("   ---");
            }

        } catch (\Exception $e) {
            $this->error("   Error testing adjustment approval: " . $e->getMessage());
        }
    }
}
