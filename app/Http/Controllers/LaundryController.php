<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\LostItem;
use App\Models\Member;
use App\Models\Procurement;
use App\Models\WashSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LaundryController extends Controller
{
    public function ownerDashboard(): View|\Illuminate\Http\JsonResponse
    {
        $today = now()->toDateString();
        $inventoryGroups = $this->inventoryGroups();

        return $this->presentation('laundry.owner', [
            'todaySessions' => WashSession::whereDate('created_at', $today)->count(),
            'todayRevenue' => WashSession::whereDate('created_at', $today)->sum('price'),
            'memberCount' => Member::where('status', 'aktif')->count(),
            'lowStockCount' => Inventory::whereColumn('stock', '<=', 'min_stock')->count(),
            'sessions' => WashSession::with(['user', 'member'])->latest()->limit(8)->get(),
            'members' => Member::withCount('washSessions')->orderBy('customer_name')->get(),
            'lostItems' => LostItem::with('user')->latest('found_date')->limit(10)->get(),
            'procurements' => Procurement::with(['inventory', 'user'])->latest()->limit(10)->get(),
            ...$inventoryGroups,
        ]);
    }

    public function staffDashboard(): View|\Illuminate\Http\JsonResponse
    {
        $inventoryGroups = $this->inventoryGroups();

        return $this->presentation('laundry.staff', [
            'members' => Member::withCount('washSessions')->where('status', 'aktif')->orderBy('customer_name')->get(),
            'sessions' => WashSession::with('member')->latest()->limit(8)->get(),
            'lostItems' => LostItem::with('user')->latest('found_date')->limit(10)->get(),
            'procurements' => Procurement::with('inventory')->latest()->limit(8)->get(),
            ...$inventoryGroups,
        ]);
    }

    public function report(Request $request): View|\Illuminate\Http\JsonResponse
    {
        $dates = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);
        $startDate = $dates['start_date'] ?? now()->startOfMonth()->toDateString();
        $endDate = $dates['end_date'] ?? now()->toDateString();
        if ($startDate > $endDate) {
            throw ValidationException::withMessages(['end_date' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
        }

        $sessions = WashSession::with(['user', 'member'])
            ->whereDate('created_at', '>=', $startDate)
            ->whereDate('created_at', '<=', $endDate)
            ->latest()
            ->get();

        $procurements = Procurement::with(['inventory', 'user'])
            ->whereBetween('procurement_date', [$startDate, $endDate])
            ->latest('procurement_date')
            ->get();

        $lostItems = LostItem::with('user')
            ->whereDate('found_date', '>=', $startDate)
            ->whereDate('found_date', '<=', $endDate)
            ->latest('found_date')
            ->get();

        return $this->presentation('laundry.reports', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'sessions' => $sessions,
            'procurements' => $procurements,
            'lostItems' => $lostItems,
            'totalRevenue' => $sessions->sum('price'),
            'totalWashSessions' => $sessions->count(),
            'totalProcurementCost' => $procurements->where('status', 'selesai')->sum('total_cost'),
            'totalLostItems' => $lostItems->count(),
            'unclaimedLostItems' => $lostItems->where('status', 'belum_diambil')->count(),
            'claimedLostItems' => $lostItems->where('status', 'diambil')->count(),
        ]);
    }

    public function storeWashSession(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'member_id' => ['nullable', 'exists:members,id'],
            'machine_number' => ['required', 'string', 'max:10'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:8'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($data['member_id']) && ! Member::whereKey($data['member_id'])->where('status', 'aktif')->exists()) {
            throw ValidationException::withMessages(['member_id' => 'Kartu member tidak aktif.']);
        }

        WashSession::create([
            ...$data,
            'user_id' => $request->user()->id,
            'price' => 10000,
        ]);

        return $this->backWithSuccess('Sesi cuci tercatat. Tarif tetap Rp10.000.');
    }

    public function storeMember(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);
        $member = DB::transaction(function () use ($data) {
            $usedNumbers = Member::query()
                ->lockForUpdate()
                ->pluck('card_number')
                ->filter(fn ($number) => ctype_digit((string) $number))
                ->map(fn ($number) => (int) $number)
                ->all();

            $availableNumbers = array_values(array_diff(range(1, 9999), $usedNumbers));
            if ($availableNumbers === []) {
                throw ValidationException::withMessages([
                    'member' => 'Semua nomor member 0001–9999 sudah digunakan.',
                ]);
            }

            $number = $availableNumbers[random_int(0, count($availableNumbers) - 1)];

            return Member::create([
                ...$data,
                'card_number' => str_pad((string) $number, 4, '0', STR_PAD_LEFT),
            ]);
        });

        return $this->backWithSuccess("Member berhasil didaftarkan. Nomor member: {$member->card_number}.");
    }

    public function updateMember(Request $request, Member $member): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);
        $member->update($data);

        return $this->backWithSuccess('Data member berhasil diperbarui.');
    }

    public function storeLostItem(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'item_description' => ['required', 'string', 'max:255'],
            'machine_number' => ['required', 'string', 'max:10'],
            'found_date' => ['required', 'date'],
        ]);
        LostItem::create([...$data, 'user_id' => $request->user()->id]);

        return $this->backWithSuccess('Barang tertinggal berhasil dicatat.');
    }

    public function claimLostItem(Request $request, LostItem $lostItem): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'claimed_by' => ['required', 'string', 'max:100'],
        ]);
        if ($lostItem->status === 'diambil') {
            throw ValidationException::withMessages(['claimed_by' => 'Barang ini sudah ditandai diambil.']);
        }
        $lostItem->update([...$data, 'status' => 'diambil']);

        return $this->backWithSuccess('Pengambilan barang berhasil dicatat.');
    }

    public function storeInventory(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'item_name' => ['required', 'string', 'max:100', 'unique:inventories,item_name'],
            'category' => ['required', 'in:bahan_cuci,perlengkapan'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'unit' => ['required', 'string', 'max:20'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);
        Inventory::create($data);

        return $this->backWithSuccess('Barang inventaris berhasil ditambahkan.');
    }

    public function updateInventory(Request $request, Inventory $inventory): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);
        $inventory->update($data);

        return $this->backWithSuccess('Stok inventaris berhasil diperbarui.');
    }

    public function storeProcurement(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'inventory_id' => ['required', 'exists:inventories,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'total_cost' => ['required', 'integer', 'min:0', 'max:2000000000'],
            'procurement_date' => ['required', 'date'],
        ]);
        Procurement::create([...$data, 'user_id' => $request->user()->id]);

        return $this->backWithSuccess('Pengadaan berhasil diajukan kepada Pemilik.');
    }

    public function completeProcurement(Procurement $procurement): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        DB::transaction(function () use ($procurement) {
            $lockedProcurement = Procurement::whereKey($procurement->id)->lockForUpdate()->firstOrFail();
            if ($lockedProcurement->status !== 'diajukan') {
                throw ValidationException::withMessages(['procurement' => 'Pengadaan ini sudah diproses.']);
            }

            $inventory = Inventory::whereKey($lockedProcurement->inventory_id)->lockForUpdate()->firstOrFail();
            $inventory->increment('stock', $lockedProcurement->quantity);
            $lockedProcurement->update(['status' => 'selesai']);
        });

        return $this->backWithSuccess('Pengadaan disetujui dan stok diperbarui.');
    }

    private function backWithSuccess(string $message): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        if (request()->is('api/*')) { return response()->json(['message' => $message], request()->isMethod('post') ? 201 : 200); }
        return back()->with('success', $message);
    }

    private function presentation(string $view, array $data): View|\Illuminate\Http\JsonResponse
    {
        return request()->is('api/*') ? response()->json(['data' => $data]) : view($view, $data);
    }

    private function inventoryGroups(): array
    {
        return [
            'bahanCuciInventories' => Inventory::where('category', 'bahan_cuci')
                ->orderBy('item_name')
                ->get(),
            'perlengkapanInventories' => Inventory::where('category', 'perlengkapan')
                ->orderBy('item_name')
                ->get(),
        ];
    }
}
