<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->text('url')->change();
            $table->text('image')->change();
            $table->string('source_url_hash', 64)->nullable()->unique();
            $table->json('original_payload')->nullable();
            $table->string('a2_title')->nullable();
            $table->text('a2_body')->nullable();
            $table->timestamp('simplified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropUnique(['source_url_hash']);
            $table->dropColumn(['source_url_hash', 'original_payload', 'a2_title', 'a2_body', 'simplified_at']);
        });
    }
};
