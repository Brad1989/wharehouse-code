@extends('layouts.app')

@section('content')
<h1>Location: {{ $location->name }}</h1>
<p>Address: {{ $location->address ?? '-' }}</p>

<section>
  <h2>Inventory</h2>
  <form method="post" action="{{ route('locations.inventory.add', $location->id) }}" class="inline">
    @csrf
    <label>Product SKU
      <input type="text" name="product_sku" list="product_skus" required placeholder="Type or pick SKU">
    </label>
    <datalist id="product_skus">
      @foreach($products as $p)
        <option value="{{ $p->sku }}">{{ $p->name }}</option>
      @endforeach
    </datalist>
    <label>Quantity
      <input type="number" name="quantity" min="0" value="0" required>
    </label>
    <button type="submit">Add/Update</button>
    <a href="{{ route('inventory.export') }}" class="button">Export Inventory CSV</a>
  </form>

  <table>
    <thead>
      <tr>
        <th>SKU</th>
        <th>Name</th>
        <th>Quantity</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      @foreach($location->inventories as $inv)
        <tr>
          <td>{{ $inv->product->sku }}</td>
          <td>{{ $inv->product->name }}</td>
          <td>{{ $inv->quantity }}</td>
          <td>
            <form method="post" action="{{ route('locations.inventory.delete', [$location->id, $inv->id]) }}" onsubmit="return confirm('Delete inventory entry for {{ $inv->product->sku }}?');">
              @csrf
              <button type="submit" class="danger">Delete</button>
            </form>
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</section>

<section>
  <h2>Terms &amp; Conditions Agreement</h2>
  @if($location->terms_agreed)
    <p>Status: Agreed by {{ $location->signer_name }} on {{ optional($location->agreed_at)->format('Y-m-d H:i') }}</p>
    <div class="signature-preview">
      @if($location->signature_data)
        <img src="{{ $location->signature_data }}" alt="Signature" style="max-width:300px;border:1px solid #ccc;">
      @endif
    </div>
  @else
    <p>Please review and accept the terms and conditions below.</p>
    <div class="terms-box">
      <p>By operating this location, you agree to comply with company policies for inventory accuracy, audit cooperation, and data integrity. You acknowledge responsibility for timely updates to product movements and adherence to safety and handling guidelines.</p>
    </div>
    <form method="post" action="{{ route('locations.terms', $location->id) }}" id="terms-form">
      @csrf
      <label><input type="checkbox" name="agree" required> I agree to the terms and conditions</label>
      <label>Signer full name
        <input type="text" name="signer_name" required>
      </label>
      <div>
        <canvas id="signature-pad" width="500" height="200" style="border:1px solid #aaa; background:#fff;"></canvas>
      </div>
      <input type="hidden" name="signature_data" id="signature-data">
      <div class="signature-actions">
        <button type="button" id="clear-signature">Clear</button>
        <button type="button" id="save-signature">Save Signature</button>
      </div>
      <button type="submit">Submit Agreement</button>
    </form>
    <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
    <script>
      const canvas = document.getElementById('signature-pad');
      function resizeCanvas() {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        canvas.width = 500 * ratio;
        canvas.height = 200 * ratio;
        canvas.style.width = '500px';
        canvas.style.height = '200px';
        const ctx = canvas.getContext('2d');
        ctx.scale(ratio, ratio);
      }
      resizeCanvas();
      const signaturePad = new SignaturePad(canvas, { backgroundColor: 'rgba(255, 255, 255, 1)' });

      document.getElementById('clear-signature').addEventListener('click', function() {
        signaturePad.clear();
      });
      document.getElementById('save-signature').addEventListener('click', function() {
        if (signaturePad.isEmpty()) {
          alert('Please provide a signature first.');
          return;
        }
        const dataUrl = signaturePad.toDataURL('image/png');
        document.getElementById('signature-data').value = dataUrl;
        alert('Signature saved. You may submit the form.');
      });
      document.getElementById('terms-form').addEventListener('submit', function(e) {
        if (signaturePad.isEmpty() || !document.getElementById('signature-data').value) {
          e.preventDefault();
          alert('Please save your signature before submitting.');
        }
      });
    </script>
  @endif
</section>
@endsection