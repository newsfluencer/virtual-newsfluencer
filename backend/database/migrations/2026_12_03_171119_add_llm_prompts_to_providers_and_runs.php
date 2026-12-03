<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('llm_providers', function (Blueprint $table) {
            $table->text('prompt')->nullable();
        });
        Schema::table('worker_runs', function (Blueprint $table) {
            $table->text('prompt')->nullable();
            $table->text('system_prompt')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('worker_runs', function (Blueprint $table) {
            $table->dropColumn(['prompt', 'system_prompt']);
        });
        Schema::table('llm_providers', function (Blueprint $table) {
            $table->dropColumn('prompt');
        });
    }
};
