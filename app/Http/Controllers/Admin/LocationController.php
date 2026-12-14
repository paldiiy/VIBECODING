<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLocationRequest;
use App\Http\Requests\Admin\UpdateLocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(): View
    {
        return view('admin.locations.index', [
            'locations' => Location::query()->withCount('tickets')->orderBy('building')->orderBy('room')->get(),
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        Location::create([
            'building' => $request->validated('building'),
            'room' => $request->validated('room'),
            'is_active' => true,
        ]);

        return back()->with('success', 'Lokasi ditambahkan.');
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $location->update([
            'building' => $request->validated('building'),
            'room' => $request->validated('room'),
        ]);

        return back()->with('success', 'Lokasi diperbarui.');
    }

    public function toggle(Location $location): RedirectResponse
    {
        $location->update(['is_active' => ! $location->is_active]);

        return back()->with('success', $location->is_active ? 'Lokasi diaktifkan.' : 'Lokasi dinonaktifkan.');
    }
}
