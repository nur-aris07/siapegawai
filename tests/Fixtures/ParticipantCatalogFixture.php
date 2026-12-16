<?php

namespace Tests\Fixtures;

use App\Models\{TryoutPackage, QuickQuiz, LearningClass, ClassPractice, User, TryoutAttempt, QuickQuizAttempt, ClassPracticeAttempt};

final class ParticipantCatalogFixture
{
    /** Additional valid published content, based on already pinned synthetic questions. */
    public static function catalogs(TryoutPackage $cat, QuickQuiz $quiz, User $admin): array
    {
        $suffix=bin2hex(random_bytes(4)); $first=null;
        foreach (['general'=>13,'package'=>6] as $access=>$count) {
            for ($i=1;$i<=$count;$i++) {
                $label=($access==='general'?'Terbuka':'Paket').' '.sprintf('%02d',$i);
                $p=$cat->replicate(); $p->forceFill(['code'=>'F6-CAT-'.$suffix.'-'.$access.'-'.$i,'name'=>'Katalog CAT '.$label,'max_attempts'=>30,'entitlement_access'=>$access])->save();
                foreach ($cat->items as $item) $p->items()->save($item->replicate());
                $q=QuickQuiz::query()->create(['code'=>'F6-QQ-'.$suffix.'-'.$access.'-'.$i,'status'=>'draft','created_by'=>$admin->id]);
                $v=$quiz->currentVersion->replicate(); $v->forceFill(['quick_quiz_id'=>$q->id,'title'=>'Katalog QQ '.$label])->save();
                foreach ($quiz->currentVersion->items as $item) $v->items()->save($item->replicate());
                $q->forceFill(['current_version_id'=>$v->id,'status'=>'published','entitlement_access'=>$access])->save();
                $c=LearningClass::query()->create(['slug'=>'f6-class-'.$suffix.'-'.$access.'-'.$i,'title'=>'Katalog Kelas '.$label,'description'=>'Contoh katalog sintetis QA.','status'=>'open','capacity'=>null,'created_by'=>$admin->id]);
                $c->forceFill(['entitlement_access'=>$access])->save();
                if ($first===null) $first=['cat'=>$p,'quiz'=>$q->fresh(),'class'=>$c];
            }
        }
        return $first;
    }

    public static function history(User $user, TryoutPackage $cat, QuickQuiz $quiz, ClassPractice $practice): void
    {
        $now=now();
        for ($i=1;$i<=16;$i++) {
            $when=$now->copy()->subDays(17-$i);
            $status=$i%2===0?'completed':'timed_out';
            $common=['user_id'=>$user->id,'attempt_number'=>$i,'status'=>$status,'started_at'=>$when->copy()->subMinutes(10),'expires_at'=>$status==='timed_out'?$when:$when->copy()->addMinutes(10),'finished_at'=>$when,'answered_count'=>0,'correct_count'=>0,'score_percent'=>0];
            TryoutAttempt::query()->create($common+['tryout_package_id'=>$cat->id,'total_questions'=>$cat->items()->count()]);
            ClassPracticeAttempt::query()->create($common+['class_practice_id'=>$practice->id,'total_questions'=>$practice->items()->count()]);
            // Finished QQ snapshots with locked blank answers, independent of current quota usage.
            $items=$quiz->currentVersion->items;
            $qq=QuickQuizAttempt::query()->create(['user_id'=>$user->id,'quick_quiz_version_id'=>$quiz->current_version_id,'start_key'=>'f6-history-'.bin2hex(random_bytes(16)),'status'=>$i%2===0?'completed':'abandoned','phase'=>'finished','current_index'=>$i%2===0?$items->count()-1:0,'total_questions'=>$items->count(),'question_started_at'=>$when->copy()->subMinutes(2),'question_expires_at'=>$when,'last_seen_at'=>$when,'started_at'=>$when->copy()->subMinutes(3),'finished_at'=>$when,'correct_count'=>0,'score_percent'=>0]);
            foreach ($i%2===0?$items:$items->take(1) as $item) $qq->answers()->create(['quick_quiz_version_item_id'=>$item->id,'answer_label'=>null,'status'=>'timeout','is_correct'=>false,'response_ms'=>1000,'locked_at'=>$when]);
        }
    }
}
