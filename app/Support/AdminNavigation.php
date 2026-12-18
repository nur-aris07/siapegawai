<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Presentation-only navigation map. Authorization stays in route middleware and controllers.
 * All destinations are existing parameter-free named GET routes; editor family routes only
 * determine active state, and must never be linked globally.
 */
final class AdminNavigation
{
    public static function definition(): array
    {
        return [
            ['type' => 'link', 'id' => 'dashboard', 'label' => 'Ringkasan', 'icon' => 'chart-bar', 'route' => 'admin.dashboard', 'matches' => ['admin.dashboard']],
            ['type' => 'group', 'id' => 'people', 'label' => 'Manajemen Pengguna', 'icon' => 'users', 'items' => [
                ['label' => 'Direktori Peserta', 'icon' => 'users', 'route' => 'admin.participants.index', 'matches' => ['admin.participants.*', 'registration.*']],
                ['label'=>'Feedback masuk','icon'=>'info','route'=>'admin.feedback.index','matches'=>['admin.feedback.*'],'support_only'=>true],
                ['label'=>'Administrator','icon'=>'users','route'=>'admin.administrators.index','matches'=>['admin.administrators.*'],'role'=>'superadmin'],
                ['label' => 'Pengajuan Paket', 'icon' => 'clipboard', 'route' => 'admin.packages.requests', 'matches' => ['admin.packages.requests*'], 'role' => 'superadmin'],
            ]],
            ['type' => 'group', 'id' => 'questions', 'label' => 'Bank Soal', 'icon' => 'book', 'items' => [
                ['label' => 'Bank Soal', 'icon' => 'book', 'route' => 'questions.admin.index', 'matches' => ['questions.admin.*']],
                ['label' => 'Kategori & Topik', 'icon' => 'book', 'route' => 'subjects.admin.index', 'matches' => ['subjects.admin.*']],
                ['label' => 'Impor Soal', 'icon' => 'clipboard', 'route' => 'questions.import.index', 'matches' => ['questions.import.*']],
                ['label' => 'QC Workspace', 'icon' => 'clipboard', 'route' => 'questions.qc.index', 'matches' => ['questions.qc.*']],
            ]],
            ['type' => 'group', 'id' => 'learning', 'label' => 'Program Belajar', 'icon' => 'graduation-cap', 'items' => [
                ['label' => 'Template Tryout', 'icon' => 'clipboard', 'route' => 'tryouts.admin.index', 'matches' => ['tryouts.admin.*']],
                ['label' => 'Quiz Kilat', 'icon' => 'clipboard', 'route' => 'admin.quick-quizzes.index', 'matches' => ['admin.quick-quizzes.*']],
                ['label' => 'Kelas & Materi', 'icon' => 'book', 'route' => 'admin.classes.index', 'matches' => ['admin.classes.*', 'admin.class-practices.*']],
                ['label' => 'Klasifikasi Konten', 'icon' => 'clipboard', 'route' => 'admin.learning.content-access', 'matches' => ['admin.learning.content-access*'], 'role' => 'superadmin', 'qa_only' => true],
            ]],
            ['type' => 'group', 'id' => 'packages', 'label' => 'Paket & Kuota', 'icon' => 'package', 'items' => [
                ['label' => 'Katalog Paket', 'icon' => 'book', 'route' => 'admin.packages.index', 'matches' => ['admin.packages.index','admin.packages.store','admin.packages.show','admin.packages.ordering*','admin.packages.preview','admin.packages.draft.*','admin.packages.revision','admin.packages.publish','admin.packages.discard','admin.packages.availability','admin.packages.content-access*'], 'role' => 'superadmin'],
                ['label' => 'Manfaat Quiz Kilat', 'icon' => 'clipboard', 'route' => 'admin.qq-quota.index', 'matches' => ['admin.qq-quota.*'], 'role' => 'superadmin'],
            ]],
            ['type' => 'group', 'id' => 'system', 'label' => 'Pengaturan Sistem', 'icon' => 'settings', 'items' => [
                ['label' => 'Pengaturan Website', 'icon' => 'settings', 'route' => 'admin.site-settings.index', 'matches' => ['admin.site-settings.*'], 'role' => 'superadmin'],
                ['label' => 'Konten Publik', 'icon' => 'book', 'route' => 'admin.public-content.index', 'matches' => ['admin.public-content.*'], 'role' => 'superadmin'],
                ['label' => 'Email & SMTP', 'icon' => 'info', 'route' => 'admin.account-emails.index', 'matches' => ['admin.account-emails.*'], 'role' => 'superadmin'],
            ]],
            ['type' => 'link', 'id' => 'security', 'label' => 'Keamanan Akun', 'icon' => 'shield-check', 'route' => 'admin.security.edit', 'matches' => ['admin.security.*']],
        ];
    }

    public static function forUser(User $user, ?string $routeName): array
    {
        $navigation = [];
        foreach (self::definition() as $entry) {
            if (($entry['role'] ?? null) && $entry['role'] !== $user->role) {
                continue;
            }
            if ($entry['type'] === 'group') {
                $visible = [];
                foreach ($entry['items'] as $item) {
                    if (($item['role'] ?? null) && $item['role'] !== $user->role) {
                        continue;
                    }
                    if (($item['qa_only'] ?? false) && !app(\App\Services\MemberEntitlementService::class)->enabled()) continue;
                    if (($item['support_only'] ?? false) && !app(\App\Services\SupportAvailability::class)->admin($user)) continue;
                    $item['active'] = self::matches($routeName, $item['matches']);
                    $item['exact'] = $routeName === $item['route'];
                    $visible[] = $item;
                }
                if ($visible === []) {
                    continue;
                }
                $entry['items'] = $visible;
                $entry['active'] = collect($visible)->contains('active', true);
            } else {
                $entry['active'] = self::matches($routeName, $entry['matches']);
                $entry['exact'] = $routeName === $entry['route'];
            }
            $navigation[] = $entry;
        }
        return $navigation;
    }

    private static function matches(?string $routeName, array $patterns): bool
    {
        if (! $routeName) {
            return false;
        }
        foreach ($patterns as $pattern) {
            if (Str::is($pattern, $routeName)) {
                return true;
            }
        }
        return false;
    }
}
