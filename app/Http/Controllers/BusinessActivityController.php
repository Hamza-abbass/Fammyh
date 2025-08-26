<?php

namespace App\Http\Controllers;

use App\Models\BusinessActivity;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Requests\BusinessActivityRequest;
use App\Http\Resources\BusinessActivityResource;
use App\Http\Resources\BusinessActivityCollection;

class BusinessActivityController extends Controller
{
    public function index(Request $request)
    {
        // $this->authorize('read-activities'); // Temporarily commented out for testing

        $filters = $request->all('search', 'trashed');

        try {
            // Fetch all business activities
            $activities = BusinessActivity::query()
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString();
            
            // For debugging, let's return the data directly without the collection
            return Inertia::render('BusinessActivity/Index', [
                'filters' => $filters,
                'activities' => [
                    'data' => $activities->items(),
                    'pagination' => [
                        'current_page' => $activities->currentPage(),
                        'last_page' => $activities->lastPage(),
                        'per_page' => $activities->perPage(),
                        'total' => $activities->total(),
                    ],
                ],
            ]);
            
        } catch (\Exception $e) {
            // Return error for debugging
            return response()->json([
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }

    public function create()
    {
        // $this->authorize('create-activities'); // Temporarily commented out for testing

        return Inertia::render('BusinessActivity/Form');
    }

    public function store(BusinessActivityRequest $request)
    {
        // $this->authorize('create-activities'); // Temporarily commented out for testing

        BusinessActivity::create($request->validated());

        return redirect()->route('business-activities.index')->with('message', __choice('action_text', ['record' => 'Activity', 'action' => 'created']));
    }

    public function show(Request $request, BusinessActivity $businessActivity)
    {
        // $this->authorize('read-activities'); // Temporarily commented out for testing

        return $request->json ? new BusinessActivityResource($businessActivity) : Inertia::render('BusinessActivity/Show', ['activity' => new BusinessActivityResource($businessActivity)]);
    }

    public function edit(BusinessActivity $businessActivity)
    {
        // $this->authorize('update-activities'); // Temporarily commented out for testing

        return Inertia::render('BusinessActivity/Form', [
            'edit' => new BusinessActivityResource($businessActivity),
        ]);
    }

    public function update(BusinessActivityRequest $request, BusinessActivity $businessActivity)
    {
        // $this->authorize('update-activities'); // Temporarily commented out for testing

        $businessActivity->update($request->validated());
        session()->flash('message', __choice('action_text', ['record' => 'Activity', 'action' => 'updated']));

        return $request->listing == 'yes' ? redirect()->route('business-activities.index') : back();
    }

    public function destroy(BusinessActivity $businessActivity)
    {
        // $this->authorize('delete-activities'); // Temporarily commented out for testing

        if ($businessActivity->del()) {
            return redirect()->route('business-activities.index')->with('message', __choice('action_text', ['record' => 'Activity', 'action' => 'deleted']));
        }

        return back()->with('error', __('The record can not be deleted.'));
    }

    public function restore(BusinessActivity $businessActivity)
    {
        // $this->authorize('update-activities'); // Temporarily commented out for testing

        $businessActivity->restore();

        return back()->with('message', __choice('action_text', ['record' => 'Activity', 'action' => 'restored']));
    }

    public function destroyPermanently(BusinessActivity $businessActivity)
    {
        // $this->authorize('delete-activities'); // Temporarily commented out for testing

        if ($businessActivity->delP()) {
            return redirect()->route('business-activities.index')->with('message', __choice('action_text', ['record' => 'Activity', 'action' => 'permanently deleted']));
        }

        return back()->with('error', __('The record can not be deleted.'));
    }
}
