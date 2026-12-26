<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('buyer', 'seller', 'admin', 'delivery') NOT NULL DEFAULT 'buyer'");
        } elseif (DB::getDriverName() === 'sqlite') {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['buyer', 'seller', 'admin', 'delivery'])->default('buyer')->change();
            });
        }

        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('phone');
            });
        }

        if (! Schema::hasColumn('transactions', 'delivery_user_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->foreignId('delivery_user_id')->nullable()->after('buyer_id')->constrained('users')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('transactions', 'delivery_assigned_at')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->timestamp('delivery_assigned_at')->nullable()->after('delivery_user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('transactions', 'delivery_assigned_at')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('delivery_assigned_at');
            });
        }

        if (Schema::hasColumn('transactions', 'delivery_user_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('delivery_user_id');
            });
        }

        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};
