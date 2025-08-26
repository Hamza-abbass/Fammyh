<?php

namespace App\Services;

use App\Models\PriceApproval;
use App\Models\Item;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class PriceApprovalService
{
    /**
     * Check if price change requires approval
     */
    public function checkPriceChange($itemId, $newPrice, $storedPrice = null)
    {
        // If stored price is provided, use it; otherwise fetch from item
        if ($storedPrice !== null) {
            $oldPrice = $storedPrice;
        } else {
            $item = Item::find($itemId);
            if (!$item) {
                return false;
            }
            $oldPrice = $item->price ?? 0;
        }
        
        return $newPrice > $oldPrice;
    }

    /**
     * Create price approval request
     */
    public function createApprovalRequest($checkinId, $checkinItemId, $itemId, $oldPrice, $newPrice)
    {
        $priceDifference = $newPrice - $oldPrice;

        return PriceApproval::create([
            'checkin_id' => $checkinId,
            'checkin_item_id' => $checkinItemId,
            'item_id' => $itemId,
            'old_price' => $oldPrice,
            'new_price' => $newPrice,
            'price_difference' => $priceDifference,
            'status' => 'pending'
        ]);
    }

    /**
     * Send email notification to approval users
     */
    public function sendApprovalNotification($priceApproval)
    {
        try {
            // First, let's try to get users with specific approval roles for checkins
            $approvalUsers = collect();
            
            try {
                // Get users who have roles that are APPROVERS for checkins
                $approvalUsers = User::whereHas('roles', function($query) {
                    $query->whereIn('id', function($subQuery) {
                        $subQuery->select('approver_role_id')
                                 ->from('role_approval_configs')
                                 ->where('module_type', 'checkins')
                                 ->where('is_active', true);
                    });
                })->get();
                
                Log::info("Found {$approvalUsers->count()} users with specific approval configs");
                
            } catch (\Exception $e) {
                Log::warning("Error finding users with approval configs: " . $e->getMessage());
                Log::warning("Stack trace: " . $e->getTraceAsString());
            }

            // For now, let's prioritize the fallback approach to test if emails are working
            if ($approvalUsers->isEmpty()) {
                Log::info('No specific approval configs found, using fallback role matching');
                
                // Get users with roles that contain approval-related keywords
                $approvalUsers = User::whereHas('roles', function($query) {
                    $query->where('name', 'like', '%approval%')
                          ->orWhere('name', 'like', '%manager%')
                          ->orWhere('name', 'like', '%supervisor%')
                          ->orWhere('name', 'like', '%admin%')
                          ->orWhere('name', 'like', '%super%');
                })->get();
                
                Log::info("Found {$approvalUsers->count()} users with fallback role matching");
            }
            
            // If still no users found, let's try to find ANY users with roles for testing
            if ($approvalUsers->isEmpty()) {
                Log::info('No users found with fallback roles, trying to find any users with roles');
                $approvalUsers = User::whereHas('roles')->take(5)->get();
                Log::info("Found {$approvalUsers->count()} users with any roles for testing");
            }

            if ($approvalUsers->isEmpty()) {
                Log::warning('No approval users found for price approval notification');
                return;
            }

            Log::info("Total approval users found: {$approvalUsers->count()}");

            // Send email to each approval user
            foreach ($approvalUsers as $user) {
                Log::info("Sending price approval notification to user: {$user->name} ({$user->email})");
                $this->sendEmailToUser($user, $priceApproval);
            }

        } catch (\Exception $e) {
            Log::error('Failed to send price approval notification: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
        }
    }



    /**
     * Send email to specific user
     */
    private function sendEmailToUser($user, $priceApproval)
    {
        try {
            // Load relationships
            $priceApproval->load(['checkin.contact', 'checkin.warehouse', 'checkin.user', 'item']);
            
            $subject = 'Price Approval Required - Checkin #' . $priceApproval->checkin->reference;
            
            $contactName = $priceApproval->checkin->contact->name ?? 'N/A';
            $warehouseName = $priceApproval->checkin->warehouse->name ?? 'N/A';
            $userName = $priceApproval->checkin->user->name ?? 'N/A';
            $itemName = $priceApproval->item->name ?? 'N/A';
            $itemCode = $priceApproval->item->code ?? 'N/A';
            
            $message = "
            Price approval is required for the following item:
            
            Checkin Details:
            - Reference: {$priceApproval->checkin->reference}
            - Date: {$priceApproval->checkin->date}
            - Contact: {$contactName}
            - Warehouse: {$warehouseName}
            - Created by: {$userName}
            
            Item Details:
            - Name: {$itemName}
            - Code: {$itemCode}
            - Old Price: " . number_format($priceApproval->old_price, 2) . "
            - New Price: " . number_format($priceApproval->new_price, 2) . "
            - Price Difference: " . number_format($priceApproval->price_difference, 2) . "
            
            Please review and approve/reject this price change.
            
            You can review this request in the approval system.
            ";

            // Send the actual email
            try {
                Mail::to($user->email)->send(new \App\Mail\PriceApprovalEmail($priceApproval));
                Log::info("Price approval email sent successfully to {$user->email}");
            } catch (\Exception $e) {
                Log::error("Failed to send email to {$user->email}: " . $e->getMessage());
                
                // If mail fails, log the email content for debugging
                Log::info("Email content that would have been sent to {$user->email}: {$message}");
            }
            
        } catch (\Exception $e) {
            Log::error('Failed to send price approval email: ' . $e->getMessage());
        }
    }

    /**
     * Process price approval
     */
    public function processApproval($approvalId, $status, $userId, $notes = null)
    {
        $approval = PriceApproval::find($approvalId);
        if (!$approval) {
            return false;
        }

        $approval->update([
            'status' => $status,
            'approved_by' => $userId,
            'approved_at' => now(),
            'notes' => $notes
        ]);

        // If approved, update the actual item price
        if ($status === 'approved') {
            $this->updateItemPriceAfterApproval($approval);
        }

        return $approval;
    }
    
    /**
     * Update item price after approval
     */
    private function updateItemPriceAfterApproval($priceApproval)
    {
        try {
            $item = Item::find($priceApproval->item_id);
            if ($item) {
                $oldPrice = $item->price;
                $item->update(['price' => $priceApproval->new_price]);
                
                Log::info("Item price updated after approval: ID {$priceApproval->item_id}, old: {$oldPrice}, new: {$priceApproval->new_price}");
                
                // Also update the checkin item price if it exists
                if ($priceApproval->checkin_item_id) {
                    $checkinItem = \App\Models\CheckinItem::find($priceApproval->checkin_item_id);
                    if ($checkinItem) {
                        $checkinItem->update(['price' => $priceApproval->new_price]);
                        Log::info("Checkin item price updated after approval: ID {$priceApproval->checkin_item_id}, new: {$priceApproval->new_price}");
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to update item price after approval: " . $e->getMessage());
        }
    }
}
