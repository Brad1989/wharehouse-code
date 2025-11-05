<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Product;
use App\Models\Inventory;

class AdminController extends Controller
{
    public function index()
    {
        $total_products = Product::count();
        $total_locations = Location::count();
        $total_quantity = Inventory::sum('quantity');

        $per_location = Location::with('inventories.product')->orderBy('name', 'asc')->get()->map(function ($loc) {
            $qty = $loc->inventories->sum('quantity');
            $distinct_products = $loc->inventories->pluck('product_id')->unique()->count();
            return [
                'location' => $loc,
                'total_quantity' => $qty,
                'distinct_products' => $distinct_products,
            ];
        });

        return view('admin.index', compact('total_products', 'total_locations', 'total_quantity', 'per_location'));
    }
}