<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table): void {
                if (Schema::hasIndex('employees', 'employees_user_id_email_unique')) {
                    $table->dropUnique('employees_user_id_email_unique');
                }
                if (Schema::hasIndex('employees', 'employees_email_unique')) {
                    $table->dropUnique('employees_email_unique');
                }
                if (! Schema::hasIndex('employees', 'employees_user_id_email_index')) {
                    $table->index(['user_id', 'email'], 'employees_user_id_email_index');
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasIndex('users', 'users_phone_unique')) {
                    $table->dropUnique('users_phone_unique');
                }
                if (! Schema::hasIndex('users', 'users_phone_index')) {
                    $table->index('phone', 'users_phone_index');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employees')) {
            Schema::table('employees', function (Blueprint $table): void {
                if (Schema::hasIndex('employees', 'employees_user_id_email_index')) {
                    $table->dropIndex('employees_user_id_email_index');
                }
                if (! Schema::hasIndex('employees', 'employees_user_id_email_unique')) {
                    $table->unique(['user_id', 'email'], 'employees_user_id_email_unique');
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (Schema::hasIndex('users', 'users_phone_index')) {
                    $table->dropIndex('users_phone_index');
                }
                if (! Schema::hasIndex('users', 'users_phone_unique')) {
                    $table->unique('phone', 'users_phone_unique');
                }
            });
        }
    }
};
