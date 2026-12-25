<?php

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Services\MenuService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pastikan permission khusus admin untuk Sertifikat & Kursus tersedia
        $sertifikatManage = Permission::updateOrCreate(
            ['name' => 'sertifikat.manage'],
            [
                'guard_name' => 'web',
                'display_name' => 'Manajemen Sertifikat (Admin)',
                'description' => 'Akses penuh halaman admin sertifikat, generate massal, template, dan editor layout.',
            ]
        );

        $kursusManage = Permission::updateOrCreate(
            ['name' => 'kursus.manage'],
            [
                'guard_name' => 'web',
                'display_name' => 'Manajemen Kursus & Pelatihan (Admin)',
                'description' => 'Akses penuh halaman admin kursus/pelatihan, peserta, kelulusan, dan penerbitan sertifikat kursus.',
            ]
        );

        $permPortal = Permission::firstOrCreate(
            ['name' => 'sertifikasi.portal'],
            [
                'guard_name' => 'web',
                'display_name' => 'Akses Portal Sertifikasi Wasit & Pelatih',
            ]
        );

        // 2. Berikan permission admin hanya ke role superadmin
        $superadminRole = Role::where('name', 'superadmin')->first();
        $superadminUserIds = [];
        if ($superadminRole) {
            foreach ([$sertifikatManage->id, $kursusManage->id] as $permId) {
                DB::table('core_role_has_permissions')->updateOrInsert([
                    'permission_id' => $permId,
                    'role_id' => $superadminRole->id,
                ]);
            }

            $superadminUserIds = DB::table('core_model_has_roles')
                ->where('role_id', $superadminRole->id)
                ->where('model_type', 'App\\Models\\User')
                ->pluck('model_id')
                ->all();
        }

        // Pastikan wasit & pelatih tetap punya akses portal peserta
        foreach (['wasit', 'pelatih'] as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if ($role) {
                DB::table('core_role_has_permissions')->updateOrInsert([
                    'permission_id' => $permPortal->id,
                    'role_id' => $role->id,
                ]);
            }
        }

        // 3. Cabut sertifikat.view dari role non-superadmin & direct permission user non-superadmin
        $sertifikatView = Permission::where('name', 'sertifikat.view')->first();
        if ($sertifikatView) {
            $nonAdminRoleIds = Role::where('name', '!=', 'superadmin')->pluck('id')->all();
            if (!empty($nonAdminRoleIds)) {
                DB::table('core_role_has_permissions')
                    ->where('permission_id', $sertifikatView->id)
                    ->whereIn('role_id', $nonAdminRoleIds)
                    ->delete();
            }

            $directQuery = DB::table('core_model_has_permissions')
                ->where('permission_id', $sertifikatView->id);
            if (!empty($superadminUserIds)) {
                $directQuery->whereNotIn('model_id', $superadminUserIds);
            }
            $directQuery->delete();
        }

        // 4. Perbaiki permission_key pada core_menus agar menu admin tidak bocor ke user biasa
        $allMenus = Menu::all();
        foreach ($allMenus as $menu) {
            $route = strtolower((string) $menu->route_name);
            $url = strtolower((string) $menu->url);
            $title = strtolower(trim((string) $menu->title));
            $currentPerm = $menu->permission_key;
            $newPerm = $currentPerm;

            if (
                str_starts_with($route, 'sertifikat.admin.')
                || str_starts_with($url, '/admin/sertifikat')
                || str_contains($title, 'manajemen sertifikat')
            ) {
                $newPerm = 'sertifikat.manage';
            } elseif (
                str_starts_with($route, 'kursus.admin.')
                || str_starts_with($url, '/admin/kursus')
                || str_contains($title, 'manajemen kursus')
            ) {
                $newPerm = 'kursus.manage';
            } elseif (str_starts_with($route, 'master.menus.') || str_starts_with($url, '/master/menus')) {
                $newPerm = 'menu.manage';
            } elseif (str_starts_with($route, 'master.kyc.') || str_starts_with($url, '/master/kyc')) {
                $newPerm = 'kyc.verify';
            } elseif (
                in_array($route, ['master.users', 'master.users.create', 'master.admin_tim'], true)
                || str_starts_with($route, 'master.users.')
                || str_starts_with($route, 'master.permissions.')
                || str_starts_with($url, '/master/users')
                || str_starts_with($url, '/master/admin-tim')
            ) {
                $newPerm = 'user.manage';
            } elseif (str_starts_with($route, 'master.') || str_starts_with($url, '/master/')) {
                if (empty($currentPerm) || $currentPerm === 'sertifikat.view') {
                    $newPerm = 'master.data';
                }
            } elseif (str_starts_with($route, 'personel.') || str_starts_with($url, '/personel/')) {
                if (empty($currentPerm) || $currentPerm === 'sertifikat.view') {
                    $newPerm = 'personel.manage';
                }
            } elseif (str_starts_with($route, 'audit-logs.') || str_starts_with($url, '/audit-logs')) {
                $newPerm = 'audit.view';
            } elseif (str_starts_with($route, 'kejuaraan.') || str_starts_with($url, '/kejuaraan/')) {
                if (empty($currentPerm) || $currentPerm === 'sertifikat.view') {
                    $newPerm = 'kejuaraan.manage';
                }
            } elseif ($route === 'sertifikasi.portal' || str_starts_with($url, '/sertifikasi-saya')) {
                $newPerm = 'sertifikasi.portal';
            } elseif ($menu->parent_id === null && (empty($currentPerm) || $currentPerm === 'sertifikat.view')) {
                if (str_contains($title, 'master data')) {
                    $newPerm = 'master.data';
                } elseif (str_contains($title, 'database personel')) {
                    $newPerm = 'personel.manage';
                } elseif (str_contains($title, 'sistem & akses')) {
                    $newPerm = 'user.manage';
                }
            }

            if ($newPerm !== $currentPerm) {
                $menu->permission_key = $newPerm;
                $menu->save();
            }
        }

        // Bersihkan sisa menu yang masih memakai sertifikat.view berdasarkan induk/anaknya
        $remainingRoots = Menu::whereNull('parent_id')
            ->where('permission_key', 'sertifikat.view')
            ->with('children')
            ->get();

        foreach ($remainingRoots as $root) {
            $childPerms = $root->children->pluck('permission_key')->filter()->unique()->values();
            if ($childPerms->contains('kursus.manage')) {
                $root->permission_key = 'kursus.manage';
            } elseif ($childPerms->contains('sertifikat.manage')) {
                $root->permission_key = 'sertifikat.manage';
            } else {
                $root->permission_key = 'sertifikat.manage';
            }
            $root->save();
        }

        $remainingChildren = Menu::whereNotNull('parent_id')
            ->where('permission_key', 'sertifikat.view')
            ->with('parent')
            ->get();

        foreach ($remainingChildren as $child) {
            $child->permission_key = $child->parent?->permission_key ?: 'sertifikat.manage';
            $child->save();
        }

        // 5. Invalidasi cache navigasi menu di semua user
        MenuService::clearCache();
    }

    public function down(): void
    {
        Menu::whereIn('permission_key', ['sertifikat.manage', 'kursus.manage'])
            ->update(['permission_key' => 'sertifikat.view']);

        MenuService::clearCache();
    }
};
