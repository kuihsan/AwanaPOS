<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Table {{ $table }} | Awana Seafood</title>
  <link rel="stylesheet" href="{{ asset('styles.css') }}">
  <link rel="stylesheet" href="{{ asset('table.css') }}">
  @if ($registration)
    <script>
      window.tableOrder = {{ Illuminate\Support\Js::from(['menu' => $menu, 'requestId' => $requestId, 'orderUrl' => route('table.order', ['table' => $table]), 'table' => $table]) }};
    </script>
    <script src="{{ asset('table-order.js') }}" defer></script>
  @endif
</head>
<body>
  <header class="topbar"><a class="brand" href="{{ route('table.show', ['table' => $table]) }}"><span class="brand-mark">A</span><strong>AWANA SEAFOOD</strong></a><span>Table {{ $table }}</span></header>
  <main class="customer-page">
    @if (! $registration)
      <section class="customer-registration">
        <p class="eyebrow">WELCOME TO AWANA SEAFOOD</p>
        <h1>Register for table {{ $table }}</h1>
        <p>Please enter your name and phone number before ordering.</p>
        @if ($errors->any())
          <div class="notice error" role="alert">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
          </div>
        @endif
        <form method="post" action="{{ route('table.register', ['table' => $table]) }}">
          @csrf
          <label class="field-label">Name
            <input name="name" value="{{ old('name') }}" maxlength="255" autocomplete="name" required>
          </label>
          <label class="field-label">Phone number
            <input name="phone" type="tel" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" required>
          </label>
          <button class="button button-primary" type="submit">Continue to menu</button>
        </form>
      </section>
    @else
      <div class="page-heading">
        <div><p class="eyebrow">TABLE {{ $table }}</p><h1>Welcome, {{ $registration->name }}</h1><p class="muted">Choose your dishes and send your order to staff.</p></div>
      </div>
      <p><a href="{{ route('table.show', ['table' => $table, 'register' => 1]) }}">Not you? Register again</a></p>
      <p>For market-priced and custom-priced dishes, please ask staff. Payment is made with staff.</p>
      <p id="customer-notice" class="notice" role="status" aria-live="polite" hidden></p>
      <label class="search-box">Search <input id="customer-search" type="search" placeholder="Search dishes or code"></label>
      <form id="customer-order-form">
        <div id="customer-menu" class="customer-menu"></div>
        <div class="customer-checkout">
          <strong id="customer-total">Total: RM 0.00</strong>
          <button class="button button-primary" id="customer-submit" type="submit">Send order</button>
        </div>
      </form>
    @endif
  </main>
</body>
</html>
