<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Transfer;
use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

class TestCompleteTransferApproval extends Command
{
    protected $signature = 'app:test-complete-transfer-approval {transfer_id?}';
    protected $description = 'Test complete transfer functionality by approving a pending transfer and verifying stock management';

    public function handle()
    {
        $transferId = $this->argument('transfer_id') ?? 8; // Default to transfer ID 8 from the approval request
        
        // Authenticate first
        $user = User::first();
        if (!$user) {
            $this->error("No users found in the system");
            return;
        }
        
        Auth::login($user);
        $this->info("Authenticated as user: {$user->name}");
        
        $this->info("Testing Complete Transfer Functionality for Transfer ID: {$transferId}");

        // Test 1: Check current transfer status and details
        $this->info('1. Checking current transfer status...');
        $this->checkTransferStatus($transferId);

        // Test 2: Check current stock levels in both warehouses
        $this->info('2. Checking current stock levels...');
        $this->checkCurrentStock($transferId);

        // Test 3: Process transfer approval
        $this->info('3. Processing transfer approval...');
        $this->processTransferApproval($transferId);

        // Test 4: Verify stock changes after approval
        $this->info('4. Verifying stock changes after approval...');
        $this->verifyStockChanges($transferId);

        $this->info('Complete transfer functionality testing completed!');
    }

    private function checkTransferStatus($transferId)
    {
        try {
            $transfer = Transfer::with(['items.item', 'fromWarehouse', 'toWarehouse'])->find($transferId);
            
            if (!$transfer) {
                $this->error("   Transfer ID {$transferId} not found");
                return;
            }

            $this->info("   Transfer found:");
            $this->info("   - Reference: {$transfer->reference}");
            $this->info("   - Status: {$transfer->approval_status}");
            $this->info("   - From Warehouse: {$transfer->fromWarehouse->name}");
            $this->info("   - To Warehouse: {$transfer->toWarehouse->name}");
            $this->info("   - Date: {$transfer->date}");
            $this->info("   - Items count: " . $transfer->items->count());

            foreach ($transfer->items as $item) {
                $this->info("   - Item: {$item->item->name} (Qty: {$item->quantity})");
            }

            // Check approval request
            $approvalRequest = ApprovalRequest::where('module_type', 'transfers')
                ->where('module_id', $transferId)
                ->first();

            if ($approvalRequest) {
                $this->info("   - Approval Request Status: {$approvalRequest->status}");
                $this->info("   - Approval Request ID: {$approvalRequest->id}");
            } else {
                $this->warn("   - No approval request found");
            }

        } catch (\Exception $e) {
            $this->error("   Error checking transfer status: " . $e->getMessage());
        }
    }

    private function checkCurrentStock($transferId)
    {
        try {
            $transfer = Transfer::with(['items.item', 'fromWarehouse', 'toWarehouse'])->find($transferId);
            
            if (!$transfer) {
                return;
            }

            $this->info("   Checking stock levels before transfer approval:");

            foreach ($transfer->items as $transferItem) {
                $item = $transferItem->item;
                $fromWarehouse = $transfer->fromWarehouse;
                $toWarehouse = $transfer->toWarehouse;
                
                // Check stock in FROM warehouse
                $fromStock = $item->stock()->ofWarehouse($fromWarehouse->id)->first();
                $fromQuantity = $fromStock ? $fromStock->quantity : 0;
                
                // Check stock in TO warehouse
                $toStock = $item->stock()->ofWarehouse($toWarehouse->id)->first();
                $toQuantity = $toStock ? $toStock->quantity : 0;
                
                $this->info("   Item: {$item->name}");
                $this->info("   - FROM warehouse '{$fromWarehouse->name}': {$fromQuantity}");
                $this->info("   - TO warehouse '{$toWarehouse->name}': {$toQuantity}");
                $this->info("   - Transfer quantity: {$transferItem->quantity}");
                
                // Store initial values for comparison
                $transferItem->initial_from_stock = $fromQuantity;
                $transferItem->initial_to_stock = $toQuantity;
            }

        } catch (\Exception $e) {
            $this->error("   Error checking current stock: " . $e->getMessage());
        }
    }

