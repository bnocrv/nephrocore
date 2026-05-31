<?php

namespace App\Http\Controllers\Admin\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Inventory\Product;
use App\Models\Inventory\StockBatch;
use App\Models\Inventory\StockMovement;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::query()
            ->withSum('batches as current_stock', 'current_quantity')
            ->withCount('batches')
            ->orderBy('name')
            ->paginate(15);

        return view('stock.index', [
            'products' => $products,
            'criticalCount' => Product::query()->withSum('batches as current_stock', 'current_quantity')->get()->filter(fn (Product $product): bool => (float) ($product->current_stock ?? 0) <= (float) $product->minimum_stock)->count(),
            'expiringBatches' => StockBatch::query()->with('product')->whereBetween('expires_at', [today(), today()->addDays(45)])->orderBy('expires_at')->limit(6)->get(),
            'movements' => StockMovement::query()->with(['product', 'stockBatch', 'user'])->latest()->limit(6)->get(),
        ]);
    }
}
