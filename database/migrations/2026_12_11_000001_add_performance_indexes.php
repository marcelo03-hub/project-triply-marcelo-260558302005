<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'trips_user_status_idx');
            $table->index(['user_id', 'tanggal_mulai'], 'trips_user_start_date_idx');
            $table->index(['share_token', 'is_shared'], 'trips_share_lookup_idx');
        });

        Schema::table('destinations', function (Blueprint $table) {
            $table->index(['wilayah', 'kategori', 'is_popular'], 'destinations_filter_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trips', function (Blueprint $table) {
            $table->dropIndex('trips_user_status_idx');
            $table->dropIndex('trips_user_start_date_idx');
            $table->dropIndex('trips_share_lookup_idx');
        });

        Schema::table('destinations', function (Blueprint $table) {
            $table->dropIndex('destinations_filter_idx');
        });
    }
};
