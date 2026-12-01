<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            if (Schema::hasColumn('reservations', 'payment_method')) {
                $table->string('payment_method', 100)->nullable()->default(null)->change();
            }
        });
    }

    public function down(): void
    {
        // Keep nullable string
    }
};
