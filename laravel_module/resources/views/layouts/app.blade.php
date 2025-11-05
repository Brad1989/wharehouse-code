<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>{{ $title ?? 'Warehouse Inventory' }}</title>
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
<header>
  <nav>
    <a href="{{ route('locations.index') }}">Locations</a>
    <a href="{{ route('products.index') }}">Products</a>
    <a href="{{ route('admin.index') }}">Admin</a>
  </nav>
</header>
<main>
  @if(session('success'))
    <div class="flash-item success">{{ session('success') }}</div>
  @endif
  @if(session('error'))
    <div class="flash-item error">{{ session('error') }}</div>
  @endif
  @yield('content')
</main>
</body>
</html>