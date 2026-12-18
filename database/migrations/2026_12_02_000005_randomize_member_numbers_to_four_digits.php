<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $members = DB::table('members')->orderBy('id')->get(['id']);
        if ($members->count() > 9999) {
            throw new RuntimeException('Member lebih dari 9999 tidak dapat diberi nomor empat digit.');
        }

        $numbers = range(1, 9999);
        for ($index = count($numbers) - 1; $index > 0; $index--) {
            $swapIndex = random_int(0, $index);
            [$numbers[$index], $numbers[$swapIndex]] = [$numbers[$swapIndex], $numbers[$index]];
        }

        DB::transaction(function () use ($members, $numbers) {
            foreach ($members as $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => 'TMP-' . (string) Str::ulid(),
                ]);
            }

            foreach ($members as $index => $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => str_pad((string) $numbers[$index], 4, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public function down(): void
    {
        $members = DB::table('members')->orderBy('id')->get(['id']);
        if ($members->count() > 999) {
            throw new RuntimeException('Member lebih dari 999 tidak dapat dikembalikan ke nomor tiga digit.');
        }

        DB::transaction(function () use ($members) {
            foreach ($members as $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => 'TMP-' . (string) Str::ulid(),
                ]);
            }

            foreach ($members as $index => $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }
};
