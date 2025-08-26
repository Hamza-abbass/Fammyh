<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Area;
use App\Models\Floor;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\AreaRequest;
use App\Http\Resources\AreaResource;
use App\Http\Resources\AreaCollection;

class AreaController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->all('search', 'trashed');

        $areas = Area::with(['warehouse', 'floor'])->orderByDesc('id')->paginate();
        
        return Inertia::render('Area/Index', [
            'filters' => $filters,
            'areas' => $areas,
        ]);
    }

    public function create()
    {
        return Inertia::render('Area/Form', [
            'warehouses' => Warehouse::ofAccount()->active()->get(),
            'floors' => Floor::ofAccount()->active()->get(),
        ]);
    }

    public function store(AreaRequest $request)
    {
        $data = $request->validated();
        $data['account_id'] = auth()->user()->account_id;
        
        Area::create($data);

        return redirect()->route('areas.index')
            ->with('message', __choice('action_text', ['record' => 'Area', 'action' => 'created']));
    }

    public function show(Request $request, Area $area)
    {
        try {
            $area->load(['warehouse', 'floor']);
            
            return $request->json ? $area : Inertia::render('Area/Show', [
                'area' => new AreaResource($area)
            ]);
        } catch (\Exception $e) {
            return redirect()->route('areas.index')->with('error', 'Area not found or access denied.');
        }
    }

    public function edit(Area $area)
    {
        return Inertia::render('Area/Form', [
            'edit' => new AreaResource($area),
            'warehouses' => Warehouse::ofAccount()->active()->get(),
            'floors' => Floor::ofAccount()->active()->get(),
        ]);
    }

    public function update(AreaRequest $request, Area $area)
    {
        $data = $request->validated();
        
        $area->update($data);

        return back()->with('message', __choice('action_text', ['record' => 'Area', 'action' => 'updated']));
    }

    public function destroy(Area $area)
    {
        if ($area->delete()) {
            return redirect()->route('areas.index')
                ->with('message', __choice('action_text', ['record' => 'Area', 'action' => 'deleted']));
        }

        return back()->with('error', __('The record can not be deleted.'));
    }

    public function destroyPermanently(Area $area)
    {
        if ($area->forceDelete()) {
            return back()->with('message', __choice('action_text', ['record' => 'Area', 'action' => 'permanently deleted']));
        }

        return back()->with('error', __('The record can not be deleted.'));
    }

    public function restore(Area $area)
    {
        $area->restore();

        return back()->with('message', __choice('action_text', ['record' => 'Area', 'action' => 'restored']));
    }
}
