<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\AdminController;

Route::get('/', function () {
    return redirect()->route('locations.index');
});

Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
Route::post('/locations', [LocationController::class, 'store'])->name('locations.store');
Route::post('/locations/{id}/delete', [LocationController::class, 'destroy'])->name('locations.destroy');
Route::get('/locations/{id}', [LocationController::class, 'show'])->name('locations.show');
Route::post('/locations/{id}/inventory/add', [LocationController::class, 'addInventory'])->name('locations.inventory.add');
Route::post('/locations/{locationId}/inventory/{invId}/delete', [LocationController::class, 'deleteInventory'])->name('locations.inventory.delete');
Route::post('/locations/{id}/terms', [LocationController::class, 'submitTerms'])->name('locations.terms');
Route::get('/locations/export.csv', [LocationController::class, 'exportCsv'])->name('locations.export');
Route::get('/inventory/export.csv', [LocationController::class, 'exportInventoryCsv'])->name('inventory.export');

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::post('/products', [ProductController::class, 'store'])->name('products.store');
Route::post('/products/{id}/delete', [ProductController::class, 'destroy'])->name('products.destroy');
Route::post('/products/import', [ProductController::class, 'import'])->name('products.import');
Route::get('/products/export.csv', [ProductController::class, 'exportCsv'])->name('products.export');

Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');