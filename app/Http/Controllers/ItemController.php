<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\SystemSetting;
use App\Models\Unit;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = (string) $request->query('category_id', '');
        $locationId = (string) $request->query('location_id', '');
        $stockStatus = (string) $request->query('stock_status', '');

        $items = Item::with(['category', 'unit', 'location'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('sku', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== '', fn ($query) => $query->where('category_id', $categoryId))
            ->when($locationId !== '', fn ($query) => $query->where('location_id', $locationId))
            ->when($stockStatus !== '', function ($query) use ($stockStatus): void {
                if ($stockStatus === 'low') {
                    $query->whereColumn('stock', '<=', 'min_stock');
                } elseif ($stockStatus === 'safe') {
                    $query->whereColumn('stock', '>', 'min_stock');
                }
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('items.index', [
            'items' => $items,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('warehouse')->orderBy('rack')->get(),
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'location_id' => $locationId,
                'stock_status' => $stockStatus,
            ],
        ]);
    }

    public function create(): View
    {
        return view('items.form', [
            'item' => new Item(['stock' => 0, 'min_stock' => (int) SystemSetting::getValue('default_min_stock', '10')]),
            'categories' => Category::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'locations' => Location::orderBy('warehouse')->orderBy('rack')->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateItem($request);
        $item = Item::create($validated);

        AuditLogger::record(
            'created',
            $item,
            "Menambahkan barang baru: [{$item->sku}] {$item->name}",
            null,
            $item->only(['id', 'sku', 'name', 'category_id', 'unit_id', 'stock', 'min_stock', 'location_id'])
        );

        return redirect()
            ->route('items.index')
            ->with('status', "Barang {$item->name} berhasil ditambahkan.");
    }

    public function edit(Item $item): View
    {
        return view('items.form', [
            'item' => $item,
            'categories' => Category::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'locations' => Location::orderBy('warehouse')->orderBy('rack')->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $validated = $this->validateItem($request, $item);
        $oldValues = $item->only(['id', 'sku', 'name', 'category_id', 'unit_id', 'stock', 'min_stock', 'location_id']);

        $item->update($validated);

        AuditLogger::record(
            'updated',
            $item,
            "Memperbarui data barang: [{$item->sku}] {$item->name}",
            $oldValues,
            $item->fresh()->only(['id', 'sku', 'name', 'category_id', 'unit_id', 'stock', 'min_stock', 'location_id'])
        );

        return redirect()
            ->route('items.index')
            ->with('status', "Data barang {$item->name} berhasil diperbarui.");
    }

    public function destroy(Item $item): RedirectResponse
    {
        $oldValues = $item->only(['id', 'sku', 'name', 'category_id', 'unit_id', 'stock', 'min_stock', 'location_id']);
        $label = "[{$item->sku}] {$item->name}";

        AuditLogger::record(
            'deleted',
            $item,
            "Menghapus barang: {$label}",
            $oldValues,
            null
        );

        $item->delete();

        return redirect()
            ->route('items.index')
            ->with('status', "Barang {$label} berhasil dihapus.");
    }

    public function stockCard(Request $request, Item $item): View
    {
        $item->load(['category', 'unit', 'location']);

        $typeFilter = (string) $request->query('type', '');
        $search = trim((string) $request->query('q', ''));

        $allTransactions = $item->transactions()
            ->with('user')
            ->orderBy('transacted_at')
            ->orderBy('id')
            ->get();

        $totalIn = (int) $allTransactions->where('type', 'in')->sum('quantity');
        $totalOut = (int) $allTransactions->where('type', 'out')->sum('quantity');
        $openingBalance = (int) $item->stock - ($totalIn - $totalOut);

        $running = $openingBalance;
        $ledger = $allTransactions->map(function ($tx) use (&$running): array {
            $before = $running;
            $delta = $tx->type === 'in' ? (int) $tx->quantity : -(int) $tx->quantity;
            $running += $delta;

            return [
                'id' => $tx->id,
                'reference_code' => $tx->reference_code,
                'type' => $tx->type,
                'quantity' => (int) $tx->quantity,
                'balance_before' => $before,
                'balance_after' => $running,
                'user_name' => $tx->user?->name ?? 'Sistem',
                'user_role' => $tx->user?->roleLabel() ?? '-',
                'status' => $tx->status,
                'notes' => $tx->notes,
                'transacted_at' => $tx->transacted_at,
            ];
        })->reverse()->values();

        if (in_array($typeFilter, ['in', 'out'], true)) {
            $ledger = $ledger->where('type', $typeFilter)->values();
        }

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $ledger = $ledger->filter(function (array $row) use ($needle): bool {
                return str_contains(mb_strtolower((string) $row['reference_code']), $needle)
                    || str_contains(mb_strtolower((string) ($row['notes'] ?? '')), $needle)
                    || str_contains(mb_strtolower((string) $row['user_name']), $needle);
            })->values();
        }

        return view('items.stock-card', [
            'item' => $item,
            'openingBalance' => $openingBalance,
            'totalIn' => $totalIn,
            'totalOut' => $totalOut,
            'ledger' => $ledger,
            'filters' => [
                'type' => $typeFilter,
                'q' => $search,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateItem(Request $request, ?Item $item = null): array
    {
        return $request->validate([
            'sku' => ['required', 'string', 'max:40', Rule::unique('items', 'sku')->ignore($item?->id)],
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'stock' => ['required', 'integer', 'min:0'],
            'min_stock' => ['required', 'integer', 'min:0'],
        ], [
            'sku.required' => 'Kode barang wajib diisi.',
            'sku.unique' => 'Kode barang tersebut sudah digunakan.',
            'name.required' => 'Nama barang wajib diisi.',
            'category_id.required' => 'Kategori barang wajib dipilih.',
            'category_id.exists' => 'Kategori barang tidak valid.',
            'unit_id.required' => 'Satuan barang wajib dipilih.',
            'unit_id.exists' => 'Satuan barang tidak valid.',
            'location_id.required' => 'Lokasi/gudang wajib dipilih.',
            'location_id.exists' => 'Lokasi/gudang tidak valid.',
            'stock.required' => 'Jumlah stok wajib diisi.',
            'stock.integer' => 'Jumlah stok harus berupa angka bulat.',
            'stock.min' => 'Jumlah stok tidak boleh negatif.',
            'min_stock.required' => 'Stok minimum wajib diisi.',
            'min_stock.integer' => 'Stok minimum harus berupa angka bulat.',
            'min_stock.min' => 'Stok minimum tidak boleh negatif.',
        ]);
    }
}
