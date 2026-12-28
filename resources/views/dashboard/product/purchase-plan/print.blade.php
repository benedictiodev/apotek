<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" translate="no" class="notranslate">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="google" content="notranslate">
  <title>Cetak Rencana Pembelian - {{ $plan->title }}</title>
  <style>
    body { font-family: Arial, sans-serif; font-size: 12px; color: #111; margin: 24px; }
    h1 { font-size: 20px; margin: 0 0 4px; }
    h2 { font-size: 14px; margin: 18px 0 8px; }
    .muted { color: #555; }
    .meta { margin: 12px 0 18px; width: 100%; border-collapse: collapse; }
    .meta td { padding: 4px 6px; vertical-align: top; }
    .meta .label { width: 160px; font-weight: bold; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
    table.items th, table.items td { border: 1px solid #333; padding: 6px 8px; }
    table.items th { background: #f2f2f2; text-align: left; }
    .text-center { text-align: center; }
    .footer { margin-top: 28px; font-size: 11px; color: #555; }
    .no-print { margin-bottom: 16px; }
    .btn { display: inline-block; padding: 8px 14px; background: #1d4ed8; color: #fff; text-decoration: none; border-radius: 6px; font-size: 12px; }
    .btn-secondary { background: #475569; }
    .supplier-block { margin-bottom: 22px; page-break-inside: avoid; }
    @media print {
      .no-print { display: none; }
      body { margin: 10mm; }
    }
  </style>
</head>
<body>
  <div class="no-print">
    <a href="#" onclick="window.print(); return false;" class="btn">Cetak / Simpan PDF</a>
    <a href="{{ route('dashboard.product.purchase-plan.show', $plan->id) }}" class="btn btn-secondary">Kembali</a>
  </div>

  <h1>Rencana Pembelian Produk</h1>
  <div class="muted">{{ Auth::user()->company->name ?? '' }}</div>

  <table class="meta">
    <tr>
      <td class="label">Judul</td>
      <td>: {{ $plan->title }}</td>
      <td class="label">Tanggal Rencana</td>
      <td>: {{ optional($plan->plan_date)->format('Y-m-d') }}</td>
    </tr>
    <tr>
      <td class="label">Status</td>
      <td>: {{ $plan->status === 'DONE' ? 'Selesai' : $plan->status }}</td>
      <td class="label">Dicetak pada</td>
      <td>: {{ now()->format('Y-m-d H:i') }}</td>
    </tr>
    @if($filterSupplier)
    <tr>
      <td class="label">Filter Supplier</td>
      <td colspan="3">: {{ $filterSupplier->name }}</td>
    </tr>
    @endif
  </table>

  @foreach($grouped as $supplierName => $groupItems)
    <div class="supplier-block">
      <h2>Supplier: {{ $supplierName }}</h2>
      <table class="items">
        <thead>
          <tr>
            <th class="text-center" style="width: 40px;">No</th>
            <th>Nama Produk</th>
            <th style="width: 120px;">Kode</th>
            <th style="width: 90px;">Stok Tersedia</th>
            <th style="width: 90px;">Jumlah Beli</th>
            <th style="width: 80px;">Satuan</th>
            <th>Catatan</th>
          </tr>
        </thead>
        <tbody>
          @foreach($groupItems as $i => $item)
            @php
              $stockAvailable = $item->stock_available ?? null;
              $purchaseQty = $item->purchase_quantity ?? $item->quantity;
            @endphp
            <tr>
              <td class="text-center">{{ $i + 1 }}</td>
              <td>{{ $item->product_name }}</td>
              <td>{{ $item->product_code ?? '-' }}</td>
              <td>{{ $stockAvailable !== null ? rtrim(rtrim(number_format((float)$stockAvailable, 2, '.', ''), '0'), '.') : '-' }}</td>
              <td>{{ $purchaseQty !== null ? rtrim(rtrim(number_format((float)$purchaseQty, 2, '.', ''), '0'), '.') : '-' }}</td>
              <td>{{ $item->uom ?? '-' }}</td>
              <td>{{ $item->notes ?? '-' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endforeach

  <div class="footer">
    Dicetak dari sistem POS Apotek. Dokumen ini merupakan rencana pembelian produk.
  </div>

  <script>
    // Auto-open print dialog for convenience
    // window.print();
  </script>
</body>
</html>
