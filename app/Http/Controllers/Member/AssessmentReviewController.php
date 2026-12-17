<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\{ClassPracticeAttempt, LearningClass, TryoutAttempt};
use App\Services\AssessmentReviewService;
use Illuminate\Http\{Request, RedirectResponse};

final class AssessmentReviewController extends Controller
{
    public function cat(Request $request, TryoutAttempt $attempt, AssessmentReviewService $service): RedirectResponse
    {
        return $this->show($request, $attempt, null, $service);
    }

    public function practice(Request $request, LearningClass $class, ClassPracticeAttempt $attempt, AssessmentReviewService $service): RedirectResponse
    {
        return $this->show($request, $attempt, (int)$class->id, $service);
    }

    public function catState(Request $request, TryoutAttempt $attempt, int $item, AssessmentReviewService $service): RedirectResponse
    {
        return $this->change($request, $attempt, $item, null, $service);
    }

    public function practiceState(Request $request, LearningClass $class, ClassPracticeAttempt $attempt, int $item, AssessmentReviewService $service): RedirectResponse
    {
        return $this->change($request, $attempt, $item, (int)$class->id, $service);
    }

    private function params(TryoutAttempt|ClassPracticeAttempt $attempt, ?int $classId): array
    {
        return ($classId !== null ? ['class'=>$classId] : []) + ['attempt'=>$attempt];
    }

    private function prefix(?int $classId): string
    {
        return $classId === null ? 'member.tryouts' : 'member.class-practices';
    }

    private function show(Request $request, TryoutAttempt|ClassPracticeAttempt $attempt, ?int $classId, AssessmentReviewService $service): RedirectResponse
    {
        $service->authorize($attempt, (int)$request->user()->id, $classId);
        $filter = $request->query('filter'); $topic = $request->query('topic');
        $params = $this->params($attempt,$classId) + ['filter'=>is_string($filter) && in_array($filter, AssessmentReviewService::FILTERS, true) ? $filter : 'tersisa'];
        if (is_string($topic) && preg_match('/^[a-f0-9]{64}$/D', $topic)) $params['topic'] = $topic;
        return redirect()->to(\App\Support\PublicReference::url($this->prefix($classId).'.result',$params).'#pembahasan')->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow, noarchive');
    }

    private function change(Request $request, TryoutAttempt|ClassPracticeAttempt $attempt, int $item, ?int $classId, AssessmentReviewService $service): RedirectResponse
    {
        $service->authorize($attempt,(int)$request->user()->id,$classId);
        $data = $request->validate(['reviewed'=>['required','boolean'], 'filter'=>['nullable','in:tersisa,salah,kosong,ditinjau,semua'], 'topic'=>['nullable','string','size:64','regex:/^[a-f0-9]+$/D']]);
        $mark = (bool)$data['reviewed'];
        $service->setReviewed($attempt,$item,(int)$request->user()->id,$classId,$mark);
        $params = $this->params($attempt,$classId) + ['filter'=>$data['filter'] ?? 'tersisa'];
        if (!empty($data['topic'])) $params['topic']=$data['topic'];
        return redirect()->to(\App\Support\PublicReference::url($this->prefix($classId).'.result',$params).'#pembahasan')
            ->with('status',$mark ? 'Ditandai sudah ditinjau.' : 'Tanda ulasan dibatalkan.')->header('Cache-Control','private, no-store');
    }
}
