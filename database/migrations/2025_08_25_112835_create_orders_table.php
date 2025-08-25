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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id');
            $table->integer('quantity');
            $table->foreignId('supplier_id');
            $table->text('note')->nullable();
            $table->string('file_path')->nullable();
            $table->enum('current_step', [
                'Draft',
                'TeamLeadApproval',
                'DepartmentApproval',
                'FinanceApproval',
                'ProcurementApproval',
                'WarehouseApproval',
                'Closed',
                'Rejected'
            ])->default('Draft');
            $table->foreignId('created_by');
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
