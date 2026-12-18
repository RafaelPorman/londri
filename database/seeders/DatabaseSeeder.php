<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\LostItem;
use App\Models\Member;
use App\Models\Procurement;
use App\Models\User;
use App\Models\WashSession;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::updateOrCreate(
            ['email' => 'admin@londry.com'],
            [
                'name'     => 'Pemilik Firman Laundry',
                'password' => Hash::make('password'),
                'role'     => 'pemilik',
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'user@londry.com'],
            [
                'name'     => 'Staf Firman Laundry',
                'password' => Hash::make('password'),
                'role'     => 'staf',
            ]
        );

        $members = collect([
            ['card_number' => '1001', 'customer_name' => 'Rina Saputra', 'phone' => '081234567801', 'status' => 'aktif'],
            ['card_number' => '1002', 'customer_name' => 'Dimas Pratama', 'phone' => '081234567802', 'status' => 'aktif'],
            ['card_number' => '1003', 'customer_name' => 'Siti Nurhaliza', 'phone' => '081234567803', 'status' => 'aktif'],
            ['card_number' => '1004', 'customer_name' => 'Budi Santoso', 'phone' => null, 'status' => 'nonaktif'],
        ])->mapWithKeys(function (array $member) {
            return [
                $member['card_number'] => Member::updateOrCreate(
                    ['card_number' => $member['card_number']],
                    $member
                ),
            ];
        });

        foreach ([
            ['member' => '1001', 'machine_number' => '01', 'weight_kg' => 4.5, 'notes' => 'Cuci reguler'],
            ['member' => '1001', 'machine_number' => '02', 'weight_kg' => 6.0, 'notes' => 'Cuci pakaian kerja'],
            ['member' => '1002', 'machine_number' => '03', 'weight_kg' => 3.5, 'notes' => 'Cuci seprai'],
            ['member' => '1003', 'machine_number' => '04', 'weight_kg' => 7.0, 'notes' => 'Cuci pakaian keluarga'],
            ['member' => null, 'machine_number' => '01', 'weight_kg' => 2.5, 'notes' => 'Cuci tanpa member'],
            ['member' => null, 'machine_number' => '05', 'weight_kg' => 5.5, 'notes' => 'Cuci cepat'],
        ] as $session) {
            WashSession::firstOrCreate([
                'user_id' => $staff->id,
                'member_id' => $session['member'] ? $members[$session['member']]->id : null,
                'machine_number' => $session['machine_number'],
                'weight_kg' => $session['weight_kg'],
                'price' => 10000,
                'notes' => $session['notes'],
            ]);
        }

        foreach ([
            ['item_description' => 'Kaus biru', 'machine_number' => '02', 'found_date' => now()->subDays(1)->toDateString(), 'status' => 'belum_diambil', 'claimed_by' => null],
            ['item_description' => 'Dompet hitam', 'machine_number' => '04', 'found_date' => now()->subDays(2)->toDateString(), 'status' => 'diambil', 'claimed_by' => 'Rina Saputra'],
            ['item_description' => 'Botol minuman', 'machine_number' => '05', 'found_date' => now()->toDateString(), 'status' => 'belum_diambil', 'claimed_by' => null],
        ] as $item) {
            $exists = LostItem::query()
                ->where('user_id', $staff->id)
                ->where('item_description', $item['item_description'])
                ->where('machine_number', $item['machine_number'])
                ->whereDate('found_date', $item['found_date'])
                ->exists();

            if ($exists) {
                continue;
            }

            LostItem::create([
                'user_id' => $staff->id,
                'item_description' => $item['item_description'],
                'machine_number' => $item['machine_number'],
                'found_date' => $item['found_date'],
                'status' => $item['status'],
                'claimed_by' => $item['claimed_by'],
            ]);
        }

        $inventories = collect([
            ['item_name' => 'Deterjen cair', 'category' => 'bahan_cuci', 'stock' => 12, 'unit' => 'botol', 'min_stock' => 5],
            ['item_name' => 'Pelembut pakaian', 'category' => 'bahan_cuci', 'stock' => 3, 'unit' => 'botol', 'min_stock' => 5],
            ['item_name' => 'Kantong plastik', 'category' => 'perlengkapan', 'stock' => 80, 'unit' => 'pcs', 'min_stock' => 30],
            ['item_name' => 'Tisu pembersih', 'category' => 'perlengkapan', 'stock' => 4, 'unit' => 'pak', 'min_stock' => 5],
            ['item_name' => 'Pembersih mesin', 'category' => 'perlengkapan', 'stock' => 6, 'unit' => 'botol', 'min_stock' => 2],
        ])->mapWithKeys(function (array $inventory) {
            return [
                $inventory['item_name'] => Inventory::updateOrCreate(
                    ['item_name' => $inventory['item_name']],
                    $inventory
                ),
            ];
        });

        foreach ([
            ['inventory' => 'Deterjen cair', 'quantity' => 10, 'total_cost' => 350000, 'procurement_date' => now()->subDays(5)->toDateString(), 'status' => 'selesai'],
            ['inventory' => 'Pelembut pakaian', 'quantity' => 6, 'total_cost' => 180000, 'procurement_date' => now()->subDays(3)->toDateString(), 'status' => 'diajukan'],
            ['inventory' => 'Kantong plastik', 'quantity' => 50, 'total_cost' => 125000, 'procurement_date' => now()->subDays(2)->toDateString(), 'status' => 'selesai'],
            ['inventory' => 'Tisu pembersih', 'quantity' => 10, 'total_cost' => 90000, 'procurement_date' => now()->toDateString(), 'status' => 'diajukan'],
        ] as $procurement) {
            $exists = Procurement::query()
                ->where('inventory_id', $inventories[$procurement['inventory']]->id)
                ->where('user_id', $owner->id)
                ->where('quantity', $procurement['quantity'])
                ->where('total_cost', $procurement['total_cost'])
                ->whereDate('procurement_date', $procurement['procurement_date'])
                ->where('status', $procurement['status'])
                ->exists();

            if ($exists) {
                continue;
            }

            Procurement::create([
                'inventory_id' => $inventories[$procurement['inventory']]->id,
                'user_id' => $owner->id,
                'quantity' => $procurement['quantity'],
                'total_cost' => $procurement['total_cost'],
                'procurement_date' => $procurement['procurement_date'],
                'status' => $procurement['status'],
            ]);
        }
    }
}
