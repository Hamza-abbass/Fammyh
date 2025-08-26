<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Contact;
use App\Models\Checkout;
use App\Models\Warehouse;
use App\Models\Floor;
use App\Models\Area;
use App\Models\BusinessActivity;
use Illuminate\Http\Request;
use App\Actions\Tec\PrepareOrder;
use App\Http\Requests\CheckoutRequest;
use App\Http\Resources\CheckoutResource;
use App\Http\Resources\CheckoutCollection;
use App\Models\Category;

class CheckoutController extends Controller
{
    public function create()
    {
        // Generate reference manually to avoid model instantiation issues
        $lastCheckout = Checkout::orderBy('id', 'desc')->first();
        $nextNumber = $lastCheckout ? $lastCheckout->id + 1 : 1;
        $nextReference = 'CO-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        
        return Inertia::render('Checkout/Form', [
            'contacts'      => Contact::ofAccount()->get(),
            'warehouses'    => Warehouse::ofAccount()->active()->get(),
            'floors'        => Floor::ofAccount()->active()->get(),
            'areas'         => Area::ofAccount()->active()->get(),
            'activities'    => BusinessActivity::all(),
            'categories'    => Category::all(),
            'nextReference' => $nextReference,
        ]);
    }

    public function destroy(Checkout $checkout)
    {
        $checkout->load(['items.item', 'items.unit', 'items.variations']);
        if ($checkout->del()) {
            event(new \App\Events\CheckoutEvent($checkout, 'deleted'));

            return redirect()->route('checkouts.index')->with('message', __choice('action_text', ['record' => 'Checkout', 'action' => 'deleted']));
        }

        return redirect()->route('checkouts.index')->with('error', __('The record can not be deleted.'));
    }

    public function destroyPermanently(Checkout $checkout)
    {
        $deleted = $checkout->deleted_at;
        $checkout->load(['items.item', 'items.unit', 'items.variations']);
        if ($checkout->delP()) {
            if (! $deleted) {
                event(new \App\Events\CheckoutEvent($checkout, 'deleted'));
            }

            return redirect()->route('checkouts.index')->with('message', __choice('action_text', ['record' => 'Checkout', 'action' => 'permanently deleted']));
        }

        return redirect()->route('checkouts.index')->with('error', __('The record can not be deleted.'));
    }

