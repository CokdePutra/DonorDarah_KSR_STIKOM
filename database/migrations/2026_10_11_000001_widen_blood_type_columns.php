<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kolom blood_type diperlebar agar bisa menyimpan "Belum Tahu"
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('blood_type', 20)->nullable()->change());
        Schema::table('guests', fn (Blueprint $t) => $t->string('blood_type', 20)->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('blood_type', 3)->nullable()->change());
        Schema::table('guests', fn (Blueprint $t) => $t->string('blood_type', 3)->nullable()->change());
    }
};
