<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\LostItem;
use App\Models\Member;
use App\Models\Procurement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LaundryOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_accounts_and_placeholder_data(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@londry.com',
            'role' => 'pemilik',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'user@londry.com',
            'role' => 'staf',
        ]);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('members', 4);
        $this->assertDatabaseCount('wash_sessions', 6);
        $this->assertDatabaseCount('lost_items', 3);
        $this->assertDatabaseCount('inventories', 5);
        $this->assertDatabaseCount('procurements', 4);
        $this->assertSame(2, DB::table('inventories')->where('category', 'bahan_cuci')->count());
        $this->assertSame(3, DB::table('inventories')->where('category', 'perlengkapan')->count());
        $this->assertSame(2, DB::table('lost_items')->where('status', 'belum_diambil')->count());
        $this->assertSame(1, DB::table('lost_items')->where('status', 'diambil')->count());
        $this->assertSame(2, DB::table('procurements')->where('status', 'diajukan')->count());
        $this->assertSame(2, DB::table('procurements')->where('status', 'selesai')->count());
    }

    public function test_staff_can_record_a_wash_session_at_the_fixed_price(): void
    {
        $staff = User::factory()->create(['role' => 'staf']);

        $response = $this->actingAs($staff)->post(route('wash-sessions.store'), [
            'machine_number' => '03',
            'weight_kg' => 8,
            'notes' => 'Cuci reguler',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('wash_sessions', [
            'user_id' => $staff->id,
            'member_id' => null,
            'machine_number' => '03',
            'weight_kg' => 8,
            'price' => 10000,
        ]);
    }

    public function test_wash_session_weight_over_eight_kilograms_is_rejected(): void
    {
        $staff = User::factory()->create(['role' => 'staf']);

        $this->actingAs($staff)->from(route('staff.dashboard'))->post(route('wash-sessions.store'), [
            'machine_number' => '03',
            'weight_kg' => 8.1,
        ])->assertSessionHasErrors('weight_kg');

        $this->assertDatabaseCount('wash_sessions', 0);
    }

    public function test_wash_session_weight_zero_is_rejected(): void
    {
        $staff = User::factory()->create(['role' => 'staf']);

        $this->actingAs($staff)->from(route('staff.dashboard'))->post(route('wash-sessions.store'), [
            'machine_number' => '03',
            'weight_kg' => 0,
        ])->assertSessionHasErrors('weight_kg');

        $this->assertDatabaseCount('wash_sessions', 0);
    }

    public function test_active_member_can_be_attached_to_a_wash_session(): void
    {
        $staff = User::factory()->create(['role' => 'staf']);
        $member = Member::create([
            'card_number' => '1234',
            'customer_name' => 'Member Aktif',
            'phone' => '081234567890',
            'status' => 'aktif',
        ]);

        $this->actingAs($staff)->post(route('wash-sessions.store'), [
            'member_id' => $member->id,
            'machine_number' => '03',
            'weight_kg' => 4,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('wash_sessions', [
            'user_id' => $staff->id,
            'member_id' => $member->id,
            'weight_kg' => 4,
            'price' => 10000,
        ]);
    }

    public function test_member_registration_generates_unique_four_digit_cards_and_does_not_require_a_phone(): void
    {
        $staff = User::factory()->create(['role' => 'staf']);

        $this->actingAs($staff)->post(route('members.store'), [
            'customer_name' => 'Nadia Putri',
            'phone' => '',
        ])->assertSessionHasNoErrors();

        $member = Member::firstOrFail();
        $this->assertSame('Nadia Putri', $member->customer_name);
        $this->assertNull($member->phone);
        $this->assertMatchesRegularExpression('/^\d{4}$/', $member->card_number);
        $this->assertGreaterThanOrEqual(1, (int) $member->card_number);
        $this->assertLessThanOrEqual(9999, (int) $member->card_number);

        $this->actingAs($staff)->post(route('members.store'), [
            'customer_name' => 'Rina Putri',
        ])->assertSessionHasNoErrors();

        $secondMember = Member::where('customer_name', 'Rina Putri')->firstOrFail();
        $this->assertMatchesRegularExpression('/^\d{4}$/', $secondMember->card_number);
        $this->assertNotSame($member->card_number, $secondMember->card_number);
    }

    public function test_member_registration_stops_when_all_four_digit_numbers_are_used(): void
    {
        $staff = User::factory()->create(['role' => 'staf']);
        $timestamp = now();
        $members = [];

        for ($number = 1; $number <= 9999; $number++) {
            $members[] = [
                'card_number' => str_pad((string) $number, 4, '0', STR_PAD_LEFT),
                'customer_name' => 'Member '.$number,
                'status' => 'aktif',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ];
        }

        foreach (array_chunk($members, 500) as $chunk) {
            DB::table('members')->insert($chunk);
        }

        $this->actingAs($staff)->post(route('members.store'), [
            'customer_name' => 'Member Baru',
        ])->assertSessionHasErrors('member');

        $this->assertDatabaseCount('members', 9999);
    }

    public function test_inactive_member_cannot_be_attached_to_a_wash_session(): void
    {
        $staff = User::factory()->create(['role' => 'staf']);
        $member = Member::create([
            'card_number' => 'LD-TEST-001',
            'customer_name' => 'Member Nonaktif',
            'status' => 'nonaktif',
        ]);

        $this->actingAs($staff)->from(route('staff.dashboard'))->post(route('wash-sessions.store'), [
            'member_id' => $member->id,
            'machine_number' => '03',
            'weight_kg' => 4,
        ])->assertSessionHasErrors('member_id');

        $this->assertDatabaseCount('wash_sessions', 0);
    }

    public function test_owner_approval_adds_procurement_quantity_to_stock_once(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $inventory = Inventory::create([
            'item_name' => 'Deterjen',
            'category' => 'bahan_cuci',
            'stock' => 4,
            'unit' => 'botol',
            'min_stock' => 2,
        ]);
        $procurement = Procurement::create([
            'inventory_id' => $inventory->id,
            'user_id' => $owner->id,
            'quantity' => 3,
            'total_cost' => 45000,
            'procurement_date' => now()->toDateString(),
            'status' => 'diajukan',
        ]);

        $this->actingAs($owner)
            ->patch(route('owner.procurements.complete', $procurement))
            ->assertSessionHasNoErrors();

        $this->assertSame(7, $inventory->fresh()->stock);
        $this->assertSame('selesai', $procurement->fresh()->status);

        $this->actingAs($owner)
            ->patch(route('owner.procurements.complete', $procurement))
            ->assertSessionHasErrors('procurement');

        $this->assertSame(7, $inventory->fresh()->stock);
        $this->assertSame('selesai', $procurement->fresh()->status);
    }

    public function test_staff_cannot_open_owner_reports(): void
    {
        $staff = User::factory()->create(['role' => 'staf']);

        $this->actingAs($staff)->get(route('owner.reports'))->assertRedirect(route('staff.dashboard'));
    }

    public function test_staff_cannot_open_owner_dashboard_or_complete_procurement(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $staff = User::factory()->create(['role' => 'staf']);
        $inventory = Inventory::create([
            'item_name' => 'Deterjen',
            'category' => 'bahan_cuci',
            'stock' => 4,
            'unit' => 'botol',
            'min_stock' => 2,
        ]);
        $procurement = Procurement::create([
            'inventory_id' => $inventory->id,
            'user_id' => $owner->id,
            'quantity' => 3,
            'total_cost' => 45000,
            'procurement_date' => now()->toDateString(),
            'status' => 'diajukan',
        ]);

        $this->actingAs($staff)->get(route('owner.dashboard'))->assertRedirect(route('staff.dashboard'));
        $this->actingAs($staff)
            ->patch(route('owner.procurements.complete', $procurement))
            ->assertRedirect(route('staff.dashboard'));

        $this->assertSame(4, $inventory->fresh()->stock);
        $this->assertSame('diajukan', $procurement->fresh()->status);
    }

    public function test_owner_and_staff_dashboards_render_for_their_roles(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $staff = User::factory()->create(['role' => 'staf']);

        $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk();
        $this->actingAs($staff)->get(route('staff.dashboard'))->assertOk();
    }

    public function test_login_redirects_to_the_dashboard_for_each_role(): void
    {
        $owner = User::factory()->create([
            'email' => 'owner@example.test',
            'role' => 'pemilik',
        ]);
        $staff = User::factory()->create([
            'email' => 'staff@example.test',
            'role' => 'staf',
        ]);

        $this->post(route('login'), [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertRedirect(route('owner.dashboard'));

        $this->post(route('logout'));

        $this->post(route('login'), [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertRedirect(route('staff.dashboard'));
    }

    public function test_inventory_categories_render_separately_and_stock_can_be_updated(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        $staff = User::factory()->create(['role' => 'staf']);
        $washing = Inventory::create([
            'item_name' => 'Deterjen cair',
            'category' => 'bahan_cuci',
            'stock' => 3,
            'unit' => 'botol',
            'min_stock' => 5,
        ]);
        $supply = Inventory::create([
            'item_name' => 'Kantong plastik',
            'category' => 'perlengkapan',
            'stock' => 80,
            'unit' => 'pcs',
            'min_stock' => 30,
        ]);

        $this->actingAs($owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertViewHas('bahanCuciInventories', function ($inventories) use ($washing, $supply): bool {
                return $inventories->contains('id', $washing->id)
                    && ! $inventories->contains('id', $supply->id);
            })
            ->assertViewHas('perlengkapanInventories', function ($inventories) use ($washing, $supply): bool {
                return $inventories->contains('id', $supply->id)
                    && ! $inventories->contains('id', $washing->id);
            })
            ->assertSee('Deterjen cair')
            ->assertSee('Kantong plastik')
            ->assertSee('Menipis');

        $this->actingAs($staff)->get(route('staff.dashboard'))
            ->assertOk()
            ->assertSee('<optgroup label="Bahan Cuci">', false)
            ->assertSee('<optgroup label="Perlengkapan">', false);

        $this->actingAs($owner)->patch(route('inventories.update', $washing), [
            'stock' => 8,
            'min_stock' => 3,
        ])
            ->assertSessionHasNoErrors();

        $this->assertSame(8, $washing->fresh()->stock);
        $this->assertSame(3, $washing->fresh()->min_stock);
    }

    public function test_empty_inventory_category_has_an_empty_state(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        Inventory::create([
            'item_name' => 'Deterjen cair',
            'category' => 'bahan_cuci',
            'stock' => 3,
            'unit' => 'botol',
            'min_stock' => 5,
        ]);

        $this->actingAs($owner)->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada perlengkapan.');
    }

    public function test_lost_item_can_be_recorded_and_claimed_once(): void
    {
        $staff = User::factory()->create(['role' => 'staf']);

        $this->actingAs($staff)->post(route('lost-items.store'), [
            'item_description' => 'Kaus biru',
            'machine_number' => '03',
            'found_date' => '2026-05-10',
        ])
            ->assertSessionHasNoErrors();

        $lostItem = LostItem::firstOrFail();
        $this->assertSame('belum_diambil', $lostItem->status);

        $this->actingAs($staff)->patch(route('lost-items.claim', $lostItem), [
            'claimed_by' => 'Rina',
        ])
            ->assertSessionHasNoErrors();

        $this->assertSame('diambil', $lostItem->fresh()->status);
        $this->assertSame('Rina', $lostItem->fresh()->claimed_by);

        $this->actingAs($staff)->patch(route('lost-items.claim', $lostItem), [
            'claimed_by' => 'Dimas',
        ])
            ->assertSessionHasErrors('claimed_by');

        $this->assertSame('Rina', $lostItem->fresh()->claimed_by);
    }

    public function test_existing_admin_and_user_roles_remain_usable_until_migrated(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($admin)->get(route('owner.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('staff.dashboard'))->assertRedirect(route('owner.dashboard'));
        $this->actingAs($user)->get(route('staff.dashboard'))->assertOk();
    }

    public function test_report_rejects_a_date_range_that_runs_backwards(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);

        $this->actingAs($owner)->get(route('owner.reports', [
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
        ]))->assertOk()->assertSee('Rincian sesi cuci');

        $this->actingAs($owner)->get(route('owner.reports', [
            'start_date' => '2026-05-10',
            'end_date' => '2026-05-09',
        ]))->assertSessionHasErrors('end_date');
    }

    public function test_owner_report_includes_lost_items_from_the_selected_date_range(): void
    {
        $owner = User::factory()->create(['role' => 'pemilik']);
        LostItem::create([
            'user_id' => $owner->id,
            'item_description' => 'Kaus biru',
            'machine_number' => '03',
            'found_date' => '2026-05-10',
            'status' => 'belum_diambil',
        ]);
        LostItem::create([
            'user_id' => $owner->id,
            'item_description' => 'Dompet hitam',
            'machine_number' => '05',
            'found_date' => '2026-05-11',
            'status' => 'diambil',
            'claimed_by' => 'Rina',
        ]);
        LostItem::create([
            'user_id' => $owner->id,
            'item_description' => 'Topi merah',
            'machine_number' => '02',
            'found_date' => '2026-06-01',
            'status' => 'belum_diambil',
        ]);

        $this->actingAs($owner)->get(route('owner.reports', [
            'start_date' => '2026-05-01',
            'end_date' => '2026-05-31',
        ]))
            ->assertOk()
            ->assertViewHas('totalLostItems', 2)
            ->assertViewHas('unclaimedLostItems', 1)
            ->assertViewHas('claimedLostItems', 1)
            ->assertSee('Rincian barang tertinggal / kehilangan')
            ->assertSee('Kaus biru')
            ->assertSee('Dompet hitam')
            ->assertSee('Rina')
            ->assertDontSee('Topi merah');
    }
}
