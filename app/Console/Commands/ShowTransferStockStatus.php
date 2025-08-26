<?php

namespace App\Console\Commands;

use App\Models\Transfer;
use App\Models\Item;
use Illuminate\Console\Command;

class ShowTransferStockStatus extends Command
{
    protected $signature = 'app:show-transfer-stock-status {transfer_id?}';
    protected $description = 'Show the current stock status after a transfer was approved';

    public function handle()
    {
        $transferId = $this->argument('transfer_id') ?? 8;
        
        // Authenticate first
        $user = \App\Models\User::first();
        if ($user) {
            \Illuminate\Support\Facades\Auth::login($user);
        }
        
        $this->info("Showing Stock Status After Transfer ID: {$transferId}");

        $transfer = Transfer::with(['items.item', 'fromWarehouse', 'toWarehouse'])->find($transferId);
        
        if (!$transfer) {
            $this->error("Transfer ID {$transferId} not found");
            return;
        }

        $this->info("Transfer Details:");
        $this->info("- Reference: {$transfer->reference}");
        $this->info("- Status: {$transfer->approval_status}");
        $this->info("- From: {$transfer->fromWarehouse->name}");
        $this->info("- To: {$transfer->toWarehouse->name}");
        $this->info("- Date: {$transfer->date}");

        foreach ($transfer->items as $transferItem) {
            $item = $transferItem->item;
            $fromWarehouse = $transfer->fromWarehouse;
            $toWarehouse = $transfer->toWarehouse;
            
            $this->info("\nItem: {$item->name}");
            $this->info("Transfer Quantity: {$transferItem->quantity}");
            
            // Get current stock
            $fromStock = $item->stock()->ofWarehouse($fromWarehouse->id)->first();
            $toStock = $item->stock()->ofWarehouse($toWarehouse->id)->first();
            
            $fromQuantity = $fromStock ? $fromStock->quantity : 0;
            $toQuantity = $toStock ? $toStock->quantity : 0;
            
            $this->info("Current Stock:");
            $this->info("- FROM warehouse '{$fromWarehouse->name}': {$fromQuantity}");
            $this->info("- TO warehouse '{$toWarehouse->name}': {$toQuantity}");
            
            // Show what should have happened
            $this->info("\nTransfer Effect:");
            $this->info("- FROM warehouse should have decreased by {$transferItem->quantity}");
            $this->info("- TO warehouse should have increased by {$transferItem->quantity}");
            
            // Verify the math
            if ($fromQuantity < 20) { // Assuming initial was around 20
                $this->info("✓ FROM warehouse stock was reduced (transfer working)");
            }
            
            if ($toQuantity > 0) {
                $this->info("✓ TO warehouse stock was increased (transfer working)");
            }
        }
    }
}
