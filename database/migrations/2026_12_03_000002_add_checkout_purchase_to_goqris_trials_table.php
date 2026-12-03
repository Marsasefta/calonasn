<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('goqris_trials', function (Blueprint $table) {
            $table->json('checkout_purchase')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('goqris_trials', function (Blueprint $table) {
            $table->dropColumn('checkout_purchase');
        });
    }
};
