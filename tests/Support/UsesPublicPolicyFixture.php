<?php
namespace Tests\Support;

use App\Services\PublicPolicyService;

trait UsesPublicPolicyFixture
{
    private function approvedPolicies(): void
    {
        $service=new PublicPolicyService(base_path('tests/Fixtures/PublicPolicies'));
        $this->app->instance(PublicPolicyService::class,$service);
        $privacy=$service->document('privacy');$terms=$service->document('terms');
        config(['siapegawai.privacy_approved'=>true,'siapegawai.terms_approved'=>true,
            'siapegawai.privacy_version'=>$privacy['version'],'siapegawai.terms_version'=>$terms['version'],
            'siapegawai.policy_approval_digest'=>$service->approvalDigest($privacy,$terms)]);
    }
    private function policyBinding(): ?string
    {
        $service=app(PublicPolicyService::class);$pair=$service->currentPair();
        return $pair ? $service->binding($pair) : null;
    }
}
