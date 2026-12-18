<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('email', 'admin@londry.com')
            ->where('name', 'Admin Londry')
            ->update(['name' => 'Pemilik Firman Laundry']);

        DB::table('users')
            ->where('email', 'user@londry.com')
            ->where('name', 'Pelanggan Londry')
            ->update(['name' => 'Staf Firman Laundry']);
    }

    public function down(): void
    {
        DB::table('users')
            ->where('email', 'admin@londry.com')
            ->where('name', 'Pemilik Firman Laundry')
            ->update(['name' => 'Admin Londry']);

        DB::table('users')
            ->where('email', 'user@londry.com')
            ->where('name', 'Staf Firman Laundry')
            ->update(['name' => 'Pelanggan Londry']);
    }
};
