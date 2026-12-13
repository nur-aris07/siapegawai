<?php

namespace Tests\Fixtures;

use App\Models\{MemberPlan, Question, QuickQuiz, QuickQuizQuotaPolicy, Topic, TryoutPackage, User};
use App\Services\{MemberEntitlementService, PackageCatalogService};
use Database\Seeders\SiapegawaiSubjectsSeeder;

/** Synthetic only: shared by focused tests and the isolated installer browser/UAT. */
final class MemberEntitlementFixture
{
    public static function build(): array
    {
        abort_unless(app(MemberEntitlementService::class)->enabled(), 403);
        (new SiapegawaiSubjectsSeeder())->run();
        $admin = User::factory()->create(['role'=>'superadmin','status'=>'active']);
        $user = User::factory()->create(['role'=>'participant','status'=>'active']);
        $versions = [];
        $topic = Topic::query()->firstOrFail();
        $suffix = bin2hex(random_bytes(4));
        for ($i=1; $i<=30; $i++) {
            $q = Question::query()->create(['topic_id'=>$topic->id,'code'=>'F3-'.$suffix.'-'.$i,'status'=>'published']);
            $v = $q->versions()->create(['version_number'=>1,'body'=>'Soal sintetis F3 '.$i,'explanation'=>'Pembahasan sintetis F3 '.$i,'review_status'=>'published','published_at'=>now()]);
            foreach (['A','B','C','D'] as $index=>$label) $v->options()->create(['label'=>$label,'body'=>'Pilihan '.$label,'sort_order'=>$index+1,'is_correct'=>$label==='A']);
            $q->update(['current_version_id'=>$v->id]);
            $versions[]=$v;
        }
        $qq=[]; $cat=[];
        for($i=1;$i<=6;$i++) {
            $q=QuickQuiz::query()->create(['code'=>'F3-QQ-'.$suffix.'-'.$i,'status'=>'draft']);
            $v=$q->versions()->create(['version_number'=>1,'status'=>'published','title'=>'F3 QQ '.$i,'seconds_per_question'=>90,'published_at'=>now()]);
            foreach($versions as $index=>$question) $v->items()->create(['question_version_id'=>$question->id,'sort_order'=>$index+1,'subject_code_snapshot'=>'TWK','subject_name_snapshot'=>'TWK','topic_name_snapshot'=>'Topik sintetis']);
            $q->forceFill(['status'=>'published','current_version_id'=>$v->id,'entitlement_access'=>$i===6?'general':'package'])->save();
            $qq[]=$q->fresh();
        }
        for($i=1;$i<=4;$i++) {
            $p=TryoutPackage::query()->create(['code'=>'F3-CAT-'.$suffix.'-'.$i,'name'=>'F3 CAT '.$i,'duration_minutes'=>30,'max_attempts'=>2,'status'=>'published','published_at'=>now(),'created_by'=>$admin->id]);
            $p->items()->create(['question_version_id'=>$versions[0]->id,'sort_order'=>1,'subject_code_snapshot'=>'TWK','subject_name_snapshot'=>'TWK','topic_name_snapshot'=>'Topik sintetis']);
            $p->forceFill(['entitlement_access'=>$i===4?'general':'package'])->save();
            $cat[]=$p->fresh();
        }
        $generalClass=\App\Models\LearningClass::query()->create(['slug'=>'f3-general-'.$suffix,'title'=>'F3 Kelas Umum','description'=>'Kelas sintetis umum','status'=>'open','capacity'=>null]);
        $generalClass->forceFill(['entitlement_access'=>'general'])->save();
        $specialClass=\App\Models\LearningClass::query()->create(['slug'=>'f3-special-'.$suffix,'title'=>'F3 Kelas Khusus','description'=>'Kelas sintetis khusus','status'=>'open','capacity'=>null]);
        $specialClass->forceFill(['entitlement_access'=>'package'])->save();
        $manualClass=\App\Models\LearningClass::query()->create(['slug'=>'f3-manual-'.$suffix,'title'=>'F3 Kelas Manual','description'=>'Kelas sintetis enrollment','status'=>'open','capacity'=>5]);
        $catalog=app(PackageCatalogService::class);
        $base=MemberPlan::query()->where('code','PEJUANG')->firstOrFail();
        $focus=$catalog->create($admin,['code'=>'FOKUS','name'=>'Paket Fokus','is_paid'=>true,'summary'=>'Paket latihan dalam perencanaan.','benefits'=>'']);
        foreach([$base,$focus] as $plan) QuickQuizQuotaPolicy::query()->create(['member_plan_id'=>$plan->id,'code'=>'F3_'.$plan->code,'name'=>$plan->name,'scope'=>'plan','daily_limit'=>5,'unlimited'=>false,'status'=>'active']);
        $catalog->startRevision($admin,$base);
        self::publish($admin,$base,'Akses Dasar',['price_idr'=>0,'duration_days'=>0,'qq_ids'=>[$qq[0]->id],'cat_ids'=>[]]);
        self::publish($admin,$focus,'Paket Fokus',['price_idr'=>19000,'duration_days'=>30,'qq_ids'=>array_map(fn($q)=>$q->id,array_slice($qq,0,4)),'cat_ids'=>array_map(fn($p)=>$p->id,array_slice($cat,0,2)),'class_ids'=>[$specialClass->id]]);
        return ['admin'=>$admin,'user'=>$user,'base'=>$base->fresh(),'focus'=>$focus->fresh(),'qq'=>$qq,'cat'=>$cat,'generalClass'=>$generalClass,'specialClass'=>$specialClass,'manualClass'=>$manualClass];
    }

    public static function publish(User $actor, MemberPlan $plan, string $title, array $terms): void
    {
        $catalog=app(PackageCatalogService::class);
        $draft=$plan->versions()->where('status','draft')->firstOrFail();
        $draft=$catalog->updateDraft($actor,$plan,['title'=>$title,'summary'=>'Latihan sintetis untuk QA, bukan penawaran komersial.','benefits'=>'','fingerprint'=>$catalog->fingerprint($draft)] + $terms);
        // Match the admin preview flow: fingerprint the persisted draft, not the update return value.
        $catalog->publish($actor,$plan,$catalog->fingerprint($draft->refresh()));
        $plan->refresh();
    }
}
