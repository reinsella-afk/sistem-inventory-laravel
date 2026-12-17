<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $usageFilter = (string) $request->query('usage', '');

        $units = Unit::withCount('items')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('abbreviation', 'like', "%{$search}%");
                });
            })
            ->when($usageFilter === 'used', fn ($query) => $query->has('items'))
            ->when($usageFilter === 'unused', fn ($query) => $query->doesntHave('items'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('units.index', [
            'units' => $units,
            'filters' => [
                'q' => $search,
                'usage' => $usageFilter,
            ],
        ]);
    }

    public function create(): View
    {
        return view('units.form', [
            'unit' => new Unit(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateUnit($request);
        $unit = Unit::create($validated);

        AuditLogger::record(
            'created',
            $unit,
            "Menambahkan satuan barang: {$unit->name} ({$unit->abbreviation})",
            null,
            $unit->only(['id', 'name', 'abbreviation'])
        );

        return redirect()
            ->route('units.index')
            ->with('status', "Satuan {$unit->name} ({$unit->abbreviation}) berhasil ditambahkan.");
    }

    public function edit(Unit $unit): View
    {
        return view('units.form', [
            'unit' => $unit,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $validated = $this->validateUnit($request, $unit);
        $oldValues = $unit->only(['id', 'name', 'abbreviation']);

        $unit->update($validated);

        AuditLogger::record(
            'updated',
            $unit,
            "Memperbarui satuan barang: {$unit->name} ({$unit->abbreviation})",
            $oldValues,
            $unit->fresh()->only(['id', 'name', 'abbreviation'])
        );

        return redirect()
            ->route('units.index')
            ->with('status', "Satuan {$unit->name} berhasil diperbarui.");
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        if ($unit->items()->exists()) {
            return back()->with('error', "Satuan {$unit->name} tidak dapat dihapus karena masih digunakan oleh data barang.");
        }

        $oldValues = $unit->only(['id', 'name', 'abbreviation']);
        $label = "{$unit->name} ({$unit->abbreviation})";

        AuditLogger::record(
            'deleted',
            $unit,
            "Menghapus satuan barang: {$label}",
            $oldValues,
            null
        );

        $unit->delete();

        return redirect()
            ->route('units.index')
            ->with('status', "Satuan {$label} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUnit(Request $request, ?Unit $unit = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('units', 'name')->ignore($unit?->id)],
            'abbreviation' => ['required', 'string', 'max:20', Rule::unique('units', 'abbreviation')->ignore($unit?->id)],
        ], [
            'name.required' => 'Nama satuan wajib diisi.',
            'name.unique' => 'Nama satuan tersebut sudah terdaftar.',
            'abbreviation.required' => 'Singkatan satuan wajib diisi.',
            'abbreviation.unique' => 'Singkatan satuan tersebut sudah digunakan.',
        ]);
    }
}
