<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Item;
use App\Models\Stock;
use App\Models\Checkout;
use App\Models\CheckoutItem;
use App\Models\User;
use App\Models\Role;
use App\Services\ApprovalService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TestCheckoutApproval extends Command
{
    protected $signature = 'app:test-checkout-approval';
    protected $description = 'Test checkout approval flow and stock behavior';

    public function handle()
    {
        $this->info('=== TESTING CHECKOUT APPROVAL FLOW ===');
        
        // Set up test user
        $user = User::first();
        if (!$user) {
            $this->error('No users found');
            return;
        }
        Auth::login($user);
        
        // Get a test item with sufficient stock
        $item = Item::first();
        if (!$item) {
            $this->error('No items found');
            return;
        }
        
        $this->info("Testing with item: {$item->name} (ID: {$item->id})");
        
        // Check initial stock
        $initialStock = Stock::where('item_id', $item->id)->first();
        $initialQuantity = $initialStock ? $initialStock->quantity : 0;
        $this->info("Initial stock quantity: {$initialQuantity}");
        
        if ($initialQuantity < 10) {
            $this->warn("Item has low stock ({$initialQuantity}), may not be suitable for checkout test");
        }
        
        // Test 1: Check if checkout requires approval
        $this->info("\n--- Testing Approval Requirement ---");
        $approvalService = new ApprovalService();
        $approvalResult = $approvalService->requiresApproval($user->id, 'checkouts');
        $this->info("Approval result: " . json_encode($approvalResult));
        
        if ($approvalResult['requires'] ?? false) {
            $this->info("✅ Checkouts require approval for this user");
            $this->info("Approver role: " . ($approvalResult['approver_role_name'] ?? 'Unknown'));
        } else {
            $this->info("ℹ️ Checkouts do NOT require approval for this user");
        }
        
        // Test 2: Check checkout table structure
        $this->info("\n--- Checking Checkout Table Structure ---");
        $this->checkCheckoutTableStructure();
        
        // Test 3: Check Checkout model
        $this->info("\n--- Checking Checkout Model ---");
        $this->checkCheckoutModel();
        
        // Test 4: Check if there are any checkout event listeners
        $this->info("\n--- Checking Checkout Event Listeners ---");
        $this->checkCheckoutEventListeners();
        
        // Test 5: Test stock protection for unapproved checkouts
        $this->info("\n--- Testing Stock Protection ---");
        $this->testStockProtection($item, $initialQuantity);
        
        $this->info("\n=== TEST COMPLETE ===");
    }
    
    private function checkCheckoutTableStructure()
    {
        try {
            $columns = DB::select("SHOW COLUMNS FROM checkouts");
            $columnNames = array_column($columns, 'Field');
            
            $this->info("Checkout table columns: " . implode(', ', $columnNames));
            
            // Check for approval-related columns
            $approvalColumns = ['approved_by', 'approved_at', 'approval_status'];
            $missingColumns = [];
            
            foreach ($approvalColumns as $col) {
                if (!in_array($col, $columnNames)) {
                    $missingColumns[] = $col;
                }
            }
            
            if (empty($missingColumns)) {
                $this->info("✅ All approval columns present");
            } else {
                $this->warn("⚠️ Missing approval columns: " . implode(', ', $missingColumns));
            }
            
        } catch (\Exception $e) {
            $this->error("❌ Error checking checkout table: " . $e->getMessage());
        }
    }
    
    private function checkCheckoutModel()
    {
        try {
            $checkout = new Checkout();
            $fillable = $checkout->getFillable();
            
            $this->info("Checkout model fillable fields: " . implode(', ', $fillable));
            
            // Check for approval-related methods
            $reflection = new \ReflectionClass($checkout);
            $methods = $reflection->getMethods(\ReflectionMethod::IS_PUBLIC);
            $methodNames = array_column($methods, 'name');
            
            $approvalMethods = ['isApproved', 'isPendingApproval', 'isRejected'];
            $missingMethods = [];
            
            foreach ($approvalMethods as $method) {
                if (!in_array($method, $methodNames)) {
                    $missingMethods[] = $method;
                }
            }
            
            if (empty($missingMethods)) {
                $this->info("✅ All approval methods present");
            } else {
                $this->warn("⚠️ Missing approval methods: " . implode(', ', $missingMethods));
            }
            
        } catch (\Exception $e) {
            $this->error("❌ Error checking checkout model: " . $e->getMessage());
        }
    }
    
    private function checkCheckoutEventListeners()
    {
        try {
            // Check if CheckoutEventListener exists
            if (class_exists('App\Listeners\CheckoutEventListener')) {
                $this->info("✅ CheckoutEventListener exists");
                
                // Check if it has stock update logic
                $listener = new \App\Listeners\CheckoutEventListener();
                $reflection = new \ReflectionClass($listener);
                $methods = $reflection->getMethods(\ReflectionMethod::IS_PRIVATE);
                $methodNames = array_column($methods, 'name');
                
                if (in_array('created', $methodNames)) {
                    $this->info("✅ CheckoutEventListener has 'created' method");
                } else {
                    $this->warn("⚠️ CheckoutEventListener missing 'created' method");
                }
                
            } else {
                $this->warn("⚠️ CheckoutEventListener not found");
            }
            
        } catch (\Exception $e) {
            $this->error("❌ Error checking checkout event listeners: " . $e->getMessage());
        }
    }

    private function testStockProtection($item, $initialQuantity)
    {
        try {
            $this->info("Creating a pending checkout (unapproved) for item: {$item->name}");
            
            // Create checkout with pending status
            $checkout = Checkout::create([
                'date' => now()->format('Y-m-d'),
                'contact_id' => 1,
                'warehouse_id' => 1,
                'reference' => 'TEST-STOCK-' . time(),
                'draft' => false,
                'user_id' => auth()->id(),
                'approval_status' => 'pending',
                'approved_by' => null,
                'approved_at' => null,
                'approval_notes' => 'Test pending checkout'
            ]);
            
            // Create checkout item
            CheckoutItem::create([
                'checkout_id' => $checkout->id,
                'item_id' => $item->id,
                'quantity' => 5,
                'price' => 0,
                'unit_id' => 1,
                'weight' => 0,
                'warehouse_id' => 1
            ]);
            
            $this->info("✅ Pending checkout created with ID: {$checkout->id}");
            $this->info("Approval status: {$checkout->approval_status}");
            
            // Check stock after pending checkout
            $stockAfterPending = Stock::where('item_id', $item->id)->first();
            $stockQuantityAfterPending = $stockAfterPending ? $stockAfterPending->quantity : 0;
            $this->info("Stock after pending checkout: {$stockQuantityAfterPending}");
            
            if ($stockQuantityAfterPending === $initialQuantity) {
                $this->info("✅ SUCCESS: Stock unchanged after pending checkout");
            } else {
                $this->error("❌ FAILED: Stock changed after pending checkout!");
                $this->error("Expected: {$initialQuantity}, Got: {$stockQuantityAfterPending}");
            }
            
            // Clean up test data
            $checkout->items()->delete();
            $checkout->delete();
            $this->info("Test data cleaned up");
            
        } catch (\Exception $e) {
            $this->error("❌ Error testing stock protection: " . $e->getMessage());
        }
    }
}
