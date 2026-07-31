<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->foreignId('donation_pledge_id')->nullable()->after('project_id')->constrained('donation_pledges')->nullOnDelete();
            $table->string('provider_reference')->nullable()->after('reference');
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('donation_pledge_id');
            $table->dropColumn('provider_reference');
        });
    }
};
