<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Item;
use App\Models\Stock;
use App\Models\Checkin;
use App\Models\CheckinItem;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TestStockApproval extends Command
{
    protected $signature = 'app:test-stock-approval';
    protected $description = 'Test that unapproved checkins do not affect stock';

    public function handle()
    {
        $this->info('=== TESTING STOCK APPROVAL BEHAVIOR ===');
        
        // Set up test user
        $user = User::first();
        if (!$user) {
            $this->error('No users found');
            return;
        }
        Auth::login($user);
        
        // Get a test item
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
        
        // Create a pending checkin (unapproved)
        $this->info("\n--- Creating PENDING checkin ---");
        $pendingCheckin = $this->createPendingCheckin($item);
        $this->info("Pending checkin created with ID: {$pendingCheckin->id}");
        $this->info("Approval status: {$pendingCheckin->approval_status}");
        
        // Check stock after pending checkin
        $afterPendingStock = Stock::where('item_id', $item->id)->first();
        $afterPendingQuantity = $afterPendingStock ? $afterPendingStock->quantity : 0;
        $this->info("Stock after pending checkin: {$afterPendingQuantity}");
        
        if ($afterPendingQuantity === $initialQuantity) {
            $this->info("✅ SUCCESS: Stock unchanged after pending checkin");
        } else {
            $this->error("❌ FAILED: Stock changed after pending checkin!");
            $this->error("Expected: {$initialQuantity}, Got: {$afterPendingQuantity}");
        }
        
        // Now approve the checkin
        $this->info("\n--- Approving checkin ---");
        $pendingCheckin->update([
            'approval_status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now()
        ]);
        
        // Trigger the approval event
        event(new \App\Events\CheckinEvent($pendingCheckin, 'approved'));
        
        // Check stock after approval
        $afterApprovalStock = Stock::where('item_id', $item->id)->first();
        $afterApprovalQuantity = $afterApprovalStock ? $afterApprovalStock->quantity : 0;
        $this->info("Stock after approval: {$afterApprovalQuantity}");
        
        if ($afterApprovalQuantity > $initialQuantity) {
            $this->info("✅ SUCCESS: Stock increased after approval");
        } else {
            $this->error("❌ FAILED: Stock not increased after approval!");
        }
        
        // Clean up test data
        $this->info("\n--- Cleaning up test data ---");
        $pendingCheckin->items()->delete();
        $pendingCheckin->delete();
        $this->info("Test data cleaned up");
        
        $this->info("\n=== TEST COMPLETE ===");
    }
    
    private function createPendingCheckin($item)
    {
        $checkin = Checkin::create([
            'date' => now()->format('Y-m-d'),
            'contact_id' => 1,
            'warehouse_id' => 1,
            'reference' => 'TEST-STOCK-' . time(),
            'draft' => false,
            'user_id' => auth()->id(),
            'approval_status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
            'approval_notes' => 'Test pending checkin'
        ]);
        
        CheckinItem::create([
            'checkin_id' => $checkin->id,
            'item_id' => $item->id,
            'quantity' => 5,
            'price' => 0,
            'unit_id' => 1,
            'weight' => 0,
            'warehouse_id' => 1
        ]);
        
        return $checkin;
    }
}
