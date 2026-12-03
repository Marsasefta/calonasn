<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('goqris_trials', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('project');
            $table->unsignedInteger('amount');
            $table->string('status');
            $table->string('trx_id')->nullable()->unique();
            $table->unsignedBigInteger('total')->nullable();
            $table->text('qr')->nullable();
            $table->timestamp('expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goqris_trials');
    }
};
