<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Checkin;
use App\Models\Contact;
use App\Models\Warehouse;
use App\Models\Category;
use Illuminate\Http\Request;
use App\Actions\Tec\PrepareOrder;
use App\Http\Requests\CheckinRequest;
use App\Http\Resources\CheckinResource;
use App\Http\Resources\CheckinCollection;
use App\Services\PriceApprovalService;

class CheckinController extends Controller
{
    public function create()
    {
        // Generate reference manually to avoid model instantiation issues
        $lastCheckin = Checkin::orderBy('id', 'desc')->first();
        $nextNumber = $lastCheckin ? $lastCheckin->id + 1 : 1;
        $nextReference = 'CN-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        
        return Inertia::render('Checkin/Form', [
            'contacts'   => Contact::ofAccount()->get(),
            'warehouses' => Warehouse::ofAccount()->active()->get(),
            'categories' => Category::all(),
            'nextReference' => $nextReference,
            'nextInvoiceNo' => null, // Invoice No. will be manually entered
        ]);
    }

    public function destroy(Checkin $checkin)
    {
        $checkin->load(['items.item', 'items.unit', 'items.variations']);
        if ($checkin->del()) {
            event(new \App\Events\CheckinEvent($checkin, 'deleted'));

            return redirect()->route('checkins.index')->with('message', __choice('action_text', ['record' => 'Checkin', 'action' => 'deleted']));
        }

        return redirect()->route('checkins.index')->with('error', __('The record can not be deleted.'));
    }

    public function destroyPermanently(Checkin $checkin)
    {
        $deleted = $checkin->deleted_at;
        $checkin->load(['items.item', 'items.unit', 'items.variations']);
        if ($checkin->delP()) {
            if (! $deleted) {
                event(new \App\Events\CheckinEvent($checkin, 'deleted'));
            }

            return redirect()->route('checkins.index')->with('message', __choice('action_text', ['record' => 'Checkin', 'action' => 'permanently deleted']));
        }

        return redirect()->route('checkins.index')->with('error', __('The record can not be deleted.'));
    }

