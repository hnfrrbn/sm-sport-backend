<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            if (! Schema::hasColumn('reservations', 'payment_method')) {
                $table->string('payment_method', 100)->nullable()->after('status');
            } else {
                $table->string('payment_method', 100)->nullable()->default(null)->change();
            }
            if (! Schema::hasColumn('reservations', 'payment_proof')) {
                $table->string('payment_proof')->nullable()->after('payment_method');
            }
            if (! Schema::hasColumn('reservations', 'wa_confirmed_at')) {
                $table->timestamp('wa_confirmed_at')->nullable()->after('payment_proof');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            if (Schema::hasColumn('reservations', 'wa_confirmed_at')) {
                $table->dropColumn('wa_confirmed_at');
            }
            if (Schema::hasColumn('reservations', 'payment_proof')) {
                $table->dropColumn('payment_proof');
            }
        });
    }
};
