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
        Schema::table('checkouts', function (Blueprint $table) {
            $table->unsignedBigInteger('floor_id')->nullable()->after('warehouse_id');
            $table->unsignedBigInteger('area_id')->nullable()->after('floor_id');
            $table->string('sup_location')->nullable()->after('area_id');
            
            $table->foreign('floor_id')->references('id')->on('floors')->onDelete('set null');
            $table->foreign('area_id')->references('id')->on('areas')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checkouts', function (Blueprint $table) {
            $table->dropForeign(['floor_id']);
            $table->dropForeign(['area_id']);
            $table->dropColumn(['floor_id', 'area_id', 'sup_location']);
        });
    }
};
