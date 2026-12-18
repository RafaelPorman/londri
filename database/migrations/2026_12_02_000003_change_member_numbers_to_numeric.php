<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $members = DB::table('members')->orderBy('id')->get(['id']);
        if ($members->count() > 999) {
            throw new RuntimeException('Member lebih dari 999 tidak dapat dikonversi ke rentang nomor 001–999.');
        }

        DB::transaction(function () use ($members) {
            foreach ($members as $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => 'TMP-' . (string) Str::ulid(),
                ]);
            }

            foreach ($members as $index => $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => (string) ($index + 1),
                ]);
            }
        });
    }

    public function down(): void
    {
        $members = DB::table('members')->orderBy('id')->get(['id']);

        DB::transaction(function () use ($members) {
            foreach ($members as $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => 'TMP-' . (string) Str::ulid(),
                ]);
            }

            foreach ($members as $member) {
                DB::table('members')->where('id', $member->id)->update([
                    'card_number' => 'LD-' . (string) Str::ulid(),
                ]);
            }
        });
    }
};
