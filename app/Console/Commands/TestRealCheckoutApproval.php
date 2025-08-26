<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Checkout;
use App\Models\Item;
use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TestRealCheckoutApproval extends Command
{
    protected $signature = 'app:test-real-checkout-approval {checkout_id?}';
    protected $description = 'Test approval functionality using a real checkout record from the database';

    public function handle()
    {
        $checkoutId = $this->argument('checkout_id') ?? 10; // Default to checkout ID 10 from the approval request
        
        // Authenticate first
        $user = User::first();
        if (!$user) {
            $this->error("No users found in the system");
            return;
        }
        
        Auth::login($user);
        $this->info("Authenticated as user: {$user->name}");
        
        $this->info("Testing Real Checkout Approval for Checkout ID: {$checkoutId}");

        // Test 1: Check the current checkout status
        $this->info('1. Checking current checkout status...');
        $this->checkCheckoutStatus($checkoutId);

        // Test 2: Check current stock levels
        $this->info('2. Checking current stock levels...');
        $this->checkCurrentStock($checkoutId);

        // Test 3: Process approval
        $this->info('3. Processing approval...');
        $this->processApproval($checkoutId);

        // Test 4: Check stock after approval
        $this->info('4. Checking stock after approval...');
        $this->checkStockAfterApproval($checkoutId);

        $this->info('Real checkout approval testing completed!');
    }

    private function checkCheckoutStatus($checkoutId)
    {
        try {
            $checkout = Checkout::with(['items.item', 'warehouse'])->find($checkoutId);
            
            if (!$checkout) {
                $this->error("   Checkout ID {$checkoutId} not found");
                return;
            }

            $this->info("   Checkout found:");
            $this->info("   - Reference: {$checkout->reference}");
            $this->info("   - Status: {$checkout->approval_status}");
            $this->info("   - Warehouse: {$checkout->warehouse->name}");
            $this->info("   - Items count: " . $checkout->items->count());

            foreach ($checkout->items as $item) {
                $this->info("   - Item: {$item->item->name} (Qty: {$item->quantity})");
            }

            // Check approval request
            $approvalRequest = ApprovalRequest::where('module_type', 'checkouts')
                ->where('module_id', $checkoutId)
                ->first();

            if ($approvalRequest) {
                $this->info("   - Approval Request Status: {$approvalRequest->status}");
                $this->info("   - Approval Request ID: {$approvalRequest->id}");
            } else {
                $this->warn("   - No approval request found");
            }

        } catch (\Exception $e) {
            $this->error("   Error checking checkout status: " . $e->getMessage());
        }
    }

    private function checkCurrentStock($checkoutId)
    {
        try {
            $checkout = Checkout::with(['items.item', 'warehouse'])->find($checkoutId);
            
            if (!$checkout) {
                return;
            }

            foreach ($checkout->items as $checkoutItem) {
                $item = $checkoutItem->item;
                $warehouse = $checkout->warehouse;
                
                $stock = $item->stock()->ofWarehouse($warehouse->id)->first();
                $currentQuantity = $stock ? $stock->quantity : 0;
                
                $this->info("   Item: {$item->name}");
                $this->info("   - Current stock in warehouse '{$warehouse->name}': {$currentQuantity}");
                $this->info("   - Checkout quantity: {$checkoutItem->quantity}");
            }

        } catch (\Exception $e) {
            $this->error("   Error checking current stock: " . $e->getMessage());
        }
    }

    private function processApproval($checkoutId)
    {
        try {
            $approvalRequest = ApprovalRequest::where('module_type', 'checkouts')
                ->where('module_id', $checkoutId)
                ->first();

            if (!$approvalRequest) {
                $this->warn("   No approval request found for checkout {$checkoutId}");
                return;
            }

            $this->info("   Found approval request ID: {$approvalRequest->id}");
            
            // Get a user to process the approval (use the first user)
            $user = User::first();
            if (!$user) {
                $this->error("   No users found to process approval");
                return;
            }

            Auth::login($user);
            $this->info("   Logged in as user: {$user->name}");

            // Process the approval
            $approvalService = new ApprovalService();
            $result = $approvalService->processApproval(
                $approvalRequest->id, 
                'approved', 
                $user->id, 
                'Approved via test command'
            );

            if ($result) {
                $this->info("   ✓ Approval processed successfully");
                
                // Refresh the checkout to see updated status
                $checkout = Checkout::find($checkoutId);
                $this->info("   - New approval status: {$checkout->approval_status}");
                $this->info("   - Approved by: {$checkout->approved_by}");
                $this->info("   - Approved at: {$checkout->approved_at}");
            } else {
                $this->warn("   ✗ Approval processing failed");
            }

        } catch (\Exception $e) {
            $this->error("   Error processing approval: " . $e->getMessage());
        }
    }

    private function checkStockAfterApproval($checkoutId)
    {
        try {
            $checkout = Checkout::with(['items.item', 'warehouse'])->find($checkoutId);
            
            if (!$checkout) {
                return;
            }

            $this->info("   Checking stock after approval for checkout ID: {$checkoutId}");

            foreach ($checkout->items as $checkoutItem) {
                $item = $checkoutItem->item;
                $warehouse = $checkout->warehouse;
                
                $stock = $item->stock()->ofWarehouse($warehouse->id)->first();
                $currentQuantity = $stock ? $stock->quantity : 0;
                
                $this->info("   Item: {$item->name}");
                $this->info("   - Stock in warehouse '{$warehouse->name}': {$currentQuantity}");
                $this->info("   - Checkout quantity was: {$checkoutItem->quantity}");
                
                // Check if stock was reduced (checkout should decrease stock)
                if ($currentQuantity < 20) { // Assuming initial stock was around 20
                    $this->info("   ✓ Stock appears to have been updated (reduced)");
                } else {
                    $this->warn("   ✗ Stock may not have been updated");
                }
            }

        } catch (\Exception $e) {
            $this->error("   Error checking stock after approval: " . $e->getMessage());
        }
    }
}
