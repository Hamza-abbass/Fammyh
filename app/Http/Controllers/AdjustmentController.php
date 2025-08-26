<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Warehouse;
use App\Models\Adjustment;
use Illuminate\Http\Request;
use App\Actions\Tec\PrepareOrder;
use App\Http\Requests\AdjustmentRequest;
use App\Http\Resources\AdjustmentResource;
use App\Http\Resources\AdjustmentCollection;
use Illuminate\Support\Facades\Log;

class AdjustmentController extends Controller
{
    public function create()
    {
        return Inertia::render('Adjustment/Form', [
            'warehouses' => Warehouse::ofAccount()->active()->get(),
        ]);
    }

    public function destroy(Adjustment $adjustment)
    {
        $adjustment->load(['items.item', 'items.unit', 'items.variations']);
        if ($adjustment->del()) {
            event(new \App\Events\AdjustmentEvent($adjustment, 'deleted'));

            return redirect()->route('adjustments.index')->with('message', __choice('action_text', ['record' => 'Adjustment', 'action' => 'deleted']));
        }

        return redirect()->route('adjustments.index')->with('error', __('The record can not be deleted.'));
    }

    public function destroyPermanently(Adjustment $adjustment)
    {
        $deleted = $adjustment->deleted_at;
        $adjustment->load(['items.item', 'items.unit', 'items.variations']);
        if ($adjustment->delP()) {
            if (! $deleted) {
                event(new \App\Events\AdjustmentEvent($adjustment, 'deleted'));
            }

            return redirect()->route('adjustments.index')->with('message', __choice('action_text', ['record' => 'Adjustment', 'action' => 'permanently deleted']));
        }

        return redirect()->route('adjustments.index')->with('error', __('The record can not be deleted.'));
    }

    public function edit(Adjustment $adjustment)
    {
        $this->authorize('update', $adjustment);

        return Inertia::render('Adjustment/Form', [
            'warehouses' => Warehouse::ofAccount()->active()->get(),
            'edit'       => new AdjustmentResource($adjustment->load(['items.variations', 'items.item.variations', 'attachments'])),
        ]);
    }

    public function index(Request $request)
    {
        $filters = $request->all('draft', 'search', 'trashed');

        return Inertia::render('Adjustment/Index', [
            'filters'     => $filters,
            'adjustments' => new AdjustmentCollection(
                Adjustment::with(['warehouse', 'user'])->filter($filters)->orderByDesc('id')->paginate()->withQueryString()
            ),
        ]);
    }

    public function restore(Adjustment $adjustment)
    {
        $adjustment->restore();
        $adjustment->items->each->restore();
        event(new \App\Events\AdjustmentEvent($adjustment, 'restored'));

        return back()->with('message', __choice('action_text', ['record' => 'Adjustment', 'action' => 'restored']));
    }

    public function show(Request $request, Adjustment $adjustment)
    {
        $adjustment->load(['items.variations', 'items.item:id,code,name,track_quantity,track_weight', 'warehouse', 'items.unit:id,code,name', 'user:id,name:username', 'attachments']);

        return $request->json ? $adjustment : Inertia::render('Adjustment/Show', ['adjustment' => new AdjustmentResource($adjustment)]);
    }

