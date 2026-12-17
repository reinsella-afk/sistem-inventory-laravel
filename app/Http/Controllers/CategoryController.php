<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $usageFilter = (string) $request->query('usage', '');

        $categories = Category::withCount('items')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($usageFilter === 'used', fn ($query) => $query->has('items'))
            ->when($usageFilter === 'unused', fn ($query) => $query->doesntHave('items'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('categories.index', [
            'categories' => $categories,
            'filters' => [
                'q' => $search,
                'usage' => $usageFilter,
            ],
        ]);
    }

    public function create(): View
    {
        return view('categories.form', [
            'category' => new Category(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCategory($request);
        $category = Category::create($validated);

        AuditLogger::record(
            'created',
            $category,
            "Menambahkan kategori barang: [{$category->code}] {$category->name}",
            null,
            $category->only(['id', 'code', 'name', 'description'])
        );

        return redirect()
            ->route('categories.index')
            ->with('status', "Kategori {$category->name} berhasil ditambahkan.");
    }

    public function edit(Category $category): View
    {
        return view('categories.form', [
            'category' => $category,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $this->validateCategory($request, $category);
        $oldValues = $category->only(['id', 'code', 'name', 'description']);

        $category->update($validated);

        AuditLogger::record(
            'updated',
            $category,
            "Memperbarui kategori barang: [{$category->code}] {$category->name}",
            $oldValues,
            $category->fresh()->only(['id', 'code', 'name', 'description'])
        );

        return redirect()
            ->route('categories.index')
            ->with('status', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->items()->exists()) {
            return back()->with('error', "Kategori {$category->name} tidak dapat dihapus karena masih digunakan oleh data barang.");
        }

        $oldValues = $category->only(['id', 'code', 'name', 'description']);
        $label = "[{$category->code}] {$category->name}";

        AuditLogger::record(
            'deleted',
            $category,
            "Menghapus kategori barang: {$label}",
            $oldValues,
            null
        );

        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('status', "Kategori {$label} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCategory(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('categories', 'code')->ignore($category?->id)],
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ], [
            'code.required' => 'Kode kategori wajib diisi.',
            'code.unique' => 'Kode kategori sudah digunakan.',
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah terdaftar.',
        ]);
    }
}
