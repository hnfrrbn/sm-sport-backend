<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $isMysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);

        if (!Schema::hasColumn('users', 'phone')) {
            if (Schema::hasColumn('users', 'no_hp')) {
                if ($isMysql) {
                    DB::statement('ALTER TABLE `users` CHANGE COLUMN `no_hp` `phone` VARCHAR(20) NULL');
                } else {
                    Schema::table('users', function (Blueprint $table) {
                        $table->renameColumn('no_hp', 'phone');
                    });
                }
            } else {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('phone')->nullable()->after('password');
                });
            }
        }

        if (!Schema::hasColumn('users', 'address')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('address')->nullable()->after('role');
            });
        }

        if (Schema::hasColumn('users', 'role')) {
            if ($isMysql) {
                DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` VARCHAR(50) NOT NULL DEFAULT 'customer'");
            } else {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('role', 50)->default('customer')->change();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $isMysql = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true);

        if (Schema::hasColumn('users', 'address')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('address');
            });
        }

        if (Schema::hasColumn('users', 'phone') && !Schema::hasColumn('users', 'no_hp')) {
            if ($isMysql) {
                DB::statement('ALTER TABLE `users` CHANGE COLUMN `phone` `no_hp` VARCHAR(20) NULL');
            } else {
                Schema::table('users', function (Blueprint $table) {
                    $table->renameColumn('phone', 'no_hp');
                });
            }
        }

        if (Schema::hasColumn('users', 'role')) {
            if ($isMysql) {
                DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` VARCHAR(50) NOT NULL DEFAULT 'customer'");
            } else {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('role', 50)->default('customer')->change();
                });
            }
        }
    }
};
