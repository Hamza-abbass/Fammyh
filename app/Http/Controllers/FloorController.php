<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Floor;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use App\Http\Requests\FloorRequest;
use App\Http\Resources\FloorResource;
use App\Http\Resources\FloorCollection;

class FloorController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->all('search', 'trashed');

        return Inertia::render('Floor/Index', [
            'filters' => $filters,
            'floors' => new FloorCollection(
                Floor::with('warehouse')->filter($filters)->orderByDesc('id')->paginate()->withQueryString()
            ),
        ]);
    }

    public function create()
    {
        return Inertia::render('Floor/Form', [
            'warehouses' => Warehouse::ofAccount()->active()->get(),
        ]);
    }

    public function store(FloorRequest $request)
    {
        $data = $request->validated();
        $data['account_id'] = auth()->user()->account_id;
        
        Floor::create($data);

        return redirect()->route('floors.index')
            ->with('message', __choice('action_text', ['record' => 'Floor', 'action' => 'created']));
    }

    public function show(Request $request, Floor $floor)
    {
        try {
            $floor->load(['warehouse']);
            
            return $request->json ? $floor : Inertia::render('Floor/Show', [
                'floor' => new FloorResource($floor)
            ]);
        } catch (\Exception $e) {
            return redirect()->route('floors.index')->with('error', 'Floor not found or access denied.');
        }
    }

    public function edit(Floor $floor)
    {
        return Inertia::render('Floor/Form', [
            'edit' => new FloorResource($floor),
            'warehouses' => Warehouse::ofAccount()->active()->get(),
        ]);
    }

    public function update(FloorRequest $request, Floor $floor)
    {
        $data = $request->validated();
        
        $floor->update($data);

        return back()->with('message', __choice('action_text', ['record' => 'Floor', 'action' => 'updated']));
    }

    public function destroy(Floor $floor)
    {
        if ($floor->delete()) {
            return redirect()->route('floors.index')
                ->with('message', __choice('action_text', ['record' => 'Floor', 'action' => 'deleted']));
        }

        return back()->with('error', __('The record can not be deleted.'));
    }

    public function destroyPermanently(Floor $floor)
    {
        if ($floor->forceDelete()) {
            return back()->with('message', __choice('action_text', ['record' => 'Floor', 'action' => 'permanently deleted']));
        }

        return back()->with('error', __('The record can not be deleted.'));
    }

    public function restore(Floor $floor)
    {
        $floor->restore();

        return back()->with('message', __choice('action_text', ['record' => 'Floor', 'action' => 'restored']));
    }
}