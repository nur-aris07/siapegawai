<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['quick_quizzes'=>'general','tryout_packages'=>'general','classes'=>'enrollment'] as $name=>$default) {
            Schema::table($name, fn (Blueprint $table) => $table->string('entitlement_access', 16)->default($default));
        }
        Schema::table('member_plan_versions', function (Blueprint $table): void {
            $table->json('entitlement_terms')->nullable();
        });
        Schema::table('access_grants', function (Blueprint $table): void {
            $table->foreignId('entitlement_version_id')->nullable()->constrained('member_plan_versions')->restrictOnDelete();
        });
        Schema::table('package_upgrade_requests', function (Blueprint $table): void {
            $table->json('quote_terms')->nullable();
            $table->dateTime('quote_expires_at')->nullable();
            $table->json('payment_confirmation')->nullable();
            $table->string('receipt_email_status', 24)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('quick_quizzes')->where('entitlement_access','!=','general')->exists()
            || DB::table('tryout_packages')->where('entitlement_access','!=','general')->exists()
            || DB::table('classes')->where('entitlement_access','!=','enrollment')->exists()
            || DB::table('member_plan_versions')->whereNotNull('entitlement_terms')->exists()
            || DB::table('access_grants')->whereNotNull('entitlement_version_id')->exists()
            || DB::table('package_upgrade_requests')->whereNotNull('quote_terms')->exists()
            || DB::table('package_upgrade_requests')->whereNotNull('quote_expires_at')->exists()
            || DB::table('package_upgrade_requests')->whereNotNull('payment_confirmation')->exists()
            || DB::table('package_upgrade_requests')->whereNotNull('receipt_email_status')->exists()) {
            throw new RuntimeException('F3 rollback would discard entitlement evidence. Restore verified backup instead.');
        }
        Schema::table('access_grants', fn (Blueprint $table) => $table->dropConstrainedForeignId('entitlement_version_id'));
        Schema::table('package_upgrade_requests', fn (Blueprint $table) => $table->dropColumn(['quote_terms','quote_expires_at','payment_confirmation','receipt_email_status']));
        Schema::table('member_plan_versions', fn (Blueprint $table) => $table->dropColumn('entitlement_terms'));
        foreach (['quick_quizzes','tryout_packages','classes'] as $name) Schema::table($name, fn (Blueprint $table) => $table->dropColumn('entitlement_access'));
    }
};