    public function edit(Checkin $checkin)
    {
        $this->authorize('update', $checkin);

        return Inertia::render('Checkin/Form', [
            'contacts'   => Contact::ofAccount()->get(),
            'warehouses' => Warehouse::ofAccount()->active()->get(),
            'categories' => Category::all(),
            'edit'       => new CheckinResource($checkin->load(['items.variations', 'items.item.variations', 'attachments'])),
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->all('draft', 'search', 'trashed');

        $checkins = Checkin::with(['contact', 'warehouse', 'user'])
            ->filter($filters)
            ->orderByDesc('id')
            ->paginate()
            ->withQueryString();

        // Add approval information to each checkin
        $checkins->getCollection()->transform(function ($checkin) {
            // Check if there's a pending approval request
            $approvalRequest = \App\Models\ApprovalRequest::where('module_type', 'checkins')
                ->where('module_id', $checkin->id)
                ->where('status', 'pending')
                ->with('approverRole')
                ->first();

            if ($approvalRequest) {
                $checkin->approval_info = [
                    'status' => 'pending',
                    'approver_role' => $approvalRequest->approverRole->name ?? 'Unknown',
                    'notes' => $checkin->approval_notes
                ];
            } else {
                $checkin->approval_info = [
                    'status' => $checkin->approval_status ?? 'completed',
                    'approver_role' => null,
                    'notes' => null
                ];
            }

            return $checkin;
        });

        return Inertia::render('Checkin/Index', [
            'filters'  => $filters,
            'checkins' => new CheckinCollection($checkins),
        ]);
    }

    public function restore(Checkin $checkin)
    {
        $checkin->restore();
        $checkin->items->each->restore();
        event(new \App\Events\CheckinEvent($checkin, 'restored'));

        return back()->with('message', __choice('action_text', ['record' => 'Checkin', 'action' => 'restored']));
    }

    public function show(Request $request, Checkin $checkin)
    {
        $checkin->load(['items.variations', 'items.item:id,code,name,track_quantity,track_weight,photo,price', 'contact', 'warehouse', 'items.unit:id,code,name', 'user:id,name:username', 'attachments']);

        // Debug log to check prices
        \Log::info('Checkin Details Debug - Prices:', [
            'checkin_id' => $checkin->id,
            'items' => $checkin->items->map(function($item) {
                return [
                    'item_id' => $item->item_id,
                    'item_name' => $item->item->name,
                    'checkin_item_price' => $item->price,
                    'item_table_price' => $item->item->price,
                ];
            })
        ]);

        return $request->json ? $checkin : Inertia::render('Checkin/Show', ['checkin' => new CheckinResource($checkin)]);
    }

    public function store(CheckinRequest $request)
    {
        $data = $request->validated();
        
        // Debug account_id issue
        \Log::info('=== ACCOUNT ID DEBUG ===');
        \Log::info('Session account_id: ' . session('account_id'));
        \Log::info('User account_id: ' . (auth()->user() ? auth()->user()->account_id : 'NO USER'));
        \Log::info('getAccountId(): ' . getAccountId());
        \Log::info('getAccountId(1): ' . getAccountId(1));
        
        // Ensure account_id is set and cannot be removed
        $data['account_id'] = auth()->user()->account_id ?? 1;
        
        // Debug: Log the received data
        \Log::info("=== CHECKIN STORE DATA DEBUG ===");
        \Log::info("User: " . auth()->user()->name . " (ID: " . auth()->id() . ")");
        \Log::info("User roles: " . json_encode(auth()->user()->roles->pluck('name')->toArray()));
        \Log::info("Items count: " . count($data['items'] ?? []));
        if (isset($data['items'])) {
            foreach ($data['items'] as $index => $item) {
                $price = isset($item['price']) ? $item['price'] : 'NULL';
                \Log::info("Item {$index}: ID={$item['item_id']}, Price={$price}");
            }
        }
        
        // Check if approval is required BEFORE saving (skip for superadmins)
        $approvalResult = ['requires' => false];
        if (!auth()->user()->hasRole('Super Admin')) {
            $approvalService = new \App\Services\ApprovalService();
            $approvalResult = $approvalService->requiresApproval(auth()->id(), 'checkins');
        }
        
        // Debug logging
        \Log::info('=== CHECKIN STORE DEBUG ===');
        \Log::info('User ID: ' . auth()->id());
        \Log::info('User name: ' . auth()->user()->name);
        \Log::info('User roles: ' . json_encode(auth()->user()->roles->pluck('id', 'name')->toArray()));
        \Log::info('Approval Result: ' . json_encode($approvalResult));
        \Log::info('Requires Approval: ' . ($approvalResult['requires'] ?? 'undefined'));
        
        if ($approvalResult['requires'] ?? false) {
            // Approval required - save with pending status
            $checkin = new Checkin();
            $checkin->account_id = $data['account_id'];
            $checkin = (new PrepareOrder($data, $request->file('attachments'), $checkin))->process()->save();
            
            // Debug: Check what we got back
            \Log::info('=== CHECKIN OBJECT DEBUG ===');
            \Log::info('Checkin class: ' . get_class($checkin));
            \Log::info('Checkin ID: ' . ($checkin->id ?? 'NO ID'));
            \Log::info('Checkin data: ' . json_encode($checkin->toArray()));
            
            // Mark as pending approval after saving
            $checkin->approved_by = null;
            $checkin->approved_at = null;
            $checkin->approval_status = 'pending';
            $checkin->approval_notes = 'Awaiting approval from ' . $approvalResult['approver_role_name'];
            $checkin->save();
            
            // Create approval request
            $approvalService->createApprovalRequest(
                'checkins',
                $checkin->id,
                auth()->id(),
                $approvalResult['approver_role_id'],
                'Checkin requires approval'
            );
            
            // Process price approvals (superadmins get immediate updates, others get approval requests)
            $this->processPriceApprovals($checkin, $data['items'] ?? []);
            
            event(new \App\Events\CheckinEvent($checkin, 'created'));
            
            return redirect()->route('checkins.index')->with('warning', __('Checkin created but requires approval from :role', ['role' => $approvalResult['approver_role_name']]));
        } else {
            // No approval required - save normally (fast path for superadmins)
            \Log::info('No approval required - saving checkin normally');
            $checkin = new Checkin();
            $checkin->account_id = $data['account_id'];
            
            // For superadmins, mark as approved immediately to avoid extra processing
            if (auth()->user()->hasRole('Super Admin')) {
                $data['approval_status'] = 'approved';
                $data['approved_by'] = auth()->id();
                $data['approved_at'] = now();
            }
            
            $checkin = (new PrepareOrder($data, $request->file('attachments'), $checkin))->process()->save();
            
            // Mark as approved immediately
            $checkin->approval_status = 'approved';
            $checkin->approved_by = auth()->id();
            $checkin->approved_at = now();
            $checkin->save();
            
            // Process price approvals (superadmins get immediate updates, others get approval requests)
            $this->processPriceApprovals($checkin, $data['items'] ?? []);
        
        event(new \App\Events\CheckinEvent($checkin, 'created'));

        return redirect()->route('checkins.index')->with('message', __choice('action_text', ['record' => 'Checkin', 'action' => 'created']));
        }
    }

    public function update(CheckinRequest $request, Checkin $checkin)
    {
        $this->authorize('update', $checkin);
        $data = $request->validated();
        
        // Ensure account_id is set and cannot be removed
        $data['account_id'] = auth()->user()->account_id ?? 1;
        
        $original = $checkin->load(['items.item', 'items.unit', 'items.variations'])->replicate();
        
        // Check if approval is required BEFORE saving (skip for superadmins)
        $approvalResult = ['requires' => false];
        if (!auth()->user()->hasRole('Super Admin')) {
            $approvalService = new \App\Services\ApprovalService();
            $approvalResult = $approvalService->requiresApproval(auth()->id(), 'checkins');
        }
        
        if ($approvalResult['requires'] ?? false) {
            // Approval required - save with pending status
            $checkin = (new PrepareOrder($data, $request->file('attachments'), $checkin))->process()->save();
            
            // Mark as pending approval after saving
            $checkin->approved_by = null;
            $checkin->approved_at = null;
            $checkin->save();
            
            // Create approval request
            $approvalService->createApprovalRequest(
                'checkins',
                $checkin->id,
                auth()->id(),
                $approvalResult['approver_role_id'],
                'Checkin requires approval'
            );
            
            // Process price approvals (superadmins get immediate updates, others get approval requests)
            $this->processPriceApprovals($checkin, $data['items'] ?? []);
            
            event(new \App\Events\CheckinEvent($checkin, 'updated', $original));
            session()->flash('warning', __('Checkin updated but requires approval from :role', ['role' => $approvalResult['approver_role_name']]));
        } else {
            // No approval required - save normally
            $checkin = (new PrepareOrder($data, $request->file('attachments'), $checkin))->process()->save();
            
            // Process price approvals (superadmins get immediate updates, others get approval requests)
            $this->processPriceApprovals($checkin, $data['items'] ?? []);
        
        event(new \App\Events\CheckinEvent($checkin, 'updated', $original));
        session()->flash('message', __choice('action_text', ['record' => 'Checkin', 'action' => 'updated']));
        }

        return $request->listing == 'yes' ? redirect()->route('checkins.index') : back();
    }



    /**
     * Process price approvals for checkin items
     */
    private function processPriceApprovals(Checkin $checkin, array $items)
    {
        if (empty($items)) {
            \Log::info("No items to process for price approvals");
            return;
        }
        
        \Log::info("Processing price approvals for " . count($items) . " items");
        \Log::info("User is superadmin: " . (auth()->user()->hasRole('Super Admin') ? 'YES' : 'NO'));
        
        $priceApprovalService = new PriceApprovalService();
        $isSuperAdmin = auth()->user()->hasRole('Super Admin');
        
        // Process items in batches for better performance
        foreach ($items as $item) {
            \Log::info("Processing item: " . json_encode($item));
            
            if (isset($item['price']) && $item['price'] > 0) {
                // Get the original price from the main items table
                $originalItem = \App\Models\Item::find($item['item_id']);
                $originalPrice = $originalItem ? $originalItem->price : 0;
                
                \Log::info("Item {$item['item_id']}: original price = {$originalPrice}, input price = {$item['price']}");
                
                // Skip if no price change from original
                if ($originalPrice == $item['price']) {
                    \Log::info("No price change for item {$item['item_id']}: original price {$originalPrice}, input price {$item['price']} - skipping approval");
                    continue;
                }
                
                if ($isSuperAdmin) {
                    // Superadmin: Update price immediately and update the item
                    \Log::info("Superadmin updating price for item {$item['item_id']} from {$originalPrice} to {$item['price']}");
                    $this->updateItemPrice($item['item_id'], $item['price']);
                    \Log::info("Superadmin price update: item {$item['item_id']} price updated from {$originalPrice} to {$item['price']}");
                } else {
                    // Regular user: Create approval request only if price changed
                    \Log::info("Regular user creating price approval request for item {$item['item_id']}");
                    if ($priceApprovalService->checkPriceChange($item['item_id'], $item['price'], $originalPrice)) {
                        // Create approval request
                        $priceApproval = $priceApprovalService->createApprovalRequest(
                            $checkin->id,
                            $item['id'] ?? null, // This might be null for new items
                            $item['item_id'],
                            $originalPrice, // Original price from items table
                            $item['price'] // New price
                        );
                        
                        // Send notification
                        $priceApprovalService->sendApprovalNotification($priceApproval);
                        
                        \Log::info("Price approval created for item {$item['item_id']}: original price {$originalPrice}, new price {$item['price']}");
                    }
                }
            } else {
                \Log::info("Item {$item['item_id']} has no price or price is 0: " . ($item['price'] ?? 'NULL'));
            }
        }
    }
    
    /**
     * Update item price directly (for superadmins)
     */
    private function updateItemPrice($itemId, $newPrice)
    {
        try {
            $item = \App\Models\Item::find($itemId);
            if ($item) {
                $oldPrice = $item->price;
                $item->update(['price' => $newPrice]);
                \Log::info("Item price updated: ID {$itemId}, old: {$oldPrice}, new: {$newPrice}");
            }
        } catch (\Exception $e) {
            \Log::error("Failed to update item price: " . $e->getMessage());
        }
    }
}
