<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Item;
use App\Models\Stock;
use App\Models\Adjustment;
use App\Models\AdjustmentItem;
use App\Models\User;
use App\Models\Role;
use App\Services\ApprovalService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TestAdjustmentApproval extends Command
{
    protected $signature = 'app:test-adjustment-approval';
    protected $description = 'Test adjustment approval flow and stock behavior';

    public function handle()
    {
        $this->info('=== TESTING ADJUSTMENT APPROVAL FLOW ===');
        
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
        
        // Test 1: Check if adjustment requires approval
        $this->info("\n--- Testing Approval Requirement ---");
        $approvalService = new ApprovalService();
        $approvalResult = $approvalService->requiresApproval($user->id, 'adjustments');
        $this->info("Approval result: " . json_encode($approvalResult));
        
        if ($approvalResult['requires'] ?? false) {
            $this->info("✅ Adjustments require approval for this user");
            $this->info("Approver role: " . ($approvalResult['approver_role_name'] ?? 'Unknown'));
        } else {
            $this->info("ℹ️ Adjustments do NOT require approval for this user");
        }
        
        // Test 2: Check adjustment table structure
        $this->info("\n--- Checking Adjustment Table Structure ---");
        $this->checkAdjustmentTableStructure();
        
        // Test 3: Check Adjustment model
        $this->info("\n--- Checking Adjustment Model ---");
        $this->checkAdjustmentModel();
        
        // Test 4: Check if there are any adjustment event listeners
        $this->info("\n--- Checking Adjustment Event Listeners ---");
        $this->checkAdjustmentEventListeners();
        
        // Test 5: Test stock protection for unapproved adjustments
        $this->info("\n--- Testing Stock Protection ---");
        $this->testStockProtection($item, $initialQuantity);
        
        $this->info("\n=== TEST COMPLETE ===");
    }
    
    private function checkAdjustmentTableStructure()
    {
        try {
            $columns = DB::select("SHOW COLUMNS FROM adjustments");
            $columnNames = array_column($columns, 'Field');
            
            $this->info("Adjustment table columns: " . implode(', ', $columnNames));
            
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
            $this->error("❌ Error checking adjustment table: " . $e->getMessage());
        }
    }
    
    private function checkAdjustmentModel()
    {
        try {
            $adjustment = new Adjustment();
            $fillable = $adjustment->getFillable();
            
            $this->info("Adjustment model fillable fields: " . implode(', ', $fillable));
            
            // Check for approval-related methods
            $reflection = new \ReflectionClass($adjustment);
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
            $this->error("❌ Error checking adjustment model: " . $e->getMessage());
        }
    }
    
    private function checkAdjustmentEventListeners()
    {
        try {
            // Check if AdjustmentEventListener exists
            if (class_exists('App\Listeners\AdjustmentEventListener')) {
                $this->info("✅ AdjustmentEventListener exists");
                
                // Check if it has stock update logic
                $listener = new \App\Listeners\AdjustmentEventListener();
                $reflection = new \ReflectionClass($listener);
                $methods = $reflection->getMethods(\ReflectionMethod::IS_PRIVATE);
                $methodNames = array_column($methods, 'name');
                
                if (in_array('created', $methodNames)) {
                    $this->info("✅ AdjustmentEventListener has 'created' method");
                } else {
                    $this->warn("⚠️ AdjustmentEventListener missing 'created' method");
                }
                
            } else {
                $this->warn("⚠️ AdjustmentEventListener not found");
            }
            
        } catch (\Exception $e) {
            $this->error("❌ Error checking adjustment event listeners: " . $e->getMessage());
        }
    }
    
    private function testStockProtection($item, $initialQuantity)
    {
        try {
            $this->info("Creating a pending adjustment (unapproved) for item: {$item->name}");
            
            // Create adjustment with pending status (if adjustment supports it)
            $adjustment = Adjustment::create([
                'date' => now()->format('Y-m-d'),
                'warehouse_id' => 1,
                'reference' => 'TEST-ADJ-' . time(),
                'type' => 'damage',
                'draft' => false,
                'user_id' => auth()->id(),
                'approval_status' => 'pending', // This might fail if column doesn't exist
                'approved_by' => null,
                'approved_at' => null,
                'approval_notes' => 'Test pending adjustment'
            ]);
            
            // Create adjustment item
            AdjustmentItem::create([
                'adjustment_id' => $adjustment->id,
                'item_id' => $item->id,
                'quantity' => 3,
                'unit_id' => 1,
                'warehouse_id' => 1,
                'type' => 'damage'
            ]);
            
            $this->info("✅ Pending adjustment created with ID: {$adjustment->id}");
            $this->info("Approval status: " . ($adjustment->approval_status ?? 'N/A'));
            
            // Check stock after pending adjustment
            $stockAfterPending = Stock::where('item_id', $item->id)->first();
            $stockQuantityAfterPending = $stockAfterPending ? $stockAfterPending->quantity : 0;
            $this->info("Stock after pending adjustment: {$stockQuantityAfterPending}");
            
            if ($stockQuantityAfterPending === $initialQuantity) {
                $this->info("✅ SUCCESS: Stock unchanged after pending adjustment");
            } else {
                $this->error("❌ FAILED: Stock changed after pending adjustment!");
                $this->error("Expected: {$initialQuantity}, Got: {$stockQuantityAfterPending}");
            }
            
            // Clean up test data
            $adjustment->items()->delete();
            $adjustment->delete();
            $this->info("Test data cleaned up");
            
        } catch (\Exception $e) {
            $this->error("❌ Error testing stock protection: " . $e->getMessage());
            
            // This might help us understand what's missing
            if (strpos($e->getMessage(), 'approval_status') !== false) {
                $this->warn("⚠️ The adjustment table is missing the approval_status column");
            }
        }
    }
}