    public function edit(Checkout $checkout)
    {
        $this->authorize('update', $checkout);

        return Inertia::render('Checkout/Form', [
            'contacts'   => Contact::ofAccount()->get(),
            'warehouses' => Warehouse::ofAccount()->active()->get(),
            'floors'     => Floor::ofAccount()->active()->get(),
            'areas'      => Area::ofAccount()->active()->get(),
            'activities' => BusinessActivity::all(),
            'categories' => Category::all(),
            'edit'       => new CheckoutResource($checkout->load(['items.variations', 'items.item.variations', 'attachments', 'floor', 'area'])),
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->all('draft', 'search', 'trashed');

        $checkouts = Checkout::with(['contact', 'warehouse', 'floor', 'area', 'user', 'activity'])
            ->filter($filters)
            ->orderByDesc('id')
            ->paginate()
            ->withQueryString();

        // Add approval information to each checkout
        $checkouts->getCollection()->transform(function ($checkout) {
            // Check if there's a pending approval request
            $approvalRequest = \App\Models\ApprovalRequest::where('module_type', 'checkouts')
                ->where('module_id', $checkout->id)
                ->where('status', 'pending')
                ->with('approverRole')
                ->first();

            if ($approvalRequest) {
                $checkout->approval_info = [
                    'status' => 'pending',
                    'approver_role' => $approvalRequest->approverRole->name ?? 'Unknown',
                    'notes' => $checkout->approval_notes
                ];
            } else {
                $checkout->approval_info = [
                    'status' => $checkout->approval_status ?? 'completed',
                    'approver_role' => null,
                    'notes' => null
                ];
            }

            return $checkout;
        });

        return Inertia::render('Checkout/Index', [
            'filters'   => $filters,
            'checkouts' => new CheckoutCollection($checkouts),
        ]);
    }

    public function restore(Checkout $checkout)
    {
        $checkout->restore();
        $checkout->items->each->restore();
        event(new \App\Events\CheckoutEvent($checkout, 'restored'));

        return back()->with('message', __choice('action_text', ['record' => 'Checkout', 'action' => 'restored']));
    }

    public function show(Request $request, Checkout $checkout)
    {
        $checkout->load(['items.variations', 'items.item:id,code,name,track_quantity,track_weight,photo', 'contact', 'warehouse', 'floor', 'area', 'activity', 'items.unit:id,code,name', 'user:id,name:username', 'attachments']);

        return $request->json ? $checkout : Inertia::render('Checkout/Show', ['checkout' => new CheckoutResource($checkout)]);
    }

    public function store(CheckoutRequest $request)
    {
        $data = $request->validated();
        // dd($data);
        // Ensure account_id is set and cannot be removed
        $data['account_id'] = auth()->user()->account_id ?? 1;
        
        // Check if approval is required BEFORE saving (skip for superadmins)
        $approvalResult = ['requires' => false];
        if (!auth()->user()->hasRole('Super Admin')) {
            $approvalService = new \App\Services\ApprovalService();
            $approvalResult = $approvalService->requiresApproval(auth()->id(), 'checkouts');
        }
        
        if ($approvalResult['requires'] ?? false) {
            // Approval required - save with pending status
            $checkout = new Checkout();
            $checkout->account_id = $data['account_id'];
            $checkout = (new PrepareOrder($data, $request->file('attachments'), $checkout))->process()->save();
            
            // Mark as pending approval after saving
            $checkout->approved_by = null;
            $checkout->approved_at = null;
            $checkout->approval_status = 'pending';
            $checkout->approval_notes = 'Awaiting approval from ' . $approvalResult['approver_role_name'];
            $checkout->save();
            
            // Create approval request
            $approvalService->createApprovalRequest(
                'checkouts',
                $checkout->id,
                auth()->id(),
                $approvalResult['approver_role_id'],
                'Checkout requires approval'
            );
            
            event(new \App\Events\CheckoutEvent($checkout, 'created'));
            
            return redirect()->route('checkouts.index')->with('warning', __('Checkout created but requires approval from :role', ['role' => $approvalResult['approver_role_name']]));
        } else {
            // No approval required - save normally (fast path for superadmins)
            $checkout = new Checkout();
            $checkout->account_id = $data['account_id'];
            
            // For superadmins, mark as approved immediately to avoid extra processing
            if (auth()->user()->hasRole('Super Admin')) {
                $data['approval_status'] = 'approved';
                $data['approved_by'] = auth()->id();
                $data['approved_at'] = now();
            }
            
            $checkout = (new PrepareOrder($data, $request->file('attachments'), $checkout))->process()->save();
            
            // Mark as approved immediately
            $checkout->approval_status = 'approved';
            $checkout->approved_by = auth()->id();
            $checkout->approved_at = now();
            $checkout->save();
            
            event(new \App\Events\CheckoutEvent($checkout, 'created'));
            
            return redirect()->route('checkouts.index')->with('message', __choice('action_text', ['record' => 'Checkout', 'action' => 'created']));
        }
    }

    public function update(CheckoutRequest $request, Checkout $checkout)
    {
        $this->authorize('update', $checkout);
        $data = $request->validated();
        
        // Ensure account_id is set and cannot be removed
        $data['account_id'] = auth()->user()->account_id ?? 1;
        
        $original = $checkout->load(['items.item', 'items.unit', 'items.variations'])->replicate();
        
        // Check if approval is required BEFORE saving (skip for superadmins)
        $approvalResult = ['requires' => false];
        if (!auth()->user()->hasRole('Super Admin')) {
            $approvalService = new \App\Services\ApprovalService();
            $approvalResult = $approvalService->requiresApproval(auth()->id(), 'checkouts');
        }
        
        if ($approvalResult['requires'] ?? false) {
            // Approval required - save with pending status
            $checkout = (new PrepareOrder($data, $request->file('attachments'), $checkout))->process()->save();
            
            // Mark as pending approval after saving
            $checkout->approved_by = null;
            $checkout->approved_at = null;
            $checkout->approval_status = 'pending';
            $checkout->approval_notes = 'Awaiting approval from ' . $approvalResult['approver_role_name'];
            $checkout->save();
            
            // Create approval request
            $approvalService->createApprovalRequest(
                'checkouts',
                $checkout->id,
                auth()->id(),
                $approvalResult['approver_role_id'],
                'Checkout requires approval'
            );
            
            event(new \App\Events\CheckoutEvent($checkout, 'updated', $original));
            session()->flash('warning', __('Checkout updated but requires approval from :role', ['role' => $approvalResult['approver_role_name']]));
        } else {
            // No approval required - save normally
            $checkout = (new PrepareOrder($data, $request->file('attachments'), $checkout))->process()->save();
            
            // Mark as approved immediately
            $checkout->approval_status = 'approved';
            $checkout->approved_by = auth()->id();
            $checkout->approved_at = now();
            $checkout->save();
            
            event(new \App\Events\CheckoutEvent($checkout, 'updated', $original));
            session()->flash('message', __choice('action_text', ['record' => 'Checkout', 'action' => 'updated']));
        }

        return $request->listing == 'yes' ? redirect()->route('checkouts.index') : back();
    }

}
