@extends('layouts.laundry')

@section('title', 'Laporan Operasional')

@section('content')
<div class="page-heading">
    <div><p class="eyebrow">PEMANTAUAN USAHA</p><h1>Laporan operasional</h1><p>Rekap sesi cuci dan pengadaan sesuai rentang tanggal.</p></div>
    <a class="button button-outline" href="{{ route('owner.dashboard') }}">Kembali ke dashboard</a>
</div>
<section class="panel">
    <form class="date-filter" method="GET" action="{{ route('owner.reports') }}">
        <label>Dari tanggal<input type="date" name="start_date" value="{{ $startDate }}" required></label>
        <label>Sampai tanggal<input type="date" name="end_date" value="{{ $endDate }}" required></label>
        <button class="button" type="submit">Tampilkan laporan</button>
    </form>
</section>
<section class="stat-grid">
    <article class="stat-card"><span>Total sesi cuci</span><strong>{{ $totalWashSessions }}</strong><small>{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</small></article>
    <article class="stat-card"><span>Pendapatan sesi</span><strong>Rp{{ number_format($totalRevenue, 0, ',', '.') }}</strong><small>Tarif tetap Rp10.000/sesi</small></article>
    <article class="stat-card"><span>Biaya pengadaan disetujui</span><strong>Rp{{ number_format($totalProcurementCost, 0, ',', '.') }}</strong><small>Pengadaan berstatus selesai</small></article>
    <article class="stat-card"><span>Barang tertinggal ditemukan</span><strong>{{ $totalLostItems }}</strong><small>{{ $unclaimedLostItems }} belum diambil · {{ $claimedLostItems }} sudah diambil</small></article>
</section>
<section class="panel">
    <div class="panel-heading"><div><p class="eyebrow">AKTIVITAS</p><h2>Rincian sesi cuci</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Mesin</th><th>Berat</th><th>Member</th><th>Staf</th><th>Pendapatan</th></tr></thead><tbody>@forelse($sessions as $session)<tr><td>{{ $session->created_at->format('d/m/Y H:i') }}</td><td>{{ $session->machine_number }}</td><td>{{ number_format($session->weight_kg, 1, ',', '.') }} kg</td><td>{{ $session->member?->customer_name ?? '—' }}</td><td>{{ $session->user->name }}</td><td>Rp{{ number_format($session->price, 0, ',', '.') }}</td></tr>@empty<tr><td colspan="6" class="empty-state">Tidak ada sesi dalam rentang tanggal ini.</td></tr>@endforelse</tbody></table></div>
</section>
<section class="panel">
    <div class="panel-heading"><div><p class="eyebrow">PEMBELIAN</p><h2>Rincian pengadaan</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Barang</th><th>Jumlah</th><th>Biaya</th><th>Status</th><th>Pengaju</th></tr></thead><tbody>@forelse($procurements as $procurement)<tr><td>{{ $procurement->procurement_date->format('d/m/Y') }}</td><td>{{ $procurement->inventory->item_name }}</td><td>{{ $procurement->quantity }} {{ $procurement->inventory->unit }}</td><td>Rp{{ number_format($procurement->total_cost, 0, ',', '.') }}</td><td>{{ ucfirst($procurement->status) }}</td><td>{{ $procurement->user->name }}</td></tr>@empty<tr><td colspan="6" class="empty-state">Tidak ada pengadaan dalam rentang tanggal ini.</td></tr>@endforelse</tbody></table></div>
</section>
<section class="panel">
    <div class="panel-heading"><div><p class="eyebrow">LAYANAN OUTLET</p><h2>Rincian barang tertinggal / kehilangan</h2></div></div>
    <div class="table-wrap"><table><thead><tr><th>Tanggal ditemukan</th><th>Barang</th><th>Mesin</th><th>Status</th><th>Pengambil</th><th>Pencatat</th></tr></thead><tbody>
    @forelse($lostItems as $item)
        <tr>
            <td>{{ $item->found_date->format('d/m/Y') }}</td>
            <td>{{ $item->item_description }}</td>
            <td>{{ $item->machine_number }}</td>
            <td>{{ $item->status === 'diambil' ? 'Sudah diambil' : 'Belum diambil' }}</td>
            <td>{{ $item->claimed_by ?: '—' }}</td>
            <td>{{ $item->user->name }}</td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty-state">Tidak ada barang tertinggal dalam rentang tanggal ini.</td></tr>
    @endforelse
    </tbody></table></div>
</section>
@endsection
