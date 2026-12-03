<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->string('category')->nullable()->after('description');
            $table->boolean('is_active')->default(true)->after('price');
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->unsignedInteger('reorder_level')->default(5)->after('stock_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('inventories', function (Blueprint $table) {
            $table->dropColumn('reorder_level');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['description', 'category', 'is_active']);
        });
    }
};
