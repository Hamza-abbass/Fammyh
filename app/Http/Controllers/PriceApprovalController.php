<?php

namespace App\Http\Controllers;

use App\Models\PriceApproval;
use App\Services\PriceApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PriceApprovalController extends Controller
{
    protected $priceApprovalService;

    public function __construct(PriceApprovalService $priceApprovalService)
    {
        $this->priceApprovalService = $priceApprovalService;
    }

    /**
     * Display a listing of price approvals
     */
    public function index()
    {
        $priceApprovals = PriceApproval::with(['checkin', 'item'])
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('price-approvals.index', compact('priceApprovals'));
    }

    /**
     * Show the form for approving/rejecting a price approval
     */
    public function show(PriceApproval $priceApproval)
    {
        $priceApproval->load(['checkin', 'item']);
        return view('price-approvals.show', compact('priceApproval'));
    }

    /**
     * Approve a price change
     */
    public function approve(Request $request, PriceApproval $priceApproval)
    {
        $request->validate([
            'notes' => 'nullable|string|max:500'
        ]);

        try {
            $result = $this->priceApprovalService->processApproval(
                $priceApproval->id,
                'approved',
                auth()->id(),
                $request->notes
            );

            if ($result) {
                Log::info("Price approval approved by user " . auth()->id() . " for approval ID " . $priceApproval->id);
                return redirect()->route('price-approvals.index')
                    ->with('success', 'Price change approved successfully. Item price has been updated.');
            } else {
                return back()->with('error', 'Failed to process approval.');
            }
        } catch (\Exception $e) {
            Log::error("Error approving price change: " . $e->getMessage());
            return back()->with('error', 'An error occurred while processing the approval.');
        }
    }

    /**
     * Reject a price change
     */
    public function reject(Request $request, PriceApproval $priceApproval)
    {
        $request->validate([
            'notes' => 'required|string|max:500'
        ]);

        try {
            $result = $this->priceApprovalService->processApproval(
                $priceApproval->id,
                'rejected',
                auth()->id(),
                $request->notes
            );

            if ($result) {
                Log::info("Price approval rejected by user " . auth()->id() . " for approval ID " . $priceApproval->id);
                return redirect()->route('price-approvals.index')
                    ->with('success', 'Price change rejected successfully.');
            } else {
                return back()->with('error', 'Failed to process rejection.');
            }
        } catch (\Exception $e) {
            Log::error("Error rejecting price change: " . $e->getMessage());
            return back()->with('error', 'An error occurred while processing the rejection.');
        }
    }

    /**
     * Get price approvals for API
     */
    public function apiIndex()
    {
        $priceApprovals = PriceApproval::with(['checkin:id,reference,date', 'item:id,name,code'])
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $priceApprovals
        ]);
    }

    /**
     * Process approval via API
     */
    public function apiProcess(Request $request, PriceApproval $priceApproval)
    {
        $request->validate([
            'action' => 'required|in:approve,reject',
            'notes' => 'nullable|string|max:500'
        ]);

        try {
            $status = $request->action === 'approve' ? 'approved' : 'rejected';
            
            if ($status === 'rejected' && empty($request->notes)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Notes are required when rejecting a price change.'
                ], 422);
            }

            $result = $this->priceApprovalService->processApproval(
                $priceApproval->id,
                $status,
                auth()->id(),
                $request->notes
            );

            if ($result) {
                $message = $status === 'approved' 
                    ? 'Price change approved successfully. Item price has been updated.'
                    : 'Price change rejected successfully.';

                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'data' => $result
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to process ' . $request->action . '.'
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error("Error processing price approval via API: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while processing the request.'
            ], 500);
        }
    }
}
