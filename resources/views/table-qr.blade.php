<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Table QR codes | Awana Seafood</title>
  <link rel="stylesheet" href="{{ asset('styles.css') }}">
  <link rel="stylesheet" href="{{ asset('table.css') }}">
</head>
<body>
  <main class="table-qr-page">
    <div class="qr-controls">
      <a href="{{ url('/') }}">Back to order desk</a>
      <h1>Table QR codes</h1>
      <p>Print and place each code on its matching table. Codes use <strong>{{ $baseUrl }}</strong>; ensure this address is reachable from customers' phones before printing.</p>
      <button class="button button-primary" type="button" onclick="window.print()">Print table codes</button>
    </div>
    <div class="qr-grid">
      @foreach ($codes as $code)
        <section class="qr-card">
          <strong>AWANA SEAFOOD</strong>
          <h2>Table {{ $code['table'] }}</h2>
          <img src="data:image/svg+xml;base64,{{ $code['image'] }}" width="220" height="220" alt="QR code for table {{ $code['table'] }}">
          <p>Scan to register and order</p>
          <small>{{ $code['url'] }}</small>
        </section>
      @endforeach
    </div>
  </main>
</body>
</html>
