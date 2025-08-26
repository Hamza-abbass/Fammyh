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
        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->string('module_type', 50); // checkin, checkout, adjustment, transfer
            $table->unsignedBigInteger('module_id'); // ID of the specific record
            $table->unsignedBigInteger('requested_by'); // User who created the request
            $table->unsignedBigInteger('approver_role_id'); // Role that needs to approve
            $table->unsignedBigInteger('approved_by')->nullable(); // User who approved
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('notes')->nullable(); // Approval/rejection notes
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('account_id');
            $table->timestamps();
            
            $table->foreign('requested_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('approver_role_id')->references('id')->on('roles')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('account_id')->references('id')->on('accounts')->onDelete('cascade');
            
            $table->index(['module_type', 'module_id'], 'approval_requests_module_idx');
            $table->index(['status', 'approver_role_id'], 'approval_requests_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_requests');
    }
};
