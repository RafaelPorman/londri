@extends('layouts.laundry')

@section('title', 'Dashboard Staf')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">FIRMAN LAUNDRY SELF SERVICE</p><h1>Operasional harian</h1><p>Catat layanan dan pantau kebutuhan outlet.</p></div>
</div>
<section class="panel" id="sesi-cuci">
    <div class="panel-heading"><div><p class="eyebrow">TRANSAKSI</p><h2>Catat sesi cuci</h2></div><span class="panel-hint">Maksimal 8 kg · Rp10.000 per sesi</span></div>
    <form class="form-grid" method="POST" action="{{ route('wash-sessions.store') }}">
        @csrf
        <label>Nomor mesin<input name="machine_number" value="{{ old('machine_number') }}" required maxlength="10" placeholder="Contoh: 01"></label>
        <label>Berat cucian (kg)<input type="number" name="weight_kg" value="{{ old('weight_kg') }}" required min="0.1" max="8" step="0.1"></label>
        <label class="member-field"><span>Member / kartu (opsional)</span><select name="member_id"><option value="">Tanpa member — transaksi umum</option>@foreach($members as $member)<option value="{{ $member->id }}">{{ $member->card_number }} — {{ $member->customer_name }}</option>@endforeach</select><small>Boleh dikosongkan. Tarif tetap Rp10.000.</small><a class="member-cta" href="#member">Daftarkan kartu jika diperlukan ↓</a></label>
        <label>Catatan<input name="notes" value="{{ old('notes') }}" maxlength="1000"></label>
        <div class="form-action"><button class="button" type="submit">Simpan sesi</button></div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Mesin</th><th>Berat</th><th>Member</th><th>Tarif</th></tr></thead><tbody>@forelse($sessions as $session)<tr><td>{{ $session->created_at->format('d/m/Y H:i') }}</td><td>{{ $session->machine_number }}</td><td>{{ number_format($session->weight_kg, 1, ',', '.') }} kg</td><td>{{ $session->member?->customer_name ?? '—' }}</td><td>Rp{{ number_format($session->price, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="5" class="empty-state">Belum ada sesi cuci.</td></tr>@endforelse</tbody></table></div>
</section>

<section class="panel" id="member">
    <div class="panel-heading"><div><p class="eyebrow">PELANGGAN TETAP</p><h2>Daftarkan member (opsional)</h2><p class="panel-hint">Nomor kartu acak empat digit 0001–9999 dibuat otomatis. Pelanggan tetap dapat menggunakan layanan tanpa menjadi member.</p></div></div>
    <form class="form-grid form-grid-compact" method="POST" action="{{ route('members.store') }}">@csrf
        <label>Nama pelanggan<input name="customer_name" value="{{ old('customer_name') }}" required maxlength="100"></label>
        <label>Nomor telepon (opsional)<input name="phone" value="{{ old('phone') }}" maxlength="20"></label>
        <div class="form-action"><button class="button" type="submit">Tambah member</button></div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Kartu</th><th>Nama</th><th>Telepon</th><th>Total sesi</th></tr></thead><tbody>@forelse($members as $member)<tr><td>{{ $member->card_number }}</td><td>{{ $member->customer_name }}</td><td>{{ $member->phone ?: '—' }}</td><td>{{ $member->wash_sessions_count }}</td></tr>@empty<tr><td colspan="4" class="empty-state">Belum ada member aktif.</td></tr>@endforelse</tbody></table></div>
</section>

<section class="panel" id="barang-tertinggal">
    <div class="panel-heading"><div><p class="eyebrow">LAYANAN OUTLET</p><h2>Barang tertinggal</h2></div></div>
    <form class="form-grid form-grid-compact" method="POST" action="{{ route('lost-items.store') }}">@csrf
        <label>Deskripsi barang<input name="item_description" value="{{ old('item_description') }}" required maxlength="255"></label>
        <label>Nomor mesin<input name="machine_number" value="{{ old('machine_number') }}" required maxlength="10"></label>
        <label>Tanggal ditemukan<input type="date" name="found_date" value="{{ old('found_date', now()->toDateString()) }}" required></label>
        <div class="form-action"><button class="button" type="submit">Catat barang</button></div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Barang</th><th>Mesin</th><th>Ditemukan</th><th>Status / pengambilan</th></tr></thead><tbody>@forelse($lostItems as $item)<tr><td>{{ $item->item_description }}</td><td>{{ $item->machine_number }}</td><td>{{ $item->found_date->format('d/m/Y') }}</td><td>@if($item->status === 'diambil') Diambil oleh {{ $item->claimed_by }} @else Belum diambil<form class="inline-form" method="POST" action="{{ route('lost-items.claim', $item) }}">@csrf @method('PATCH')<input name="claimed_by" required maxlength="100" placeholder="Nama pengambil" aria-label="Nama pengambil"><button class="button button-small" type="submit">Tandai diambil</button></form>@endif</td></tr>@empty<tr><td colspan="4" class="empty-state">Belum ada barang tertinggal.</td></tr>@endforelse</tbody></table></div>
</section>

<section class="panel" id="inventaris">
    <div class="panel-heading"><div><p class="eyebrow">PENGELOLAAN STOK</p><h2>Inventaris</h2></div></div>
    <form class="form-grid" method="POST" action="{{ route('inventories.store') }}">@csrf
        <label>Nama barang<input name="item_name" value="{{ old('item_name') }}" required maxlength="100"></label>
        <label>Kategori<select name="category" required><option value="bahan_cuci">Bahan Cuci</option><option value="perlengkapan">Perlengkapan</option></select></label>
        <label>Stok awal<input type="number" name="stock" value="{{ old('stock', 0) }}" min="0" required></label>
        <label>Satuan<input name="unit" value="{{ old('unit') }}" required maxlength="20" placeholder="botol, kg, pcs"></label>
        <label>Batas minimum<input type="number" name="min_stock" value="{{ old('min_stock', 0) }}" min="0" required></label>
        <div class="form-action"><button class="button" type="submit">Tambah barang</button></div>
    </form>
    <div class="panel-heading">
        <div><p class="eyebrow">BAHAN CUCI</p><h2>Daftar Bahan Cuci</h2></div>
    </div>
    <div class="table-wrap"><table><thead><tr><th>Barang</th><th>Stok saat ini</th><th>Satuan</th><th>Batas minimum</th><th>Status stok</th><th>Perbarui stok</th></tr></thead><tbody>
    @forelse($bahanCuciInventories as $inventory)
        <tr><td>{{ $inventory->item_name }}</td><td>{{ $inventory->stock }}</td><td>{{ $inventory->unit }}</td><td>{{ $inventory->min_stock }}</td><td><span class="status-pill {{ $inventory->stock <= $inventory->min_stock ? 'status-warning' : '' }}">{{ $inventory->stock <= $inventory->min_stock ? 'Menipis' : 'Aman' }}</span></td><td><form class="inline-form" method="POST" action="{{ route('inventories.update', $inventory) }}">@csrf @method('PATCH')<input type="number" name="stock" aria-label="Stok {{ $inventory->item_name }}" value="{{ $inventory->stock }}" min="0" required><input type="number" name="min_stock" aria-label="Batas minimum {{ $inventory->item_name }}" value="{{ $inventory->min_stock }}" min="0" required><button class="button button-small" type="submit">Simpan</button></form></td></tr>
    @empty<tr><td colspan="6" class="empty-state">Belum ada bahan cuci.</td></tr>@endforelse
    </tbody></table></div>

    <div class="panel-heading inventory-category-heading">
        <div><p class="eyebrow">PERLENGKAPAN</p><h2>Daftar Perlengkapan</h2></div>
    </div>
    <div class="table-wrap"><table><thead><tr><th>Barang</th><th>Stok saat ini</th><th>Satuan</th><th>Batas minimum</th><th>Status stok</th><th>Perbarui stok</th></tr></thead><tbody>
    @forelse($perlengkapanInventories as $inventory)
        <tr><td>{{ $inventory->item_name }}</td><td>{{ $inventory->stock }}</td><td>{{ $inventory->unit }}</td><td>{{ $inventory->min_stock }}</td><td><span class="status-pill {{ $inventory->stock <= $inventory->min_stock ? 'status-warning' : '' }}">{{ $inventory->stock <= $inventory->min_stock ? 'Menipis' : 'Aman' }}</span></td><td><form class="inline-form" method="POST" action="{{ route('inventories.update', $inventory) }}">@csrf @method('PATCH')<input type="number" name="stock" aria-label="Stok {{ $inventory->item_name }}" value="{{ $inventory->stock }}" min="0" required><input type="number" name="min_stock" aria-label="Batas minimum {{ $inventory->item_name }}" value="{{ $inventory->min_stock }}" min="0" required><button class="button button-small" type="submit">Simpan</button></form></td></tr>
    @empty<tr><td colspan="6" class="empty-state">Belum ada perlengkapan.</td></tr>@endforelse
    </tbody></table></div>
</section>

<section class="panel" id="pengadaan">
    <div class="panel-heading"><div><p class="eyebrow">PERMINTAAN STOK</p><h2>Ajukan pengadaan</h2></div></div>
    <form class="form-grid" method="POST" action="{{ route('procurements.store') }}">@csrf
        <label>Barang inventaris<select name="inventory_id" required><option value="">Pilih barang</option><optgroup label="Bahan Cuci">@foreach($bahanCuciInventories as $inventory)<option value="{{ $inventory->id }}">{{ $inventory->item_name }} (stok {{ $inventory->stock }} {{ $inventory->unit }})</option>@endforeach</optgroup><optgroup label="Perlengkapan">@foreach($perlengkapanInventories as $inventory)<option value="{{ $inventory->id }}">{{ $inventory->item_name }} (stok {{ $inventory->stock }} {{ $inventory->unit }})</option>@endforeach</optgroup></select></label>
        <label>Jumlah<input type="number" name="quantity" value="{{ old('quantity') }}" required min="1"></label>
        <label>Total biaya (Rp)<input type="number" name="total_cost" value="{{ old('total_cost', 0) }}" required min="0"></label>
        <label>Tanggal pengajuan<input type="date" name="procurement_date" value="{{ old('procurement_date', now()->toDateString()) }}" required></label>
        <div class="form-action"><button class="button" type="submit">Ajukan kepada Pemilik</button></div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Barang</th><th>Jumlah</th><th>Total biaya</th><th>Status</th></tr></thead><tbody>@forelse($procurements as $procurement)<tr><td>{{ $procurement->procurement_date->format('d/m/Y') }}</td><td>{{ $procurement->inventory->item_name }}</td><td>{{ $procurement->quantity }} {{ $procurement->inventory->unit }}</td><td>Rp{{ number_format($procurement->total_cost, 0, ',', '.') }}</td><td><span class="status-pill {{ $procurement->status === 'diajukan' ? 'status-warning' : '' }}">{{ ucfirst($procurement->status) }}</span></td></tr>@empty<tr><td colspan="5" class="empty-state">Belum ada pengajuan.</td></tr>@endforelse</tbody></table></div>
</section>
@endsection
