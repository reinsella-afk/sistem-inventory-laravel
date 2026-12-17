<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $emailFilter = (string) $request->query('has_email', '');

        $suppliers = Supplier::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->when($emailFilter === 'yes', fn ($query) => $query->whereNotNull('email')->where('email', '!=', ''))
            ->when($emailFilter === 'no', fn ($query) => $query->where(fn ($sub) => $sub->whereNull('email')->orWhere('email', '')))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('suppliers.index', [
            'suppliers' => $suppliers,
            'filters' => [
                'q' => $search,
                'has_email' => $emailFilter,
            ],
        ]);
    }

    public function create(): View
    {
        return view('suppliers.form', [
            'supplier' => new Supplier(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSupplier($request);
        $supplier = Supplier::create($validated);

        AuditLogger::record(
            'created',
            $supplier,
            "Menambahkan supplier baru: {$supplier->name}",
            null,
            $supplier->only(['id', 'name', 'phone', 'email', 'address'])
        );

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Supplier {$supplier->name} berhasil ditambahkan.");
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', [
            'supplier' => $supplier,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $this->validateSupplier($request);
        $oldValues = $supplier->only(['id', 'name', 'phone', 'email', 'address']);

        $supplier->update($validated);

        AuditLogger::record(
            'updated',
            $supplier,
            "Memperbarui data supplier: {$supplier->name}",
            $oldValues,
            $supplier->fresh()->only(['id', 'name', 'phone', 'email', 'address'])
        );

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Data supplier {$supplier->name} berhasil diperbarui.");
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        $oldValues = $supplier->only(['id', 'name', 'phone', 'email', 'address']);
        $name = $supplier->name;

        AuditLogger::record(
            'deleted',
            $supplier,
            "Menghapus supplier: {$name}",
            $oldValues,
            null
        );

        $supplier->delete();

        return redirect()
            ->route('suppliers.index')
            ->with('status', "Supplier {$name} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSupplier(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama supplier wajib diisi.',
            'phone.required' => 'Nomor telepon supplier wajib diisi.',
            'email.email' => 'Format email supplier tidak valid.',
        ]);
    }
}
