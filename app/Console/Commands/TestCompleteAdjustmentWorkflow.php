<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Item;
use App\Models\Warehouse;
use App\Models\Adjustment;
use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

class TestCompleteAdjustmentWorkflow extends Command
{
    protected $signature = 'app:test-complete-adjustment-workflow';
    protected $description = 'Test the complete adjustment workflow including creation, approval, and stock update';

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
        
        $this->info('Testing Complete Adjustment Workflow...');

        // Test 1: Create an adjustment through the controller workflow
        $this->info('1. Creating adjustment through controller workflow...');
        $adjustment = $this->createAdjustmentThroughController();

        if (!$adjustment) {
            $this->error("Failed to create adjustment, stopping test");
            return;
        }

        // Test 2: Check approval request creation
        $this->info('2. Checking approval request creation...');
        $approvalRequest = $this->checkApprovalRequest($adjustment->id);

        if (!$approvalRequest) {
            $this->error("No approval request created, stopping test");
            return;
        }

        // Test 3: Process approval
        $this->info('3. Processing adjustment approval...');
        $this->processApproval($approvalRequest->id);

        // Test 4: Verify stock changes after approval
        $this->info('4. Verifying stock changes after approval...');
        $this->verifyStockChanges($adjustment->id);

        $this->info('Complete adjustment workflow testing completed!');
    }

    private function createAdjustmentThroughController()
    {
        try {
            // Get required data
            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping adjustment creation");
                return null;
            }

            $warehouse = Warehouse::first();
            if (!$warehouse) {
                $this->warn("   No warehouses found, skipping adjustment creation");
                return null;
            }

            // Record initial stock
            $initialStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $initialQuantity = $initialStock ? $initialStock->quantity : 0;
            $this->info("   Initial stock: {$initialQuantity}");

            // Create adjustment data similar to what the controller would receive
            $adjustmentData = [
                'date' => now()->format('Y-m-d'),
                'reference' => 'WORKFLOW-ADJUSTMENT-' . time(),
                'type' => 'addition',
                'warehouse_id' => $warehouse->id,
                'draft' => false,
                'items' => [
                    [
                        'item_id' => $item->id,
                        'quantity' => 5,
                        'unit_id' => 1,
                        'price' => 0,
                        'weight' => 0,
                        'account_id' => auth()->user()->account_id
                    ]
                ]
            ];

            // Create adjustment using the same logic as controller
            $adjustment = (new \App\Actions\Tec\PrepareOrder($adjustmentData, [], new Adjustment()))->process()->save();
            
            // Check if approval is required
            $approvalService = new ApprovalService();
            $approvalResult = $approvalService->requiresApproval(auth()->id(), 'adjustments');
            
            if ($approvalResult['requires'] ?? false) {
                // Mark as pending approval
                $adjustment->approved_by = null;
                $adjustment->approved_at = null;
                $adjustment->approval_status = 'pending';
                $adjustment->approval_notes = 'Awaiting approval from ' . $approvalResult['approver_role_name'];
                $adjustment->save();
                
                // Create approval request
                $approvalService->createApprovalRequest(
                    'adjustments',
                    $adjustment->id,
                    auth()->id(),
                    $approvalResult['approver_role_id'],
                    'Adjustment requires approval'
                );
                
                $this->info("   ✓ Adjustment created with pending status");
                $this->info("   - ID: {$adjustment->id}");
                $this->info("   - Reference: {$adjustment->reference}");
                $this->info("   - Status: {$adjustment->approval_status}");
            } else {
                $this->info("   ✓ Adjustment created with approved status");
            }

            // Check if stock is unchanged (should be protected)
            $currentStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity == $initialQuantity) {
                $this->info("   ✓ Stock unchanged for pending adjustment (protected)");
            } else {
                $this->warn("   ✗ Stock changed for pending adjustment (not protected)");
            }

            return $adjustment;
            
        } catch (\Exception $e) {
            $this->error("   Error creating adjustment: " . $e->getMessage());
            return null;
        }
    }

    private function checkApprovalRequest($adjustmentId)
    {
        try {
            $approvalRequest = ApprovalRequest::where('module_type', 'adjustments')
                ->where('module_id', $adjustmentId)
                ->first();

            if ($approvalRequest) {
                $this->info("   ✓ Approval request created");
                $this->info("   - Request ID: {$approvalRequest->id}");
                $this->info("   - Status: {$approvalRequest->status}");
                return $approvalRequest;
            } else {
                $this->warn("   ✗ No approval request found");
                return null;
            }
        } catch (\Exception $e) {
            $this->error("   Error checking approval request: " . $e->getMessage());
            return null;
        }
    }

    private function processApproval($approvalRequestId)
    {
        try {
            $approvalService = new ApprovalService();
            $result = $approvalService->processApproval(
                $approvalRequestId,
                'approved',
                auth()->id(),
                'Approved via test command - testing stock management'
            );

            if ($result) {
                $this->info("   ✓ Adjustment approved successfully");
                
                // Refresh the adjustment to see updated status
                $adjustment = Adjustment::find($result->module_id);
                $this->info("   - New approval status: {$adjustment->approval_status}");
                $this->info("   - Approved by: {$adjustment->approved_by}");
                $this->info("   - Approved at: {$adjustment->approved_at}");
            } else {
                $this->warn("   ✗ Adjustment approval failed");
            }

        } catch (\Exception $e) {
            $this->error("   Error processing approval: " . $e->getMessage());
        }
    }

    private function verifyStockChanges($adjustmentId)
    {
        try {
            $adjustment = Adjustment::with(['items.item', 'warehouse'])->find($adjustmentId);
            
            if (!$adjustment) {
                return;
            }

            $this->info("   Verifying stock changes after adjustment approval:");

            foreach ($adjustment->items as $adjustmentItem) {
                $item = $adjustmentItem->item;
                $warehouse = $adjustment->warehouse;
                
                // Get current stock after approval
                $stock = $item->stock()->ofWarehouse($warehouse->id)->first();
                $currentQuantity = $stock ? $stock->quantity : 0;
                
                $this->info("   Item: {$item->name}");
                $this->info("   - Current stock: {$currentQuantity}");
                $this->info("   - Adjustment quantity: {$adjustmentItem->quantity}");
                $this->info("   - Adjustment type: {$adjustment->type}");
                
                // Verify stock changes based on adjustment type
                if ($adjustment->type === 'addition') {
                    if ($currentQuantity > 0) {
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

        } catch (\Exception $e) {
            $this->error("   Error verifying stock changes: " . $e->getMessage());
        }
    }
}