    public function store(AdjustmentRequest $request)
    {
        $data = $request->validated();
        
        // Check if approval is required BEFORE saving
        $approvalService = new \App\Services\ApprovalService();
        $approvalResult = $approvalService->requiresApproval(auth()->id(), 'adjustments');
        
        // Debug logging
        Log::info('=== ADJUSTMENT STORE DEBUG ===');
        Log::info('User ID: ' . auth()->id());
        Log::info('User name: ' . auth()->user()->name);
        Log::info('User roles: ' . json_encode(auth()->user()->roles->pluck('id', 'name')->toArray()));
        Log::info('Approval Result: ' . json_encode($approvalResult));
        Log::info('Requires Approval: ' . ($approvalResult['requires'] ?? 'undefined'));
        
        if ($approvalResult['requires'] ?? false) {
            // Approval required - save with pending status
            $adjustment = (new PrepareOrder($data, $request->file('attachments'), new Adjustment()))->process()->save();
            
            // Debug: Check what we got back
            Log::info('=== ADJUSTMENT OBJECT DEBUG ===');
            Log::info('Adjustment class: ' . get_class($adjustment));
            Log::info('Adjustment ID: ' . ($adjustment->id ?? 'NO ID'));
            Log::info('Adjustment data: ' . json_encode($adjustment->toArray()));
            
            // Mark as pending approval after saving
            $adjustment->approved_by = null;
            $adjustment->approved_at = null;
            $adjustment->approval_status = 'pending';
            $adjustment->approval_notes = 'Awaiting approval from ' . $approvalResult['approver_role_name'];
            $adjustment->save();
            
            // Create approval request
            $approvalService->createApprovalRequest(
                'adjustments',
                $adjustment->id,
                auth()->id(),
                $approvalResult['approver_role_id'],
                'Adjustment requires approval'
            );
            
            event(new \App\Events\AdjustmentEvent($adjustment, 'created'));
            
            return redirect()->route('adjustments.index')->with('warning', __('Adjustment created but requires approval from :role', ['role' => $approvalResult['approver_role_name']]));
        } else {
            // No approval required - save normally
            \Log::info('No approval required - saving adjustment normally');
            $adjustment = (new PrepareOrder($data, $request->file('attachments'), new Adjustment()))->process()->save();
            
            // Mark as approved immediately
            $adjustment->approval_status = 'approved';
            $adjustment->approved_by = auth()->id();
            $adjustment->approved_at = now();
            $adjustment->save();
            
            event(new \App\Events\AdjustmentEvent($adjustment, 'created'));
            
            return redirect()->route('adjustments.index')->with('message', __choice('action_text', ['record' => 'Adjustment', 'action' => 'created']));
        }
    }

    public function update(AdjustmentRequest $request, Adjustment $adjustment)
    {
        $this->authorize('update', $adjustment);
        $data = $request->validated();
        $original = $adjustment->load(['items.item', 'items.unit', 'items.variations'])->replicate();
        
        // Check if approval is required BEFORE saving
        $approvalService = new \App\Services\ApprovalService();
        $approvalResult = $approvalService->requiresApproval(auth()->id(), 'adjustments');
        
        if ($approvalResult['requires'] ?? false) {
            // Approval required - save with pending status
            $adjustment = (new PrepareOrder($data, $request->file('attachments'), $adjustment))->process()->save();
            
            // Mark as pending approval after saving
            $adjustment->approved_by = null;
            $adjustment->approved_at = null;
            $adjustment->approval_status = 'pending';
            $adjustment->approval_notes = 'Awaiting approval from ' . $approvalResult['approver_role_name'];
            $adjustment->save();
            
            // Create approval request
            $approvalService->createApprovalRequest(
                'adjustments',
                $adjustment->id,
                auth()->id(),
                $approvalResult['approver_role_id'],
                'Adjustment update requires approval'
            );
            
            event(new \App\Events\AdjustmentEvent($adjustment, 'updated', $original));
            session()->flash('warning', __('Adjustment updated but requires approval from :role', ['role' => $approvalResult['approver_role_name']]));

            return $request->listing == 'yes' ? redirect()->route('adjustments.index') : back();
        } else {
            // No approval required - save normally
            $adjustment = (new PrepareOrder($data, $request->file('attachments'), $adjustment))->process()->save();
            
            // Mark as approved immediately
            $adjustment->approval_status = 'approved';
            $adjustment->approved_by = auth()->id();
            $adjustment->approved_at = now();
            $adjustment->save();
            
            event(new \App\Events\AdjustmentEvent($adjustment, 'updated', $original));
            session()->flash('message', __choice('action_text', ['record' => 'Adjustment', 'action' => 'updated']));

            return $request->listing == 'yes' ? redirect()->route('adjustments.index') : back();
        }
    }
}