    private function processTransferApproval($transferId)
    {
        try {
            $approvalRequest = ApprovalRequest::where('module_type', 'transfers')
                ->where('module_id', $transferId)
                ->first();

            if (!$approvalRequest) {
                $this->warn("   No approval request found for transfer {$transferId}");
                return;
            }

            $this->info("   Found approval request ID: {$approvalRequest->id}");
            
            // Process the approval
            $approvalService = new ApprovalService();
            $result = $approvalService->processApproval(
                $approvalRequest->id, 
                'approved', 
                Auth::id(), 
                'Approved via test command - testing stock management'
            );

            if ($result) {
                $this->info("   ✓ Transfer approved successfully");
                
                // Refresh the transfer to see updated status
                $transfer = Transfer::find($transferId);
                $this->info("   - New approval status: {$transfer->approval_status}");
                $this->info("   - Approved by: {$transfer->approved_by}");
                $this->info("   - Approved at: {$transfer->approved_at}");
            } else {
                $this->warn("   ✗ Transfer approval failed");
            }

        } catch (\Exception $e) {
            $this->error("   Error processing transfer approval: " . $e->getMessage());
        }
    }

    private function verifyStockChanges($transferId)
    {
        try {
            $transfer = Transfer::with(['items.item', 'fromWarehouse', 'toWarehouse'])->find($transferId);
            
            if (!$transfer) {
                return;
            }

            $this->info("   Verifying stock changes after transfer approval:");

            foreach ($transfer->items as $transferItem) {
                $item = $transferItem->item;
                $fromWarehouse = $transfer->fromWarehouse;
                $toWarehouse = $transfer->toWarehouse;
                
                // Get current stock after approval
                $fromStock = $item->stock()->ofWarehouse($fromWarehouse->id)->first();
                $toStock = $item->stock()->ofWarehouse($toWarehouse->id)->first();
                
                $currentFromQuantity = $fromStock ? $fromStock->quantity : 0;
                $currentToQuantity = $toStock ? $toStock->quantity : 0;
                
                // Get initial values (stored in previous method)
                $initialFromQuantity = $transferItem->initial_from_stock ?? 0;
                $initialToQuantity = $transferItem->initial_to_stock ?? 0;
                
                $this->info("   Item: {$item->name}");
                $this->info("   - FROM warehouse '{$fromWarehouse->name}':");
                $this->info("     Before: {$initialFromQuantity} → After: {$currentFromQuantity}");
                
                $this->info("   - TO warehouse '{$toWarehouse->name}':");
                $this->info("     Before: {$initialToQuantity} → After: {$currentToQuantity}");
                
                // Verify the stock changes
                $expectedFromQuantity = $initialFromQuantity - $transferItem->quantity;
                $expectedToQuantity = $initialToQuantity + $transferItem->quantity;
                
                if ($currentFromQuantity == $expectedFromQuantity) {
                    $this->info("     ✓ FROM warehouse stock correctly reduced");
                } else {
                    $this->warn("     ✗ FROM warehouse stock not correctly reduced");
                    $this->warn("       Expected: {$expectedFromQuantity}, Got: {$currentFromQuantity}");
                }
                
                if ($currentToQuantity == $expectedToQuantity) {
                    $this->info("     ✓ TO warehouse stock correctly increased");
                } else {
                    $this->warn("     ✗ TO warehouse stock not correctly increased");
                    $this->warn("       Expected: {$expectedToQuantity}, Got: {$currentToQuantity}");
                }
                
                // Summary
                $this->info("   - Transfer Summary:");
                $this->info("     Quantity moved: {$transferItem->quantity}");
                $this->info("     FROM warehouse change: {$initialFromQuantity} → {$currentFromQuantity} (Δ: " . ($currentFromQuantity - $initialFromQuantity) . ")");
                $this->info("     TO warehouse change: {$initialToQuantity} → {$currentToQuantity} (Δ: " . ($currentToQuantity - $initialToQuantity) . ")");
            }

        } catch (\Exception $e) {
            $this->error("   Error verifying stock changes: " . $e->getMessage());
        }
    }
}
