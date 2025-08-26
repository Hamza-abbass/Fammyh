<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApprovalController extends Controller
{
    protected $approvalService;

    public function __construct(ApprovalService $approvalService)
    {
        $this->approvalService = $approvalService;
    }

    /**
     * Display pending approvals for the current user
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $pendingApprovals = $this->approvalService->getPendingApprovalsForUser($user->id);

        return Inertia::render('Approval/Index', [
            'pendingApprovals' => $pendingApprovals,
        ]);
    }

    /**
     * Show approval details
     */
    public function show(ApprovalRequest $approvalRequest)
    {
        $approvalRequest->load(['requester', 'approverRole', 'module']);

        return Inertia::render('Approval/Show', [
            'approvalRequest' => $approvalRequest,
        ]);
    }

    /**
     * Approve an approval request
     */
    public function approve(Request $request, ApprovalRequest $approvalRequest)
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $result = $this->approvalService->processApproval(
            $approvalRequest->id,
            'approved',
            Auth::id(),
            $request->input('notes')
        );

        if ($result) {
            return back()->with('message', __('Approval request has been approved successfully.'));
        }

        return back()->with('error', __('Failed to approve the request.'));
    }

    /**
     * Reject an approval request
     */
    public function reject(Request $request, ApprovalRequest $approvalRequest)
    {
        $request->validate([
            'notes' => 'required|string|max:500',
        ]);

        $result = $this->approvalService->processApproval(
            $approvalRequest->id,
            'rejected',
            Auth::id(),
            $request->input('notes')
        );

        if ($result) {
            return back()->with('message', __('Approval request has been rejected.'));
        }

        return back()->with('error', __('Failed to reject the request.'));
    }

    /**
     * Get approval status for a specific module
     */
    public function status(Request $request, $moduleType, $moduleId)
    {
        $status = $this->approvalService->getApprovalStatus($moduleType, $moduleId);

        if ($request->wantsJson()) {
            return response()->json($status);
        }

        return back()->with('approval_status', $status);
    }

    /**
     * Display checkin approvals
     */
    public function checkinApprovals(Request $request)
    {
        $user = Auth::user();
        $pendingApprovals = $this->approvalService->getPendingApprovalsForUser($user->id)
            ->where('module_type', 'checkins');

        return Inertia::render('Approval/CheckinApprovals', [
            'pendingApprovals' => $pendingApprovals,
        ]);
    }

    /**
     * Display checkout approvals
     */
    public function checkoutApprovals(Request $request)
    {
        $user = Auth::user();
        $pendingApprovals = $this->approvalService->getPendingApprovalsForUser($user->id)
            ->where('module_type', 'checkouts');

        return Inertia::render('Approval/CheckoutApprovals', [
            'pendingApprovals' => $pendingApprovals,
        ]);
    }

    /**
     * Display transfer approvals
     */
    public function transferApprovals(Request $request)
    {
        $user = Auth::user();
        $pendingApprovals = $this->approvalService->getPendingApprovalsForUser($user->id)
            ->where('module_type', 'transfers');

        return Inertia::render('Approval/TransferApprovals', [
            'pendingApprovals' => $pendingApprovals,
        ]);
    }

    /**
     * Display adjustment approvals
     */
    public function adjustmentApprovals(Request $request)
    {
        $user = Auth::user();
        $pendingApprovals = $this->approvalService->getPendingApprovalsForUser($user->id)
            ->where('module_type', 'adjustments');

        return Inertia::render('Approval/AdjustmentApprovals', [
            'pendingApprovals' => $pendingApprovals,
        ]);
    }

    /**
     * Display price approvals
     */
    public function priceApprovals(Request $request)
    {
        $user = Auth::user();
        
        // Get pending price approvals
        $pendingPriceApprovals = \App\Models\PriceApproval::with(['checkin.contact', 'checkin.warehouse', 'checkin.user', 'item'])
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->paginate(15);



        // Transform pagination data to match expected format
        $paginationData = [
            'data' => $pendingPriceApprovals->items(),
            'meta' => [
                'current_page' => $pendingPriceApprovals->currentPage(),
                'total' => $pendingPriceApprovals->total(),
                'per_page' => $pendingPriceApprovals->perPage(),
                'last_page' => $pendingPriceApprovals->lastPage(),
                'from' => $pendingPriceApprovals->firstItem(),
                'to' => $pendingPriceApprovals->lastItem(),
            ],
            'links' => $pendingPriceApprovals->linkCollection()->toArray(),
        ];

        return Inertia::render('Approval/PriceApprovals', [
            'pendingPriceApprovals' => $paginationData,
        ]);
    }



    /**
     * Approve a price change
     */
    public function approvePrice(Request $request, $priceApprovalId)
    {
        try {
            $priceApproval = \App\Models\PriceApproval::findOrFail($priceApprovalId);
            
            // Update the price approval status
            $priceApproval->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'notes' => 'Price change approved'
            ]);

            // Update the item price in the main items table (GLOBAL UPDATE)
            $item = \App\Models\Item::find($priceApproval->item_id);
            if ($item) {
                $oldPrice = $item->price;
                $item->update(['price' => $priceApproval->new_price]);
                \Log::info("Item price updated after approval: ID {$priceApproval->item_id}, old: {$oldPrice}, new: {$priceApproval->new_price}");
            }

            // Update the item price in the checkin_items table
            if ($priceApproval->checkin_item_id) {
                $checkinItem = \App\Models\CheckinItem::find($priceApproval->checkin_item_id);
                if ($checkinItem) {
                    $checkinItem->update([
                        'price' => $priceApproval->new_price
                    ]);
                    \Log::info("Checkin item price updated after approval: ID {$priceApproval->checkin_item_id}, new: {$priceApproval->new_price}");
                }
            }

            return redirect()->route('approvals.price')->with('message', 'Price change approved successfully. Item price has been updated globally.');
            
        } catch (\Exception $e) {
            \Log::error("Error approving price change: " . $e->getMessage());
            return redirect()->route('approvals.price')->with('error', 'Failed to approve price change: ' . $e->getMessage());
        }
    }

    /**
     * Reject a price change
     */
    public function rejectPrice(Request $request, $priceApprovalId)
    {
        try {
            $priceApproval = \App\Models\PriceApproval::findOrFail($priceApprovalId);
            
            // Update the price approval status
            $priceApproval->update([
                'status' => 'rejected',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'notes' => $request->input('reason', 'Price change rejected')
            ]);

            return redirect()->route('approvals.price')->with('message', 'Price change rejected successfully');
            
        } catch (\Exception $e) {
            return redirect()->route('approvals.price')->with('error', 'Failed to reject price change: ' . $e->getMessage());
        }
    }
}
