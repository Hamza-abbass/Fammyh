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
        Schema::create('role_approval_configs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id'); // Role that needs approval
            $table->unsignedBigInteger('approver_role_id'); // Role that will approve
            $table->string('module_type', 50); // checkin, checkout, adjustment, transfer
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('account_id');
            $table->timestamps();
            
            $table->foreign('role_id')->references('id')->on('roles')->onDelete('cascade');
            $table->foreign('approver_role_id')->references('id')->on('roles')->onDelete('cascade');
            $table->foreign('account_id')->references('id')->on('accounts')->onDelete('cascade');
            
            $table->unique(['role_id', 'module_type'], 'role_approval_configs_unique');
            $table->index(['module_type', 'is_active'], 'role_approval_configs_module_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_approval_configs');
    }
};
