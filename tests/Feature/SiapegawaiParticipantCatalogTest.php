<?php

namespace Tests\Feature;

use App\Models\{ClassPractice, ClassPracticeAttempt, TryoutAttempt, QuickQuizAttempt, User};
use App\Services\MemberTryoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\{MemberEntitlementFixture, ParticipantCatalogFixture};
use Tests\TestCase;

class SiapegawaiParticipantCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->withoutVite();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        config(['entitlement.qa_mode'=>true]);
        $f=MemberEntitlementFixture::build();
        $f['catalog']=ParticipantCatalogFixture::catalogs($f['cat'][3],$f['qq'][5],$f['admin']);
        return $f;
    }

    public function test_catalogs_separate_access_and_paginate_before_rendering(): void
    {
        $f=$this->fixture(); $this->actingAs($f['user']);
        foreach (['member.tryouts.index'=>'CAT','member.quick-quizzes.index'=>'QQ','member.classes.index'=>'Kelas'] as $route=>$label) {
            $first=$this->get(route($route))->assertOk()->assertSee('Tersedia untuk Anda')->assertSee('Paket lain (')->assertSee('Cari konten')
                ->assertDontSee('Katalog '.$label.' Paket 06');
            $available=$first->viewData('catalogAvailable'); $locked=$first->viewData('catalogLocked');
            $this->assertCount(12,$available->items()); $this->assertGreaterThan(12,$available->total());
            $document = new \DOMDocument(); @$document->loadHTML($first->getContent(), LIBXML_NONET);
            $xpath = new \DOMXPath($document);
            $this->assertSame(1,$xpath->query('//div[@data-catalog-controls]/nav')->length);
            $this->assertSame(1,$xpath->query('//div[@data-catalog-controls]/form[@method="GET"]//input[@type="search"]')->length);
            if ($label==='CAT') {
                $starts=$xpath->query('//form[@method="POST"][.//button[@type="submit" and @data-sg-variant="secondary"] and .//input[@name="_token"]]');
                $this->assertSame(12,$starts->length);
                foreach($starts as $start) $this->assertStringContainsString('Mulai tryout',$start->textContent);
            }
            if ($label==='Kelas') $this->assertSame(0,$xpath->query('//section[@data-catalog-group]//progress[@max="0"]')->length);
            $this->assertGreaterThan(4,$locked->total());
            $second=$this->get(route($route,['available_page'=>2]))->assertOk();
            $this->assertSame(2,$second->viewData('catalogAvailable')->currentPage());
            $this->assertEmpty(array_intersect($available->getCollection()->modelKeys(),$second->viewData('catalogAvailable')->getCollection()->modelKeys()));
            $this->get(route($route,['access'=>'paket-lain']))->assertOk()->assertSee('Tersedia di paket lain')->assertSee('Akses terkunci')->assertSee('Katalog '.$label.' Paket 06')->assertDontSee('Katalog '.$label.' Terbuka 13');
            $this->get(route($route,['q'=>'Terbuka 01']))->assertOk()->assertSee('Katalog '.$label.' Terbuka 01')->assertDontSee('Katalog '.$label.' Terbuka 02');
            $this->get(route($route,['q'=>'%']))->assertOk()->assertViewHas('catalogAvailable',fn($p)=>$p->total()===0);
        }
        // Resume can remain available even if entitlement classification changes after start.
        $active=app(MemberTryoutService::class)->start($f['user'],$f['cat'][3]);
        $f['cat'][3]->forceFill(['entitlement_access'=>'package'])->save();
        $this->get(route('member.tryouts.index'))->assertOk()->assertSeeInOrder(['Sesi sedang berjalan','Tersedia untuk Anda'])->assertSee(route('member.tryouts.take',$active));
        $this->assertSame('in_progress',$active->fresh()->status);
    }

    public function test_legacy_catalog_does_not_invent_package_locks_or_class_enrollment(): void
    {
        $f=$this->fixture(); config(['entitlement.qa_mode'=>false]); $this->actingAs($f['user']);
        $this->get(route('member.tryouts.index'))->assertOk()->assertViewHas('catalogLocked',fn($p)=>$p->total()===0);
        $this->get(route('member.quick-quizzes.index'))->assertOk()->assertViewHas('catalogLocked',fn($p)=>$p->total()===0);
        $this->get(route('member.classes.index'))->assertOk()->assertViewHas('catalogAvailable',fn($p)=>$p->total()===0)->assertViewHas('catalogLocked',fn($p)=>$p->total()===0);
    }

    public function test_history_filters_and_preview_preserve_all_attempts_and_ownership(): void
    {
        $f=$this->fixture(); $user=$f['user']; $class=$f['generalClass'];
        $practice=$class->practices()->create(['title'=>'Riwayat padat F6','duration_minutes'=>20,'max_attempts'=>16,'sort_order'=>1,'status'=>'published','published_at'=>now(),'created_by'=>$f['admin']->id]);
        $practice->items()->create($f['cat'][3]->items()->firstOrFail()->only(['question_version_id','sort_order','subject_code_snapshot','subject_name_snapshot','topic_name_snapshot']));
        ParticipantCatalogFixture::history($user,$f['catalog']['cat'],$f['catalog']['quiz'],$practice);
        $other=User::factory()->create(['role'=>'participant','status'=>'active']);
        ParticipantCatalogFixture::history($other,$f['catalog']['cat'],$f['catalog']['quiz'],$practice);
        $this->actingAs($user);
        foreach ([['member.tryouts.history',[],'history',10,'page'],['member.quick-quizzes.history',[],'attempts',15,'page'],['member.class-practices.index',[$class],'attempts',12,'history_page']] as [$route,$params,$key,$size,$page]) {
            $first=$this->get(route($route,$params))->assertOk(); $p=$first->viewData($key);
            $this->assertSame(16,$p->total()); $this->assertCount($size,$p->items());
            $document = new \DOMDocument(); @$document->loadHTML($first->getContent(), LIBXML_NONET);
            $xpath = new \DOMXPath($document);
            $this->assertSame($size,$xpath->query('//article[contains(concat(" ",normalize-space(@class)," ")," participant-history-row ")]')->length);
            $this->assertSame($size,$xpath->query('//article[contains(concat(" ",normalize-space(@class)," ")," participant-history-row ")]/a[contains(concat(" ",normalize-space(@class)," ")," sg-action-link ")]')->length);
            $this->assertTrue($p->getCollection()->every(fn($a)=>(int)$a->user_id===(int)$user->id));
            $second=$this->get(route($route,array_merge($params,[$page=>2])))->assertOk()->viewData($key);
            $this->assertSame(16-$size,$second->count());
            $filtered=$this->get(route($route,array_merge($params,['status'=>'selesai'])))->assertOk()->viewData($key);
            $this->assertSame(8,$filtered->total()); $this->assertTrue($filtered->getCollection()->every(fn($a)=>$a->status==='completed'));
        }
        $detail=$this->get(route('member.class-practices.show',[$class,$practice]))->assertOk()->assertSee('Lihat riwayat lengkap (16)')->assertSee('Batas percobaan tercapai');
        $this->assertCount(5,$detail->viewData('attempts')); $this->assertSame(16,$detail->viewData('attemptCount'));
        $history=$this->get(route('member.class-practices.index',['class'=>$class,'practice'=>$practice->id,'history_page'=>2]))->assertOk()->viewData('attempts');
        $this->assertSame(16,$history->total()); $this->assertCount(4,$history->items());
        $this->assertSame(16,ClassPracticeAttempt::query()->where('user_id',$user->id)->count());
        $this->assertSame(16,TryoutAttempt::query()->where('user_id',$user->id)->count());
        $this->assertSame(16,QuickQuizAttempt::query()->where('user_id',$user->id)->count());
    }
}
