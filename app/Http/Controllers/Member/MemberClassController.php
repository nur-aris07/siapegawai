<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\ClassEnrollment;
use App\Models\LearningClass;
use App\Models\LearningMaterial;
use App\Services\MemberLearningProgressService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberClassController extends Controller
{
    public function index(Request $request, MemberLearningProgressService $service): View
    {
        $user=$request->user();
        $entitlement = app(\App\Services\MemberEntitlementService::class);
        $enabled=$entitlement->enabled();
        $available=$entitlement->classQuery($user);
        if (!$enabled) $available->orderByDesc(ClassEnrollment::query()->select('approved_at')->whereColumn('class_id','classes.id')->where('user_id',$user->id)->where('status','active')->limit(1));
        $available->orderByDesc('id');
        $locked=LearningClass::query()->orderByDesc('id');
        if ($enabled) {
            $locked->where('status','open')->where('entitlement_access','package')->whereNull('capacity')->whereDoesntHave('enrollments',fn($e)=>$e->where('user_id',$user->id))
                ->whereNotIn('id',$entitlement->classQuery($user)->select('id'));
        } else $locked->whereRaw('1 = 0');
        $active=\App\Models\ClassPracticeAttempt::query()->where('user_id',$user->id)->where('status','in_progress')->where('expires_at','>',now())
            ->whereHas('practice',fn($q)=>$q->whereIn('class_id',$entitlement->classQuery($user)->select('id')))
            ->with('practice:id,class_id,title')->latest('id')->paginate(12,['*'],'active_page')->withQueryString();
        $data=\App\Services\ParticipantCatalog::pages($request,$available,$locked,fn($q,$term)=>$q->where(fn($p)=>$p->where(fn($n)=>\App\Services\ParticipantCatalog::match($n,'title',$term))->orWhere(fn($n)=>\App\Services\ParticipantCatalog::match($n,'slug',$term))));
        $progress=$service->summaries($data['catalogAvailable']->getCollection()->modelKeys(),(int)$user->id);
        return view('member.classes.index',$data+compact('progress','enabled','active'));
    }

    public function show(Request $request, LearningClass $class, MemberLearningProgressService $service): View
    {
        $this->assertEnrolled($class, (int) $request->user()->id);

        $materials = $class->materials()->where('status', 'published')
            ->with(['chapter', 'mediaAssets', 'completions' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->withCount(['completions as completed_by_me_count' => fn ($query) =>
                $query->where('user_id', $request->user()->id)])
            ->orderBy('sort_order')->orderBy('id')->get();
        $progress = $service->summaries([(int) $class->id], (int) $request->user()->id)[$class->id];

        return view('member.classes.show', ['learningClass' => $class, 'materials' => $materials, 'progress' => $progress]);
    }

    public function complete(Request $request, LearningClass $class, LearningMaterial $material): RedirectResponse
    {
        // URL identifiers cannot grant access; every write requires a live enrollment.
        abort_unless((int) $material->class_id === (int) $class->id, 404);
        $userId = (int) $request->user()->id;

        DB::transaction(function () use ($class, $material, $userId): void {
            app(\App\Services\MemberEntitlementService::class)->assertClassAccess((int)$class->id,$userId,true);

            $published = LearningMaterial::query()->whereKey($material->id)
                ->where('class_id', $class->id)->where('status', 'published')->sharedLock()->first(['id', 'published_version_number']);
            abort_unless($published, 404);

            $now = now();
            // Unique (user_id, material_id) makes double clicks and retries idempotent.
            DB::table('learning_material_progress')->insertOrIgnore([
                'user_id' => $userId,
                'material_id' => $material->id,
                'completed_version_number' => max(1, (int) $published->published_version_number),
                'completed_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }, 3);

        return \App\Support\PublicReference::redirect('member.classes.show', $class)->with('success', 'Materi ditandai selesai. Progres belajar tersimpan.');
    }

    private function assertEnrolled(LearningClass $class, int $userId): void
    {
        app(\App\Services\MemberEntitlementService::class)->assertClassAccess((int)$class->id,$userId);
    }
}
