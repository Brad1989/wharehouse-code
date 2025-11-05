<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Product;
use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $q = trim($request->get('q', ''));
        $query = Location::query();
        if ($q !== '') {
            $like = '%' . $q . '%';
            $query->where('name', 'LIKE', $like);
        }
        $locations = $query->orderBy('name', 'asc')->get();

        return view('locations.index', compact('locations', 'q'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:locations,name',
            'address' => 'nullable|string|max:255',
        ]);
        Location::create($validated);
        return redirect()->route('locations.index')->with('success', 'Location added.');
    }

    public function destroy($id)
    {
        $loc = Location::find($id);
        if (!$loc) {
            return redirect()->route('locations.index')->with('error', 'Location not found.');
        }
        $loc->delete();
        return redirect()->route('locations.index')->with('success', 'Location deleted.');
    }

    public function show($id)
    {
        $location = Location::findOrFail($id);
        $products = Product::orderBy('sku', 'asc')->get();
        return view('locations.show', compact('location', 'products'));
    }

    public function addInventory(Request $request, $id)
    {
        $location = Location::findOrFail($id);
        $validated = $request->validate([
            'product_sku' => 'required|string',
            'quantity' => 'required|integer|min:0',
        ]);
        $product = Product::where('sku', $validated['product_sku'])->first();
        if (!$product) {
            return redirect()->route('locations.show', $id)->with('error', 'Product not found with given SKU.');
        }
        $inv = Inventory::where('location_id', $location->id)->where('product_id', $product->id)->first();
        if ($inv) {
            $inv->quantity += $validated['quantity'];
            $inv->save();
        } else {
            Inventory::create([
                'location_id' => $location->id,
                'product_id' => $product->id,
                'quantity' => $validated['quantity'],
            ]);
        }
        return redirect()->route('locations.show', $id)->with('success', 'Inventory updated.');
    }

    public function deleteInventory($locationId, $invId)
    {
        $inv = Inventory::find($invId);
        if ($inv) {
            $inv->delete();
            return redirect()->route('locations.show', $locationId)->with('success', 'Inventory entry deleted.');
        }
        return redirect()->route('locations.show', $locationId)->with('error', 'Inventory entry not found.');
    }

    public function submitTerms(Request $request, $id)
    {
        $location = Location::findOrFail($id);
        $validated = $request->validate([
            'agree' => 'required',
            'signer_name' => 'required|string|max:255',
            'signature_data' => 'required|string',
        ]);

        $location->terms_agreed = true;
        $location->signer_name = $validated['signer_name'];
        $location->agreed_at = Carbon::now();
        $location->signature_data = $validated['signature_data'];
        $location->save();

        return redirect()->route('locations.show', $id)->with('success', 'Terms accepted.');
    }

    public function exportCsv()
    {
        $response = new StreamedResponse(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['id', 'name', 'address', 'active', 'terms_agreed', 'signer_name', 'agreed_at']);
            Location::orderBy('id', 'asc')->chunk(500, function ($chunk) use ($handle) {
                foreach ($chunk as $loc) {
                    fputcsv($handle, [
                        $loc->id,
                        $loc->name,
                        $loc->address ?? '',
                        $loc->active ? 1 : 0,
                        $loc->terms_agreed ? 1 : 0,
                        $loc->signer_name ?? '',
                        $loc->agreed_at ? $loc->agreed_at->toIso8601String() : '',
                    ]);
                }
            });
            fclose($handle);
        });
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename=locations.csv');
        return $response;
    }

    public function exportInventoryCsv()
    {
        $response = new StreamedResponse(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['location_id', 'location_name', 'product_id', 'product_sku', 'product_name', 'quantity']);
            Inventory::with(['location', 'product'])->orderBy('id', 'asc')->chunk(500, function ($chunk) use ($handle) {
                foreach ($chunk as $inv) {
                    fputcsv($handle, [
                        $inv->location->id,
                        $inv->location->name,
                        $inv->product->id,
                        $inv->product->sku,
                        $inv->product->name,
                        $inv->quantity,
                    ]);
                }
            });
            fclose($handle);
        });
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename=inventory.csv');
        return $response;
    }
}