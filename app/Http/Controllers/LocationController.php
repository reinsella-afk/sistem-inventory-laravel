<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $warehouseFilter = (string) $request->query('warehouse', '');

        $locations = Location::withCount('items')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('warehouse', 'like', "%{$search}%")
                        ->orWhere('rack', 'like', "%{$search}%")
                        ->orWhere('location_name', 'like', "%{$search}%");
                });
            })
            ->when($warehouseFilter !== '', fn ($query) => $query->where('warehouse', $warehouseFilter))
            ->orderBy('warehouse')
            ->orderBy('rack')
            ->paginate(10)
            ->withQueryString();

        $warehouses = Location::query()
            ->select('warehouse')
            ->distinct()
            ->orderBy('warehouse')
            ->pluck('warehouse');

        return view('locations.index', [
            'locations' => $locations,
            'warehouses' => $warehouses,
            'filters' => [
                'q' => $search,
                'warehouse' => $warehouseFilter,
            ],
        ]);
    }

    public function create(): View
    {
        return view('locations.form', [
            'location' => new Location(['capacity' => 100]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLocation($request);
        $location = Location::create($validated);

        AuditLogger::record(
            'created',
            $location,
            "Menambahkan lokasi gudang: {$location->displayLabel()}",
            null,
            $location->only(['id', 'warehouse', 'rack', 'location_name', 'capacity'])
        );

        return redirect()
            ->route('locations.index')
            ->with('status', "Lokasi {$location->displayLabel()} berhasil ditambahkan.");
    }

    public function edit(Location $location): View
    {
        return view('locations.form', [
            'location' => $location,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $validated = $this->validateLocation($request, $location);
        $oldValues = $location->only(['id', 'warehouse', 'rack', 'location_name', 'capacity']);

        $location->update($validated);

        AuditLogger::record(
            'updated',
            $location,
            "Memperbarui lokasi gudang: {$location->displayLabel()}",
            $oldValues,
            $location->fresh()->only(['id', 'warehouse', 'rack', 'location_name', 'capacity'])
        );

        return redirect()
            ->route('locations.index')
            ->with('status', "Lokasi {$location->displayLabel()} berhasil diperbarui.");
    }

    public function destroy(Location $location): RedirectResponse
    {
        if ($location->items()->exists()) {
            return back()->with('error', "Lokasi {$location->displayLabel()} tidak dapat dihapus karena masih ditempati oleh data barang.");
        }

        $oldValues = $location->only(['id', 'warehouse', 'rack', 'location_name', 'capacity']);
        $label = $location->displayLabel();

        AuditLogger::record(
            'deleted',
            $location,
            "Menghapus lokasi gudang: {$label}",
            $oldValues,
            null
        );

        $location->delete();

        return redirect()
            ->route('locations.index')
            ->with('status', "Lokasi {$label} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateLocation(Request $request, ?Location $location = null): array
    {
        $uniqueSlot = Rule::unique('locations')
            ->where(fn ($query) => $query
                ->where('warehouse', $request->input('warehouse'))
                ->where('rack', $request->input('rack'))
                ->where('location_name', $request->input('location_name')))
            ->ignore($location?->id);

        return $request->validate([
            'warehouse' => ['required', 'string', 'max:100'],
            'rack' => ['required', 'string', 'max:60'],
            'location_name' => ['required', 'string', 'max:120', $uniqueSlot],
            'capacity' => ['required', 'integer', 'min:1'],
        ], [
            'warehouse.required' => 'Nama gudang wajib diisi.',
            'rack.required' => 'Kode atau nama rak wajib diisi.',
            'location_name.required' => 'Nama zona/lokasi wajib diisi.',
            'location_name.unique' => 'Kombinasi gudang, rak, dan lokasi tersebut sudah ada.',
            'capacity.required' => 'Kapasitas lokasi wajib diisi.',
            'capacity.integer' => 'Kapasitas harus berupa angka bulat.',
            'capacity.min' => 'Kapasitas minimal 1 unit.',
        ]);
    }
}
