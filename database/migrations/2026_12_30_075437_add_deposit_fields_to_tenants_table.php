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
        Schema::table('tenants', function (Blueprint $table) {
            $table->decimal('deposit_amount', 10, 2)->nullable()->after('id_number');
            $table->date('deposit_paid_at')->nullable()->after('deposit_amount');
            $table->string('deposit_method', 20)->nullable()->after('deposit_paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['deposit_amount', 'deposit_paid_at', 'deposit_method']);
        });
    }
};
