<?php
namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SiapegawaiAdminActionContractTest extends TestCase
{
    public function test_canonical_components_preserve_button_and_link_semantics(): void
    {
        $html = Blade::render('<x-sg.button variant="primary" :disabled="true" data-contract>Save</x-sg.button><x-sg.button variant="destructive">Arsipkan</x-sg.button><x-sg.action-link href="/admin" :arrow="true">Kelola</x-sg.action-link>');
        $this->assertStringContainsString('sg-button--primary',$html);
        $this->assertStringContainsString('sg-button--destructive',$html);
        $this->assertStringContainsString('data-sg-confirm-action',$html);
        $this->assertMatchesRegularExpression('/<button\b(?=[^>]*\bdisabled\b)(?=[^>]*data-contract)[^>]*>/',$html);
        $this->assertStringContainsString('href="/admin"',$html);
        $this->assertStringContainsString('sg-action-link',$html);
        $this->assertStringContainsString('→',$html);

        // Bound URLs must be escaped exactly once. Double encoding loses query keys on click.
        $url = '/admin/kelas/1/edit?tab=materials&material=5';
        foreach (['button','action-link'] as $component) {
            $markup = Blade::render('<x-sg.'.$component.' :href="$url">Edit</x-sg.'.$component.'>', compact('url'));
            $this->assertStringContainsString('href="/admin/kelas/1/edit?tab=materials&amp;material=5"', $markup);
            $this->assertStringNotContainsString('&amp;amp;material', $markup);
        }

        // The email test button uses a bound boolean, never a raw attribute fragment.
        foreach ([false, true] as $smtpReady) {
            foreach ([false, true] as $testRecipientReady) {
                $emailButton = Blade::render(
                    '<x-sg.button variant="primary" type="submit" :disabled="!($smtpReady && $testRecipientReady)">Kirim satu email uji</x-sg.button>',
                    compact('smtpReady', 'testRecipientReady')
                );
                $this->assertMatchesRegularExpression('/<button\b[^>]*>/', $emailButton);
                $this->assertSame(!($smtpReady && $testRecipientReady), preg_match('/<button\b[^>]*\sdisabled(?:\s|=|>)/', $emailButton) === 1);
            }
        }
    }
    public function test_admin_page_command_markup_uses_canonical_components(): void
    {
        $root = resource_path('views');
        $files = [];
        foreach (['admin','questions/admin'] as $directory) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/'.$directory,\FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->isFile() && str_ends_with($file->getFilename(),'.blade.php')) $files[]=$file->getPathname();
            }
        }
        foreach (['dashboard/admin.blade.php','layouts/admin.blade.php','registrations/index.blade.php','registrations/show.blade.php'] as $file) $files[]=$root.'/'.$file;
        $this->assertGreaterThan(45,count($files));
        foreach ($files as $file) {
            $content=file_get_contents($file);
            $this->assertDoesNotMatchRegularExpression('~<(?:a|button)\b[^>]*\bclass="[^"]*\bbutton-(?:primary|outline)\b~s',$content,$file);
        }
    }
}
