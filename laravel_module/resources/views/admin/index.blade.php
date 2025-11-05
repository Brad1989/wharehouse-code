@extends('layouts.app')

@section('content')
<h1>Admin Dashboard</h1>

<section>
  <div class="stats">
    <div class="stat">
      <div class="label">Total Products</div>
      <div class="value">{{ $total_products }}</div>
    </div>
    <div class="stat">
      <div class="label">Total Locations</div>
      <div class="value">{{ $total_locations }}</div>
    </div>
    <div class="stat">
      <div class="label">Total Quantity Across All Locations</div>
      <div class="value">{{ $total_quantity }}</div>
    </div>
  </div>
</section>

<section>
  <h2>Per Location Summary</h2>
  <table>
    <thead>
      <tr>
        <th>Location</th>
        <th>Distinct Products</th>
        <th>Total Quantity</th>
        <th>Terms Agreed</th>
      </tr>
    </thead>
    <tbody>
      @foreach($per_location as $row)
        <tr>
          <td><a href="{{ route('locations.show', $row['location']->id) }}">{{ $row['location']->name }}</a></td>
          <td>{{ $row['distinct_products'] }}</td>
          <td>{{ $row['total_quantity'] }}</td>
          <td>{{ $row['location']->terms_agreed ? 'Yes' : 'No' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</section>

<section>
  <h2>Data Exports</h2>
  <ul>
    <li><a href="{{ route('products.export') }}">Download Products CSV</a></li>
    <li><a href="{{ route('locations.export') }}">Download Locations CSV</a></li>
    <li><a href="{{ route('inventory.export') }}">Download Inventory CSV</a></li>
  </ul>
</section>
@endsection