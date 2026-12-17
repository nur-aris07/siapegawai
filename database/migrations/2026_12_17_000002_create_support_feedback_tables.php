<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('support_feedback',function(Blueprint $t){
            $t->id(); $t->uuid('public_id')->unique(); $t->string('reference',19)->unique();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('category',24); $t->string('area',24)->nullable(); $t->string('subject',120); $t->text('body');
            $t->string('status',24)->default('new'); $t->boolean('restricted')->default(false); $t->unsignedInteger('revision')->default(1);
            $t->uuid('submission_key'); $t->char('submission_hash',64); $t->timestamps(); $t->timestamp('closed_at')->nullable();
            $t->unique(['user_id','submission_key'],'feedback_submission_unique');
            $t->index(['user_id','created_at','id'],'feedback_owner_time'); $t->index(['status','category','created_at','id'],'feedback_status_time'); $t->index(['restricted','category','created_at','id'],'feedback_scope_time');
        });
        Schema::create('support_feedback_events',function(Blueprint $t){
            $t->id(); $t->foreignId('feedback_id')->constrained('support_feedback')->restrictOnDelete(); $t->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $t->string('kind',24); $t->string('decision',24)->nullable(); $t->string('from_status',24)->nullable(); $t->string('to_status',24)->nullable(); $t->text('body')->nullable(); $t->timestamp('created_at');
            $t->index(['feedback_id','created_at','id'],'feedback_event_time');
        });
    }
    public function down(): void { Schema::dropIfExists('support_feedback_events'); Schema::dropIfExists('support_feedback'); }
};
