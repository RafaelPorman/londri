<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('staf')->change();
        });

        DB::table('users')->where('role', 'admin')->update(['role' => 'pemilik']);
        DB::table('users')->where('role', 'user')->update(['role' => 'staf']);
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'pemilik')->update(['role' => 'admin']);
        DB::table('users')->where('role', 'staf')->update(['role' => 'user']);
    }
};
