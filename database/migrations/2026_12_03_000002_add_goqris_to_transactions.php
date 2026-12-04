<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('goqris_project')->nullable();
            $table->string('goqris_trx_id')->nullable()->unique();
            $table->text('goqris_qr')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['goqris_trx_id']);
            $table->dropColumn(['goqris_project', 'goqris_trx_id', 'goqris_qr']);
        });
    }
};
