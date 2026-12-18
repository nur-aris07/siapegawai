<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('consent_records', function (Blueprint $table) {
            $table->string('terms_version',64)->nullable()->after('policy_version');
        });
    }
    public function down(): void
    {
        if (DB::table('consent_records')->whereNotNull('terms_version')->exists()) {
            throw new RuntimeException('Refusing to erase recorded terms acceptance.');
        }
        Schema::table('consent_records', fn (Blueprint $table) => $table->dropColumn('terms_version'));
    }
};
