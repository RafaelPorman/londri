<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $members = DB::table('members')->orderBy('id')->get(['id', 'card_number']);
        $numbers = [];

        foreach ($members as $member) {
            $number = (int) $member->card_number;
            if (!ctype_digit((string) $member->card_number) || $number < 1 || $number > 999) {
                throw new RuntimeException("Nomor member {$member->card_number} berada di luar rentang 001–999.");
            }
            if (isset($numbers[$number])) {
                throw new RuntimeException("Nomor member {$number} terduplikasi setelah normalisasi.");
            }

            $numbers[$number] = $member->id;
        }

        DB::transaction(function () use ($members) {
            foreach ($members as $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => 'TMP-' . (string) Str::ulid(),
                ]);
            }

            foreach ($members as $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => str_pad((string) (int) $member->card_number, 3, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    public function down(): void
    {
        $members = DB::table('members')->orderBy('id')->get(['id', 'card_number']);

        DB::transaction(function () use ($members) {
            foreach ($members as $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => 'TMP-' . (string) Str::ulid(),
                ]);
            }

            foreach ($members as $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => (string) (int) $member->card_number,
                ]);
            }
        });
    }
};
