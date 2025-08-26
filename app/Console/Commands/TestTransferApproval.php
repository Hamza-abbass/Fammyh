<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Item;
use App\Models\Role;
use App\Models\Transfer;
use App\Models\TransferItem;
use App\Models\Warehouse;
use App\Services\ApprovalService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TestTransferApproval extends Command
{
    protected $signature = 'app:test-transfer-approval';
    protected $description = 'Test the transfer approval flow and stock behavior';

    public function handle()
    {
        $this->info('Testing Transfer Approval System...');

        // Test 1: Check if approval is required
        $this->info('1. Testing approval requirement...');
        $this->testApprovalRequirement();

        // Test 2: Check transfer table structure
        $this->info('2. Testing transfer table structure...');
        $this->testTransferTableStructure();

        // Test 3: Check Transfer model methods
        $this->info('3. Testing Transfer model methods...');
        $this->testTransferModelMethods();

        // Test 4: Check TransferEventListener existence
        $this->info('4. Testing TransferEventListener...');
        $this->testTransferEventListener();

        // Test 5: Test stock protection for unapproved transfers
        $this->info('5. Testing stock protection for unapproved transfers...');
        $this->testStockProtection();

        $this->info('Transfer approval testing completed!');
    }

    private function testApprovalRequirement()
    {
        try {
            $approvalService = new ApprovalService();
            $result = $approvalService->requiresApproval(1, 'transfers');
            $this->info("   Approval requirement result: " . json_encode($result));
        } catch (\Exception $e) {
            $this->error("   Error testing approval requirement: " . $e->getMessage());
        }
    }

    private function testTransferTableStructure()
    {
        try {
            $columns = DB::select("SHOW COLUMNS FROM transfers");
            $columnNames = array_column($columns, 'Field');
            
            $this->info("   Transfer table columns: " . implode(', ', $columnNames));
            
            $requiredColumns = ['approval_status', 'approval_notes'];
            foreach ($requiredColumns as $column) {
                if (in_array($column, $columnNames)) {
                    $this->info("   ✓ Column '{$column}' exists");
                } else {
                    $this->warn("   ✗ Column '{$column}' missing");
                }
            }
        } catch (\Exception $e) {
            $this->error("   Error checking transfer table structure: " . $e->getMessage());
        }
    }

    private function testTransferModelMethods()
    {
        try {
            $transfer = new Transfer();
            
            // Check if approval fields are fillable
            $fillable = $transfer->getFillable();
            $this->info("   Transfer fillable fields: " . implode(', ', $fillable));
            
            $requiredFields = ['approval_status', 'approval_notes'];
            foreach ($requiredFields as $field) {
                if (in_array($field, $fillable)) {
                    $this->info("   ✓ Field '{$field}' is fillable");
                } else {
                    $this->warn("   ✗ Field '{$field}' not fillable");
                }
            }
            
            // Check if approval methods exist
            $methods = ['isApproved', 'isPendingApproval', 'isRejected'];
            foreach ($methods as $method) {
                if (method_exists($transfer, $method)) {
                    $this->info("   ✓ Method '{$method}' exists");
                } else {
                    $this->warn("   ✗ Method '{$method}' missing");
                }
            }
            
            // Check if approval scopes exist
            $scopes = ['scopeApproved', 'scopePending'];
            foreach ($scopes as $scope) {
                if (method_exists($transfer, $scope)) {
                    $this->info("   ✓ Scope '{$scope}' exists");
                } else {
                    $this->warn("   ✗ Scope '{$scope}' missing");
                }
            }
        } catch (\Exception $e) {
            $this->error("   Error testing Transfer model: " . $e->getMessage());
        }
    }

    private function testTransferEventListener()
    {
        try {
            $listener = new \App\Listeners\TransferEventListener();
            $this->info("   ✓ TransferEventListener exists");
            
            // Check if it has the approved method
            if (method_exists($listener, 'approved')) {
                $this->info("   ✓ TransferEventListener has 'approved' method");
            } else {
                $this->warn("   ✗ TransferEventListener missing 'approved' method");
            }
        } catch (\Exception $e) {
            $this->error("   Error testing TransferEventListener: " . $e->getMessage());
        }
    }

    private function testStockProtection()
    {
        try {
            // Set up test data
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found, skipping stock protection test");
                return;
            }
            
            Auth::login($user);
            
            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping stock protection test");
                return;
            }
            
            $warehouses = Warehouse::take(2)->get();
            if ($warehouses->count() < 2) {
                $this->warn("   Need at least 2 warehouses for transfer test");
                return;
            }
            
            $fromWarehouse = $warehouses[0];
            $toWarehouse = $warehouses[1];
            
            // Record initial stock
            $initialStock = $item->stock()->ofWarehouse($fromWarehouse->id)->first();
            $initialQuantity = $initialStock ? $initialStock->quantity : 0;
            $this->info("   Initial stock in from warehouse: {$initialQuantity}");
            
            // Create a pending transfer
            $transfer = Transfer::create([
                'date' => now(),
                'reference' => 'TEST-TRANSFER-' . time(),
                'from_warehouse_id' => $fromWarehouse->id,
                'to_warehouse_id' => $toWarehouse->id,
                'user_id' => $user->id,
                'account_id' => $user->account_id,
                'draft' => false,
                'approval_status' => 'pending',
                'approval_notes' => 'Test transfer awaiting approval'
            ]);
            
            // Create transfer item
            TransferItem::create([
                'transfer_id' => $transfer->id,
                'item_id' => $item->id,
                'quantity' => 5,
                'unit_id' => 1,
                'from_warehouse_id' => $fromWarehouse->id,
                'to_warehouse_id' => $toWarehouse->id,
                'account_id' => $user->account_id
            ]);
            
            $this->info("   Created pending transfer ID: {$transfer->id}");
            
            // Check if stock is unchanged (should be protected)
            $currentStock = $item->stock()->ofWarehouse($fromWarehouse->id)->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity == $initialQuantity) {
                $this->info("   ✓ Stock unchanged for pending transfer (protected)");
            } else {
                $this->warn("   ✗ Stock changed for pending transfer (not protected)");
            }
            
            // Clean up
            $transfer->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing stock protection: " . $e->getMessage());
        }
    }
}
