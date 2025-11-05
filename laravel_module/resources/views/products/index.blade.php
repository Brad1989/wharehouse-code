@extends('layouts.app')

@section('content')
<h1>Products</h1>

<section class="add-form">
  <h2>Add Product</h2>
  <form method="post" action="{{ route('products.store') }}">
    @csrf
    <label>Name
      <input type="text" name="name" required>
    </label>
    <label>SKU
      <input type="text" name="sku" required>
    </label>
    <button type="submit">Add</button>
  </form>
</section>

<section class="import-export">
  <h2>Import/Export</h2>
  <form method="post" action="{{ route('products.import') }}" enctype="multipart/form-data" class="inline">
    @csrf
    <label>Upload Excel (.xlsx)
      <input type="file" name="file" accept=".xlsx" required>
    </label>
    <button type="submit">Import</button>
  </form>
  <a href="{{ route('products.export') }}" class="button">Export Products CSV</a>
</section>

<section class="list">
  <h2>Product Catalog ({{ count($products) }})</h2>
  <table>
    <thead>
      <tr>
        <th>SKU</th>
        <th>Name</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      @foreach($products as $p)
        <tr>
          <td>{{ $p->sku }}</td>
          <td>{{ $p->name }}</td>
          <td>
            <form method="post" action="{{ route('products.destroy', $p->id) }}" onsubmit="return confirm('Delete product {{ $p->sku }}?');">
              @csrf
              <button type="submit" class="danger">Delete</button>
            </form>
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</section>

@endsection