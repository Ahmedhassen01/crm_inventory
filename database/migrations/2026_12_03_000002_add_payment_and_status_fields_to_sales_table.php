<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('payment_method', 20)->default('cash')->after('total_amount');
            $table->string('payment_reference')->nullable()->after('payment_method');
            $table->string('status', 20)->default('completed')->after('payment_reference');
            $table->decimal('refund_amount', 10, 2)->default(0)->after('status');
            $table->timestamp('refunded_at')->nullable()->after('refund_amount');
            $table->text('notes')->nullable()->after('refunded_at');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method',
                'payment_reference',
                'status',
                'refund_amount',
                'refunded_at',
                'notes',
            ]);
        });
    }
};
