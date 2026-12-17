<?php

namespace App\Services;

use App\Models\{ClassPracticeAttempt, LearningMaterial, LearningMaterialProgress, QuickQuiz, QuickQuizAttempt, TryoutAttempt, User};
use Carbon\CarbonImmutable;

/** Read-only, participant-owned projection of the existing learning domains. */
final class MemberDashboardService
{
    public function forUser(User $user, ?array $scope): array
    {
        $now = CarbonImmutable::now('UTC');
        $since = $now->setTimezone('Asia/Jakarta')->startOfDay()->subDays(6)->utc();
        $qq = QuickQuizAttempt::query()->where('user_id', $user->id);
        $cat = TryoutAttempt::query()->where('user_id', $user->id);
        $entitlement = app(MemberEntitlementService::class);
        $classIds = $entitlement->classQuery($user)->select('classes.id');
        $progress = LearningMaterialProgress::query()->where('user_id', $user->id)
            ->whereNotNull('completed_at')->whereHas('material', fn ($q) => $q->where('status', 'published')->whereIn('class_id', clone $classIds));
        $qqFinal = (clone $qq)->whereIn('status', ['completed', 'abandoned'])->whereNotNull('finished_at');
        $catFinal = (clone $cat)->whereIn('status', ['completed', 'timed_out'])->whereNotNull('finished_at');
        $stats = [
            'qq' => (clone $qqFinal)->where('status', 'completed')->whereBetween('finished_at', [$since, $now])->count(),
            'cat' => (clone $catFinal)->whereBetween('finished_at', [$since, $now])->count(),
            'class' => (clone $progress)->whereBetween('completed_at', [$since, $now])->count(),
        ];
        $actions = [];
        // QQ can resume after an individual question deadline, until recovery expires.
        $activeQq = (clone $qq)->where('status', 'active')
            ->where('last_seen_at', '>=', $now->subMinutes(QuickQuizAttemptService::RECOVERY_MINUTES))
            ->whereIn('phase', ['question', 'feedback'])->with('version:id,title,quick_quiz_id')->latest('id')->first();
        if ($activeQq) {
            $actions[] = ['kind'=>'qq','title'=>$activeQq->version->title,'label'=>'Lanjutkan Quiz Kilat',
                'detail'=>'Soal '.($activeQq->current_index + 1).' dari '.$activeQq->total_questions.' · Waktu soal mengikuti sesi asli.',
                'url'=>\App\Support\PublicReference::url('member.quick-quizzes.take', $activeQq)];
        }
        $activeCat = (clone $cat)->where('status', 'in_progress')->where('expires_at', '>', $now)
            ->with('package:id,name')->orderBy('expires_at')->orderBy('id')->limit(3)->get();
        $catActions = [];
        foreach ($activeCat as $attempt) {
            $catActions[] = ['kind'=>'cat','title'=>$attempt->package->name,'label'=>'Lanjutkan tryout',
                'detail'=>'Batas sesi '.$attempt->expires_at->timezone('Asia/Jakarta')->format('d M, H:i').' WIB',
                'url'=>\App\Support\PublicReference::url('member.tryouts.take', $attempt)];
        }
        $actions = array_merge($catActions, $actions);
        $staleQq = (clone $qq)->where('status','active')->where('last_seen_at','<',$now->subMinutes(QuickQuizAttemptService::RECOVERY_MINUTES))->latest('id')->first();
        $expiredCat = (clone $cat)->where('status','in_progress')->where('expires_at','<=',$now)->orderByDesc('expires_at')->first();
        // Resume at the next incomplete published material of the most recently studied accessible class.
        $classProgress = (clone $progress)->whereHas('material.learningClass.materials', function ($q) use ($user) {
            $q->where('status', 'published')->whereDoesntHave('completions', fn ($c) => $c->where('user_id', $user->id));
        })->with('material:id,class_id')->orderByDesc('completed_at')->orderByDesc('id')->first();
        if ($classProgress) {
            $next = LearningMaterial::query()->where('class_id', $classProgress->material->class_id)
                ->where('status', 'published')->whereDoesntHave('completions', fn ($q) => $q->where('user_id', $user->id))
                ->with('learningClass:id,title')->orderBy('sort_order')->orderBy('id')->first();
            if ($next) $actions[] = ['kind'=>'class','title'=>$next->learningClass->title,'label'=>'Lanjutkan kelas',
                'detail'=>$next->title,'url'=>\App\Support\PublicReference::url('member.classes.show', $next->class_id).'#materi-'.\App\Support\PublicReference::value('LearningMaterial',$next->id)];
        }
        $review = null;
        $latest = (clone $qqFinal)->with('version:id,title,quick_quiz_id')->orderByDesc('finished_at')->orderByDesc('id')->first();
        if ($latest) {
            $overview = app(QuickQuizReviewService::class)->overview($latest, (int)$user->id, 'perlu', true);
            $review = ['title'=>$latest->version->title,'counts'=>$overview['counts'],
                'topics'=>$overview['topics']->filter(fn ($t) => $t['total'] > $t['reviewed'])->sortByDesc(fn ($t) => $t['total'] - $t['reviewed'])->take(3)->values(),
                'url'=>\App\Support\PublicReference::url('member.quick-quizzes.review', ['attempt'=>$latest,'filter'=>'perlu'])];
        }
        // Latest final attempt per domain; retain QQ's existing F2 projection and hierarchy.
        $additionalReviews = [];
        $latestCat = (clone $catFinal)->with('package')->orderByDesc('finished_at')->orderByDesc('id')->first();
        $latestClass = ClassPracticeAttempt::query()->where('user_id',$user->id)
            ->whereIn('status',['completed','timed_out'])->whereNotNull('finished_at')
            ->whereHas('practice',fn($q)=>$q->whereIn('class_id',clone $classIds))
            ->with('practice')->orderByDesc('finished_at')->orderByDesc('id')->first();
        foreach ([$latestCat,$latestClass] as $final) {
            if (!$final) continue;
            $classId = $final instanceof ClassPracticeAttempt ? (int)$final->practice->class_id : null;
            $summary = app(AssessmentReviewService::class)->overview($final,(int)$user->id,$classId,null,null,true);
            if ($summary['counts']['tersisa'] === 0) continue;
            $additionalReviews[] = ['domain'=>$summary['domain'],'title'=>$summary['title'],'counts'=>$summary['counts'],
                'url'=>$classId === null ? \App\Support\PublicReference::url('member.tryouts.result',['attempt'=>$final,'filter'=>'tersisa']).'#pembahasan' : \App\Support\PublicReference::url('member.class-practices.result',['class'=>$classId,'attempt'=>$final,'filter'=>'tersisa']).'#pembahasan'];
        }
        $recent = [];
        foreach ((clone $qqFinal)->with('version:id,title,quick_quiz_id')->orderByDesc('finished_at')->orderByDesc('id')->limit(5)->get() as $attempt) {
            $recent[] = ['kind'=>'QQ','title'=>$attempt->version->title,'at'=>$attempt->finished_at,
                'detail'=>($attempt->status === 'abandoned' ? 'Sesi ditinggalkan' : 'Selesai').' · '.number_format((float)$attempt->score_percent, 0, ',', '.').'% benar',
                'url'=>\App\Support\PublicReference::url('member.quick-quizzes.review', $attempt),'label'=>'Hasil & ulasan'];
        }
        foreach ((clone $catFinal)->with('package:id,name')->orderByDesc('finished_at')->orderByDesc('id')->limit(5)->get() as $attempt) {
            $recent[] = ['kind'=>'CAT','title'=>$attempt->package->name,'at'=>$attempt->finished_at,
                'detail'=>$attempt->status === 'timed_out' ? 'Waktu habis' : 'Selesai',
                'url'=>\App\Support\PublicReference::url('member.tryouts.result', $attempt),'label'=>'Lihat hasil'];
        }
        foreach ((clone $progress)->with('material:id,class_id,title','material.learningClass:id,title')->whereNotNull('completed_at')->orderByDesc('completed_at')->orderByDesc('id')->limit(5)->get() as $row) {
            $recent[] = ['kind'=>'Kelas','title'=>$row->material->title,'at'=>$row->completed_at,
                'detail'=>'Materi selesai · '.$row->material->learningClass->title,
                'url'=>\App\Support\PublicReference::url('member.classes.show', $row->material->class_id).'#materi-'.\App\Support\PublicReference::value('LearningMaterial',$row->material_id),'label'=>'Buka kelas'];
        }
        usort($recent, fn ($a,$b) => $b['at']->timestamp <=> $a['at']->timestamp);
        $recent = array_slice($recent, 0, 5);
        $quota = app(QuickQuizQuotaService::class)->remaining($user, $now);
        $availableQq = QuickQuiz::query()->where('status','published')->whereHas('currentVersion', fn ($q) => $q->where('status','published'));
        if ($scope !== null) $availableQq->where(fn ($q) => $q->where('entitlement_access','general')->orWhere(fn ($p) => $p->where('entitlement_access','package')->whereIn('id',$scope['qq_ids'] ?? [])));
        return compact('actions','stats','review','recent','quota','additionalReviews') + [
            'canStartQq'=>$quota['allowed'] && ($quota['unlimited'] || $quota['remaining'] > 0) && $availableQq->exists(),
            'hasClass'=>(clone $classIds)->exists(),
            'staleQq'=>$staleQq, 'expiredCat'=>$expiredCat,
            'period'=>$since->setTimezone('Asia/Jakarta')->format('d M').' – '.$now->setTimezone('Asia/Jakarta')->format('d M Y').' WIB',
        ];
    }
}
