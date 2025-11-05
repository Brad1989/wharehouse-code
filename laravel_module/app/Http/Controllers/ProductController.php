<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::orderBy('sku', 'asc')->get();
        return view('products.index', compact('products'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:255|unique:products,sku',
        ]);
        Product::create($validated);
        return redirect()->route('products.index')->with('success', 'Product added.');
    }

    public function destroy($id)
    {
        $p = Product::find($id);
        if ($p) {
            $p->delete();
            return redirect()->route('products.index')->with('success', 'Product deleted.');
        }
        return redirect()->route('products.index')->with('error', 'Product not found.');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx']);
        $file = $request->file('file')->getRealPath();
        $spreadsheet = IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true);

        // Expect header row with Name, SKU
        $header = array_shift($rows);
        $map = array_flip($header); // e.g., ['Name' => 'A', 'SKU' => 'B']
        if (!isset($map['Name']) || !isset($map['SKU'])) {
            return redirect()->route('products.index')->with('error', 'Excel must contain columns: Name, SKU');
        }

        $added = 0;
        $updated = 0;
        foreach ($rows as $row) {
            $name = trim($row[$map['Name']] ?? '');
            $sku = trim($row[$map['SKU']] ?? '');
            if ($name === '' || $sku === '') continue;
            $existing = Product::where('sku', $sku)->first();
            if ($existing) {
                if ($existing->name !== $name) {
                    $existing->name = $name;
                    $existing->save();
                    $updated++;
                }
            } else {
                Product::create(['name' => $name, 'sku' => $sku]);
                $added++;
            }
        }

        return redirect()->route('products.index')->with('success', "Import complete. Added {$added}, Updated {$updated}.");
    }

    public function exportCsv()
    {
        $response = new StreamedResponse(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['id', 'sku', 'name']);
            Product::orderBy('id', 'asc')->chunk(500, function ($chunk) use ($handle) {
                foreach ($chunk as $p) {
                    fputcsv($handle, [$p->id, $p->sku, $p->name]);
                }
            });
            fclose($handle);
        });
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', 'attachment; filename=products.csv');
        return $response;
    }
}