<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\QuickQuizAttempt;
use App\Models\QuickQuizAttemptAnswer;
use App\Services\QuickQuizReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class MemberQuickQuizReviewController extends Controller
{
    public function index(Request $request, QuickQuizAttempt $attempt, QuickQuizReviewService $service): Response
    {
        $filter = $request->query('filter');
        $data = $service->overview($attempt, (int) $request->user()->id,
            is_string($filter) ? $filter : null);

        $fragment = $request->header('X-QQ-Review') === 'fragment';
        return response()->view($fragment ? 'member.quick-quizzes.partials.review' : 'member.quick-quizzes.review', $data)
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Vary', 'X-QQ-Review');
    }

    public function mark(Request $request, QuickQuizAttempt $attempt,
        QuickQuizAttemptAnswer $answer, QuickQuizReviewService $service): RedirectResponse
    {
        $service->setReviewed($attempt, $answer, (int) $request->user()->id, true);
        return $this->backToReview($attempt, $answer, $request, 'Ditandai sudah dibaca.');
    }

    public function unmark(Request $request, QuickQuizAttempt $attempt,
        QuickQuizAttemptAnswer $answer, QuickQuizReviewService $service): RedirectResponse
    {
        $service->setReviewed($attempt, $answer, (int) $request->user()->id, false);
        return $this->backToReview($attempt, $answer, $request, 'Tanda ulasan dibatalkan.');
    }

    private function backToReview(QuickQuizAttempt $attempt, QuickQuizAttemptAnswer $answer,
        Request $request, string $message): RedirectResponse
    {
        $filter = $request->input('filter', 'perlu');
        $filter = is_string($filter) && in_array($filter, QuickQuizReviewService::FILTERS, true)
            ? $filter : 'perlu';
        $target = \App\Support\PublicReference::url('member.quick-quizzes.review', ['attempt' => $attempt, 'filter' => $filter]);
        // Restrict the anchor to a database integer, not an untrusted URL fragment.
        return redirect()->to($target.'#qq-review-answer-'.(int) $answer->id)
            ->with('status', $message)
            ->header('Cache-Control', 'private, no-store');
    }
}
