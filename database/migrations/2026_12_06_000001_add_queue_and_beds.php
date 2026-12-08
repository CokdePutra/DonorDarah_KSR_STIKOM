<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Fitur antrean pendonor + tampilan status bed saat event berlangsung
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            // queued = dalam antrean, called = dipanggil / sedang diperiksa
            $table->enum('status', ['registered', 'queued', 'called', 'donated', 'rejected'])->default('registered')->change();
            $table->timestamp('queued_at')->nullable()->after('source');
            $table->timestamp('called_at')->nullable()->after('queued_at');
            $table->index(['event_id', 'status', 'queued_at']);
        });

        Schema::table('events', function (Blueprint $table) {
            // Status bed hanya untuk tampilan, diubah manual oleh admin saat event berlangsung
            $table->unsignedTinyInteger('bed_count')->default(8)->after('quota');
            $table->json('bed_states')->nullable()->after('bed_count');
        });
    }

    public function down(): void
    {
        DB::table('registrations')->whereIn('status', ['queued', 'called'])->update(['status' => 'registered']);

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropIndex(['event_id', 'status', 'queued_at']);
            $table->dropColumn(['queued_at', 'called_at']);
            $table->enum('status', ['registered', 'donated', 'rejected'])->default('registered')->change();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['bed_count', 'bed_states']);
        });
    }
};
