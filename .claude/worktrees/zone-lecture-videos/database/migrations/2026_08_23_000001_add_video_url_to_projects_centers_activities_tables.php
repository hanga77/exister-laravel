<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('video_url')->nullable();
        });

        Schema::table('centers', function (Blueprint $table) {
            $table->string('video_url')->nullable();
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->string('video_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('video_url');
        });

        Schema::table('centers', function (Blueprint $table) {
            $table->dropColumn('video_url');
        });

        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn('video_url');
        });
    }
};
