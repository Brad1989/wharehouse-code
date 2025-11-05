@extends('layouts.app')

@section('content')
<h1>Locations</h1>

<div class="actions">
  <form method="get" action="{{ route('locations.index') }}" class="inline">
    <input type="text" name="q" placeholder="Search locations..." value="{{ $q }}">
    <button type="submit">Search</button>
    <a href="{{ route('locations.export') }}" class="button">Export CSV</a>
  </form>
</div>

<section class="add-form">
  <h2>Add Location</h2>
  <form method="post" action="{{ route('locations.store') }}">
    @csrf
    <label>Name
      <input type="text" name="name" required>
    </label>
    <label>Address
      <input type="text" name="address">
    </label>
    <button type="submit">Add</button>
  </form>
</section>

<section class="list">
  <h2>Location List ({{ count($locations) }})</h2>
  <table>
    <thead>
      <tr>
        <th>Name</th>
        <th>Address</th>
        <th>Terms</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      @foreach($locations as $loc)
        <tr>
          <td><a href="{{ route('locations.show', $loc->id) }}">{{ $loc->name }}</a></td>
          <td>{{ $loc->address }}</td>
          <td>
            @if($loc->terms_agreed)
              Agreed by {{ $loc->signer_name }} on {{ optional($loc->agreed_at)->format('Y-m-d') }}
            @else
              Not agreed
            @endif
          </td>
          <td>
            <form method="post" action="{{ route('locations.destroy', $loc->id) }}" onsubmit="return confirm('Delete location {{ $loc->name }}?');">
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