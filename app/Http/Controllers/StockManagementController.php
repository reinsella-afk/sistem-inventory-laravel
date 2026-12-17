<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = (string) $request->query('category_id', '');
        $locationId = (string) $request->query('location_id', '');
        $statusFilter = (string) $request->query('status', '');

        $items = Item::with(['category', 'unit', 'location'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('sku', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                });
            })
            ->when($categoryId !== '', fn ($query) => $query->where('category_id', $categoryId))
            ->when($locationId !== '', fn ($query) => $query->where('location_id', $locationId))
            ->when($statusFilter === 'low', fn ($query) => $query->whereColumn('stock', '<=', 'min_stock'))
            ->when($statusFilter === 'safe', fn ($query) => $query->whereColumn('stock', '>', 'min_stock'))
            ->orderByRaw('CASE WHEN stock <= min_stock THEN 0 ELSE 1 END')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $totalSku = Item::count();
        $lowCount = Item::lowStock()->count();
        $safeCount = max(0, $totalSku - $lowCount);
        $totalUnits = (int) Item::sum('stock');

        return view('stock.index', [
            'items' => $items,
            'categories' => Category::orderBy('name')->get(),
            'locations' => Location::orderBy('warehouse')->orderBy('rack')->get(),
            'stats' => [
                'totalSku' => $totalSku,
                'safeCount' => $safeCount,
                'lowCount' => $lowCount,
                'totalUnits' => $totalUnits,
            ],
            'filters' => [
                'q' => $search,
                'category_id' => $categoryId,
                'location_id' => $locationId,
                'status' => $statusFilter,
            ],
        ]);
    }
}
