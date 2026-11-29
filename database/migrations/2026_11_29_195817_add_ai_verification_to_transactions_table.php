<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('proof_hash', 64)->nullable()->index()->after('payment_proof');
            $table->string('proof_reference', 120)->nullable()->index()->after('proof_hash');
            $table->string('verified_by', 20)->nullable()->after('status');
            $table->string('ai_verification_status', 30)->nullable()->after('verified_by');
            $table->text('ai_notes')->nullable()->after('ai_verification_status');
            $table->timestamp('verified_at')->nullable()->after('ai_notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['proof_hash']);
            $table->dropIndex(['proof_reference']);
            $table->dropColumn([
                'proof_hash',
                'proof_reference',
                'verified_by',
                'ai_verification_status',
                'ai_notes',
                'verified_at',
            ]);
        });
    }
};
