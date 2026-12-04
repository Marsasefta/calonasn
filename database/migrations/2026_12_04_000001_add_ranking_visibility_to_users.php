<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_hidden_from_ranking')->default(false);
        });

        DB::table('users')->whereIn('id', DB::table('exam_sessions')
            ->select('user_id')->where('is_hidden', true))
            ->update(['is_hidden_from_ranking' => true]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_hidden_from_ranking'));
    }
};
