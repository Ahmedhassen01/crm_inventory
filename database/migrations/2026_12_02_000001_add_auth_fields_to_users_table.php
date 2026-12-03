<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('employee')->change();
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->string('phone')->nullable()->after('email');
            $table->string('status')->default('active')->after('role');
            $table->foreignId('branch_id')->nullable()->after('status')->constrained('branches')->nullOnDelete();
            $table->string('employee_code')->nullable()->unique()->after('branch_id');
            $table->string('avatar_path')->nullable()->after('employee_code');
            $table->timestamp('last_login_at')->nullable()->after('avatar_path');
            $table->softDeletes();
        });

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
            $table->dropColumn([
                'email_verified_at',
                'phone',
                'status',
                'branch_id',
                'employee_code',
                'avatar_path',
                'last_login_at',
                'deleted_at',
            ]);
            $table->enum('role', ['admin', 'employee'])->default('employee')->change();
        });
    }
};
