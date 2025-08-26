<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Item;
use App\Models\Checkin;
use App\Models\Checkout;
use App\Models\Adjustment;
use App\Models\Transfer;
use App\Models\Warehouse;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

class TestBaselineFunctionality extends Command
{
    protected $signature = 'app:test-baseline-functionality';
    protected $description = 'Test baseline functionality without approval system to see if stock updates work normally';

    public function handle()
    {
        $this->info('Testing Baseline Functionality (Without Approval System)...');

        // Test 1: Test normal checkin stock update
        $this->info('1. Testing normal checkin stock update...');
        $this->testNormalCheckinStockUpdate();

        // Test 2: Test normal checkout stock update
        $this->info('2. Testing normal checkout stock update...');
        $this->testNormalCheckoutStockUpdate();

        // Test 3: Test normal adjustment stock update
        $this->info('3. Testing normal adjustment stock update...');
        $this->testNormalAdjustmentStockUpdate();

        // Test 4: Test normal transfer stock update
        $this->info('4. Testing normal transfer stock update...');
        $this->testNormalTransferStockUpdate();

        $this->info('Baseline functionality testing completed!');
    }

    private function testNormalCheckinStockUpdate()
    {
        try {
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found, skipping checkin test");
                return;
            }

            Auth::login($user);

            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping checkin test");
                return;
            }

            $warehouse = Warehouse::first();
            if (!$warehouse) {
                $this->warn("   No warehouses found, skipping checkin test");
                return;
            }

            // Record initial stock
            $initialStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $initialQuantity = $initialStock ? $initialStock->quantity : 0;
            $this->info("   Initial stock: {$initialQuantity}");

            // Create a normal checkin (approved by default)
            $checkin = Checkin::create([
                'date' => now(),
                'reference' => 'BASELINE-CHECKIN-' . time(),
                'user_id' => $user->id,
                'account_id' => $user->account_id,
                'contact_id' => 1,
                'warehouse_id' => $warehouse->id,
                'draft' => false,
                'approval_status' => 'approved', // Explicitly approved
                'approved_by' => $user->id,
                'approved_at' => now()
            ]);

            $this->info("   Created checkin ID: {$checkin->id}");

            // Manually fire the event to test stock update logic
            event(new \App\Events\CheckinEvent($checkin, 'created'));
            
            // Check if stock is updated
            $currentStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity > $initialQuantity) {
                $this->info("   ✓ Stock updated for approved checkin: {$initialQuantity} → {$currentQuantity}");
            } else {
                $this->warn("   ✗ Stock not updated for approved checkin: {$initialQuantity} → {$currentQuantity}");
            }

            // Clean up
            $checkin->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing normal checkin: " . $e->getMessage());
        }
    }

    private function testNormalCheckoutStockUpdate()
    {
        try {
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found, skipping checkout test");
                return;
            }

            Auth::login($user);

            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping checkout test");
                return;
            }

            $warehouse = Warehouse::first();
            if (!$warehouse) {
                $this->warn("   No warehouses found, skipping checkout test");
                return;
            }

            // Record initial stock
            $initialStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $initialQuantity = $initialStock ? $initialStock->quantity : 0;
            $this->info("   Initial stock: {$initialQuantity}");

            // Create a normal checkout (approved by default)
            $checkout = Checkout::create([
                'date' => now(),
                'reference' => 'BASELINE-CHECKOUT-' . time(),
                'user_id' => $user->id,
                'account_id' => $user->account_id,
                'contact_id' => 1,
                'warehouse_id' => $warehouse->id,
                'draft' => false,
                'approval_status' => 'approved', // Explicitly approved
                'approved_by' => $user->id,
                'approved_at' => now()
            ]);

            $this->info("   Created checkout ID: {$checkout->id}");

            // Manually fire the event to test stock update logic
            event(new \App\Events\CheckoutEvent($checkout, 'created'));
            
            // Check if stock is updated
            $currentStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity < $initialQuantity) {
                $this->info("   ✓ Stock updated for approved checkout: {$initialQuantity} → {$currentQuantity}");
            } else {
                $this->warn("   ✗ Stock not updated for approved checkout: {$initialQuantity} → {$currentQuantity}");
            }

            // Clean up
            $checkout->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing normal checkout: " . $e->getMessage());
        }
    }

    private function testNormalAdjustmentStockUpdate()
    {
        try {
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found, skipping adjustment test");
                return;
            }

            Auth::login($user);

            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping adjustment test");
                return;
            }

            $warehouse = Warehouse::first();
            if (!$warehouse) {
                $this->warn("   No warehouses found, skipping adjustment test");
                return;
            }

            // Record initial stock
            $initialStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $initialQuantity = $initialStock ? $initialStock->quantity : 0;
            $this->info("   Initial stock: {$initialQuantity}");

            // Create a normal adjustment (approved by default)
            $adjustment = Adjustment::create([
                'date' => now(),
                'reference' => 'BASELINE-ADJUSTMENT-' . time(),
                'user_id' => $user->id,
                'account_id' => $user->account_id,
                'type' => 'addition',
                'warehouse_id' => $warehouse->id,
                'draft' => false,
                'approval_status' => 'approved', // Explicitly approved
                'approved_by' => $user->id,
                'approved_at' => now()
            ]);

            $this->info("   Created adjustment ID: {$adjustment->id}");

            // Manually fire the event to test stock update logic
            event(new \App\Events\AdjustmentEvent($adjustment, 'created'));
            
            // Check if stock is updated
            $currentStock = $item->stock()->ofWarehouse($warehouse->id)->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity != $initialQuantity) {
                $this->info("   ✓ Stock updated for approved adjustment: {$initialQuantity} → {$currentQuantity}");
            } else {
                $this->warn("   ✗ Stock not updated for approved adjustment: {$initialQuantity} → {$currentQuantity}");
            }

            // Clean up
            $adjustment->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing normal adjustment: " . $e->getMessage());
        }
    }

    private function testNormalTransferStockUpdate()
    {
        try {
            $user = User::first();
            if (!$user) {
                $this->warn("   No users found, skipping transfer test");
                return;
            }

            Auth::login($user);

            $item = Item::first();
            if (!$item) {
                $this->warn("   No items found, skipping transfer test");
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

            // Create a normal transfer (approved by default)
            $transfer = Transfer::create([
                'date' => now(),
                'reference' => 'BASELINE-TRANSFER-' . time(),
                'from_warehouse_id' => $fromWarehouse->id,
                'to_warehouse_id' => $toWarehouse->id,
                'user_id' => $user->id,
                'account_id' => $user->account_id,
                'draft' => false,
                'approval_status' => 'approved', // Explicitly approved
                'approved_by' => $user->id,
                'approved_at' => now()
            ]);

            $this->info("   Created transfer ID: {$transfer->id}");

            // Manually fire the event to test stock update logic
            event(new \App\Events\TransferEvent($transfer, 'created'));
            
            // Check if stock is updated
            $currentStock = $item->stock()->ofWarehouse($fromWarehouse->id)->first();
            $currentQuantity = $currentStock ? $currentStock->quantity : 0;
            
            if ($currentQuantity < $initialQuantity) {
                $this->info("   ✓ Stock updated for approved transfer: {$initialQuantity} → {$currentQuantity}");
            } else {
                $this->warn("   ✗ Stock not updated for approved transfer: {$initialQuantity} → {$currentQuantity}");
            }

            // Clean up
            $transfer->delete();
            
        } catch (\Exception $e) {
            $this->error("   Error testing normal transfer: " . $e->getMessage());
        }
    }
}
