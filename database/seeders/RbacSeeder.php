<?php
// =============================================================================
// RbacSeeder
//
// Isi tabel: roles, permissions, role_permissions
// Jalankan: php artisan db:seed --class=RbacSeeder
//
// Struktur permission: {resource}.{action}
//   Resource: dashboard, user, mahasiswa, dosen, prodi, matkul,
//             jadwal, ruangan, krs, nilai, khs, transkrip, laporan, setting
//   Action:   viewAny, view, create, update, delete, approve, export, print
// =============================================================================

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        // Clear permission cache
        Cache::forget('rbac_roles');
        Cache::forget('rbac_permissions');

        $this->seedRoles();
        $this->seedPermissions();
        $this->seedRolePermissions();
    }

    // ── 1. ROLES ─────────────────────────────────────────────────────────────
    private function seedRoles(): void
    {
        $roles = [
            [
                'name'         => 'super_admin',
                'display_name' => 'Super Admin',
                'description'  => 'Akses penuh ke seluruh sistem. Dapat mengelola role, user, dan konfigurasi sistem.',
                'color'        => '#7c3aed',   // ungu
                'is_system'    => true,
                'hierarchy'    => 1,
            ],
            [
                'name'         => 'admin_akademik',
                'display_name' => 'Admin Akademik',
                'description'  => 'Mengelola data akademik: mahasiswa, dosen, mata kuliah, jadwal, KRS, nilai.',
                'color'        => '#0369a1',   // biru
                'is_system'    => true,
                'hierarchy'    => 2,
            ],
            [
                'name'         => 'dosen',
                'display_name' => 'Dosen',
                'description'  => 'Input nilai, lihat daftar mahasiswa di kelas, kelola jadwal mengajar.',
                'color'        => '#059669',   // hijau
                'is_system'    => true,
                'hierarchy'    => 3,
            ],
            [
                'name'         => 'mahasiswa',
                'display_name' => 'Mahasiswa',
                'description'  => 'Isi KRS, lihat jadwal, lihat nilai, cetak KHS dan transkrip.',
                'color'        => '#d97706',   // kuning
                'is_system'    => true,
                'hierarchy'    => 4,
            ],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(['name' => $role['name']], $role + [
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    // ── 2. PERMISSIONS ───────────────────────────────────────────────────────
    private function seedPermissions(): void
    {
        // Format: [name, display_name, group, description]
        $permissions = [
            // ── DASHBOARD ──────────────────────────────────────────────────
            ['dashboard.view',                  'Lihat Dashboard',                   'dashboard', 'Akses halaman dashboard'],

            // ── USER MANAGEMENT ────────────────────────────────────────────
            ['user.viewAny',                    'Lihat Semua User',                  'user',      'Melihat daftar seluruh user sistem'],
            ['user.view',                       'Lihat Detail User',                 'user',      'Melihat detail profil user'],
            ['user.create',                     'Tambah User',                       'user',      'Membuat akun user baru'],
            ['user.update',                     'Edit User',                         'user',      'Mengubah data user'],
            ['user.delete',                     'Hapus User',                        'user',      'Menghapus user dari sistem'],
            ['user.activate',                   'Aktivasi/Nonaktifkan User',         'user',      'Mengubah status aktif user'],

            // ── ROLE & PERMISSION MANAGEMENT ───────────────────────────────
            ['role.viewAny',                    'Lihat Daftar Role',                 'role',      'Melihat semua role yang tersedia'],
            ['role.assign',                     'Assign Role ke User',               'role',      'Memberikan role ke user tertentu'],
            ['role.revoke',                     'Cabut Role dari User',              'role',      'Mencabut role dari user'],
            ['permission.manage',               'Kelola Permission',                 'role',      'Tambah/ubah/hapus permission di sistem'],

            // ── DATA MASTER: MAHASISWA ──────────────────────────────────────
            ['mahasiswa.viewAny',               'Lihat Semua Mahasiswa',             'mahasiswa', 'Melihat daftar seluruh mahasiswa'],
            ['mahasiswa.view',                  'Lihat Detail Mahasiswa',            'mahasiswa', 'Melihat profil mahasiswa'],
            ['mahasiswa.create',                'Tambah Mahasiswa',                  'mahasiswa', 'Mendaftarkan mahasiswa baru'],
            ['mahasiswa.update',                'Edit Data Mahasiswa',               'mahasiswa', 'Mengubah data mahasiswa'],
            ['mahasiswa.delete',                'Hapus Mahasiswa',                   'mahasiswa', 'Menghapus data mahasiswa'],
            ['mahasiswa.import',                'Import Data Mahasiswa',             'mahasiswa', 'Upload data mahasiswa via Excel/CSV'],
            ['mahasiswa.export',                'Export Data Mahasiswa',             'mahasiswa', 'Download data mahasiswa ke Excel'],
            ['mahasiswa.viewOwn',               'Lihat Profil Sendiri',              'mahasiswa', 'Mahasiswa melihat profilnya sendiri'],

            // ── DATA MASTER: DOSEN ─────────────────────────────────────────
            ['dosen.viewAny',                   'Lihat Semua Dosen',                 'dosen',     'Melihat daftar seluruh dosen'],
            ['dosen.view',                      'Lihat Detail Dosen',                'dosen',     'Melihat profil dosen'],
            ['dosen.create',                    'Tambah Dosen',                      'dosen',     'Mendaftarkan dosen baru'],
            ['dosen.update',                    'Edit Data Dosen',                   'dosen',     'Mengubah data dosen'],
            ['dosen.delete',                    'Hapus Dosen',                       'dosen',     'Menghapus data dosen'],
            ['dosen.viewOwn',                   'Lihat Profil Dosen Sendiri',        'dosen',     'Dosen melihat profilnya sendiri'],

            // ── DATA MASTER: PROGRAM STUDI & FAKULTAS ──────────────────────
            ['prodi.viewAny',                   'Lihat Program Studi',               'akademik',  'Melihat daftar program studi'],
            ['prodi.manage',                    'Kelola Program Studi',              'akademik',  'Tambah/ubah/hapus program studi'],
            ['fakultas.manage',                 'Kelola Fakultas',                   'akademik',  'Tambah/ubah/hapus fakultas'],
            ['tahun_akademik.manage',           'Kelola Tahun Akademik',             'akademik',  'Set tahun akademik dan periode KRS aktif'],

            // ── MATA KULIAH ────────────────────────────────────────────────
            ['matkul.viewAny',                  'Lihat Semua Mata Kuliah',           'matkul',    'Melihat katalog mata kuliah'],
            ['matkul.view',                     'Lihat Detail Mata Kuliah',          'matkul',    'Melihat detail mata kuliah'],
            ['matkul.create',                   'Tambah Mata Kuliah',                'matkul',    'Membuat mata kuliah baru'],
            ['matkul.update',                   'Edit Mata Kuliah',                  'matkul',    'Mengubah data mata kuliah'],
            ['matkul.delete',                   'Hapus Mata Kuliah',                 'matkul',    'Menghapus mata kuliah'],

            // ── KELAS ──────────────────────────────────────────────────────
            ['kelas.viewAny',                   'Lihat Semua Kelas',                 'kelas',     'Melihat semua kelas semester ini'],
            ['kelas.manage',                    'Kelola Kelas',                      'kelas',     'Buat/ubah/hapus kelas paralel'],
            ['kelas.viewOwn',                   'Lihat Kelas Saya',                  'kelas',     'Dosen melihat kelas yang diajarnya'],

            // ── JADWAL ────────────────────────────────────────────────────
            ['jadwal.viewAny',                  'Lihat Semua Jadwal',                'jadwal',    'Melihat seluruh jadwal kuliah'],
            ['jadwal.view',                     'Lihat Jadwal',                      'jadwal',    'Melihat jadwal (mahasiswa/dosen sendiri)'],
            ['jadwal.create',                   'Buat Jadwal',                       'jadwal',    'Membuat jadwal kuliah baru'],
            ['jadwal.update',                   'Edit Jadwal',                       'jadwal',    'Mengubah jadwal kuliah'],
            ['jadwal.delete',                   'Hapus Jadwal',                      'jadwal',    'Menghapus jadwal kuliah'],

            // ── RUANGAN ───────────────────────────────────────────────────
            ['ruangan.viewAny',                 'Lihat Semua Ruangan',               'ruangan',   'Melihat daftar ruangan'],
            ['ruangan.manage',                  'Kelola Ruangan',                    'ruangan',   'Tambah/ubah/hapus data ruangan'],

            // ── KRS ───────────────────────────────────────────────────────
            ['krs.viewAny',                     'Lihat Semua KRS',                   'krs',       'Melihat KRS seluruh mahasiswa'],
            ['krs.viewOwn',                     'Lihat KRS Sendiri',                 'krs',       'Mahasiswa melihat KRS miliknya'],
            ['krs.create',                      'Isi KRS',                           'krs',       'Mahasiswa mengisi KRS semester ini'],
            ['krs.update',                      'Edit KRS',                          'krs',       'Ubah mata kuliah di KRS (saat periode tambah-batal)'],
            ['krs.delete',                      'Batalkan Mata Kuliah KRS',          'krs',       'Membatalkan matkul dari KRS'],
            ['krs.approve',                     'Setujui KRS',                       'krs',       'Dosen PA atau admin menyetujui KRS'],
            ['krs.reject',                      'Tolak KRS',                         'krs',       'Dosen PA atau admin menolak KRS'],
            ['krs.viewMahasiswaBimbingan',      'Lihat KRS Mahasiswa Bimbingan',     'krs',       'Dosen PA melihat KRS mahasiswa bimbingannya'],
            ['krs.export',                      'Export Rekap KRS',                  'krs',       'Download rekap KRS ke Excel'],

            // ── NILAI ─────────────────────────────────────────────────────
            ['nilai.viewAny',                   'Lihat Semua Nilai',                 'nilai',     'Melihat nilai seluruh mahasiswa'],
            ['nilai.viewOwn',                   'Lihat Nilai Sendiri',               'nilai',     'Mahasiswa melihat nilainya sendiri'],
            ['nilai.viewKelas',                 'Lihat Nilai Per Kelas',             'nilai',     'Dosen melihat nilai mahasiswa di kelasnya'],
            ['nilai.input',                     'Input Nilai',                       'nilai',     'Dosen menginput nilai per komponen'],
            ['nilai.update',                    'Edit Nilai',                        'nilai',     'Mengubah nilai yang sudah diinput'],
            ['nilai.finalize',                  'Finalisasi Nilai',                  'nilai',     'Mengunci nilai sehingga tidak bisa diubah'],
            ['nilai.export',                    'Export Nilai',                      'nilai',     'Download nilai ke Excel/PDF'],
            ['nilai.adminOverride',             'Override Nilai (Admin)',             'nilai',     'Admin mengubah nilai yang sudah difinalisasi'],

            // ── KHS ───────────────────────────────────────────────────────
            ['khs.viewOwn',                     'Lihat KHS Sendiri',                 'khs',       'Mahasiswa melihat KHS semester ini'],
            ['khs.viewAll',                     'Lihat KHS Semua Mahasiswa',         'khs',       'Admin/dosen PA melihat KHS mahasiswa'],
            ['khs.print',                       'Cetak KHS',                         'khs',       'Cetak KHS ke PDF'],

            // ── TRANSKRIP ─────────────────────────────────────────────────
            ['transkrip.viewOwn',               'Lihat Transkrip Sendiri',           'transkrip', 'Mahasiswa melihat transkrip nilai kumulatif'],
            ['transkrip.viewAll',               'Lihat Transkrip Semua Mahasiswa',   'transkrip', 'Admin melihat transkrip mahasiswa mana saja'],
            ['transkrip.print',                 'Cetak Transkrip',                   'transkrip', 'Cetak transkrip ke PDF'],
            ['transkrip.printAll',              'Cetak Transkrip (Bulk)',             'transkrip', 'Cetak transkrip banyak mahasiswa sekaligus'],

            // ── LAPORAN ───────────────────────────────────────────────────
            ['laporan.akademik',                'Laporan Akademik',                  'laporan',   'Akses laporan akademik (IPK, kelulusan, dll)'],
            ['laporan.krs',                     'Laporan Rekapitulasi KRS',          'laporan',   'Laporan jumlah peserta per mata kuliah'],
            ['laporan.nilai',                   'Laporan Distribusi Nilai',          'laporan',   'Laporan distribusi nilai (A,B,C,D,E) per matkul'],

            // ── PENGUMUMAN / NOTIFIKASI ────────────────────────────────────
            ['pengumuman.create',               'Buat Pengumuman',                   'pengumuman','Membuat pengumuman untuk mahasiswa/dosen'],
            ['pengumuman.viewAny',              'Lihat Pengumuman',                  'pengumuman','Melihat semua pengumuman'],

            // ── SETTING SISTEM ─────────────────────────────────────────────
            ['setting.view',                    'Lihat Pengaturan',                  'setting',   'Melihat konfigurasi sistem'],
            ['setting.update',                  'Ubah Pengaturan Sistem',            'setting',   'Mengubah konfigurasi dan parameter sistem'],
            ['setting.audit_log',               'Lihat Audit Log',                   'setting',   'Melihat log aktivitas seluruh user'],
        ];

        foreach ($permissions as [$name, $displayName, $group, $description]) {
            DB::table('permissions')->updateOrInsert(['name' => $name], [
                'display_name' => $displayName,
                'group'        => $group,
                'description'  => $description,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    // ── 3. ROLE PERMISSIONS ───────────────────────────────────────────────────
    private function seedRolePermissions(): void
    {
        // ─────────────────────────────────────────────────────────────────────
        // SUPER ADMIN → SEMUA permission
        // ─────────────────────────────────────────────────────────────────────
        $superAdminRole = DB::table('roles')->where('name', 'super_admin')->value('id');
        $allPermissionIds = DB::table('permissions')->pluck('id');

        DB::table('role_permissions')->where('role_id', $superAdminRole)->delete();
        $inserts = $allPermissionIds->map(fn($pid) => [
            'role_id'       => $superAdminRole,
            'permission_id' => $pid,
            'granted_at'    => now(),
        ])->toArray();
        DB::table('role_permissions')->insert($inserts);

        // ─────────────────────────────────────────────────────────────────────
        // ADMIN AKADEMIK → Kelola data akademik, approve KRS, laporan
        // TIDAK bisa: kelola role/permission, setting sistem
        // ─────────────────────────────────────────────────────────────────────
        $adminRole = DB::table('roles')->where('name', 'admin_akademik')->value('id');
        $adminPermissions = [
            'dashboard.view',
            // User (terbatas)
            'user.viewAny', 'user.view', 'user.create', 'user.update', 'user.activate',
            // Mahasiswa
            'mahasiswa.viewAny', 'mahasiswa.view', 'mahasiswa.create',
            'mahasiswa.update', 'mahasiswa.delete', 'mahasiswa.import', 'mahasiswa.export',
            // Dosen
            'dosen.viewAny', 'dosen.view', 'dosen.create', 'dosen.update', 'dosen.delete',
            // Akademik
            'prodi.viewAny', 'prodi.manage', 'fakultas.manage', 'tahun_akademik.manage',
            // Mata Kuliah
            'matkul.viewAny', 'matkul.view', 'matkul.create', 'matkul.update', 'matkul.delete',
            // Kelas & Jadwal
            'kelas.viewAny', 'kelas.manage',
            'jadwal.viewAny', 'jadwal.view', 'jadwal.create', 'jadwal.update', 'jadwal.delete',
            // Ruangan
            'ruangan.viewAny', 'ruangan.manage',
            // KRS (approve/reject adalah fungsi utama admin akademik)
            'krs.viewAny', 'krs.approve', 'krs.reject', 'krs.export',
            // Nilai (view only, tidak bisa input)
            'nilai.viewAny', 'nilai.viewKelas', 'nilai.export', 'nilai.adminOverride',
            // KHS & Transkrip
            'khs.viewAll', 'khs.print',
            'transkrip.viewAll', 'transkrip.print', 'transkrip.printAll',
            // Laporan
            'laporan.akademik', 'laporan.krs', 'laporan.nilai',
            // Pengumuman
            'pengumuman.create', 'pengumuman.viewAny',
            // Setting (view only)
            'setting.view', 'setting.audit_log',
        ];
        $this->assignPermissionsToRole($adminRole, $adminPermissions);

        // ─────────────────────────────────────────────────────────────────────
        // DOSEN → Input nilai, lihat kelas sendiri, approve KRS bimbingan
        // ─────────────────────────────────────────────────────────────────────
        $dosenRole = DB::table('roles')->where('name', 'dosen')->value('id');
        $dosenPermissions = [
            'dashboard.view',
            // Profil sendiri
            'dosen.viewOwn',
            // Mahasiswa (lihat saja, untuk keperluan bimbingan)
            'mahasiswa.view',
            // Kelas & Jadwal
            'kelas.viewOwn',
            'jadwal.view',
            // KRS (approve/reject bimbingannya sebagai dosen PA)
            'krs.viewMahasiswaBimbingan', 'krs.approve', 'krs.reject',
            // Nilai (core function dosen)
            'nilai.viewKelas', 'nilai.input', 'nilai.update', 'nilai.finalize', 'nilai.export',
            // KHS: bisa lihat mahasiswa bimbingan
            'khs.viewAll',
            // Laporan nilai kelasnya
            'laporan.nilai',
            // Pengumuman
            'pengumuman.viewAny',
            // Mata kuliah (katalog saja)
            'matkul.viewAny', 'matkul.view',
        ];
        $this->assignPermissionsToRole($dosenRole, $dosenPermissions);

        // ─────────────────────────────────────────────────────────────────────
        // MAHASISWA → KRS, nilai sendiri, KHS, transkrip
        // ─────────────────────────────────────────────────────────────────────
        $mahasiswaRole = DB::table('roles')->where('name', 'mahasiswa')->value('id');
        $mahasiswaPermissions = [
            'dashboard.view',
            // Profil sendiri
            'mahasiswa.viewOwn',
            // Catalog
            'matkul.viewAny', 'matkul.view',
            'jadwal.view',
            // KRS (isi, lihat, batalkan matkul)
            'krs.viewOwn', 'krs.create', 'krs.update', 'krs.delete',
            // Nilai sendiri
            'nilai.viewOwn',
            // KHS & Transkrip
            'khs.viewOwn', 'khs.print',
            'transkrip.viewOwn', 'transkrip.print',
            // Pengumuman
            'pengumuman.viewAny',
        ];
        $this->assignPermissionsToRole($mahasiswaRole, $mahasiswaPermissions);

        $this->command->info('✓ RBAC seeder selesai.');
        $this->command->table(
            ['Role', 'Jumlah Permission'],
            DB::table('role_permissions')
                ->join('roles', 'roles.id', '=', 'role_permissions.role_id')
                ->selectRaw('roles.display_name, COUNT(*) as total')
                ->groupBy('roles.id', 'roles.display_name')
                ->get()
                ->map(fn($r) => [$r->display_name, $r->total])
                ->toArray()
        );
    }

    private function assignPermissionsToRole(int $roleId, array $permissionNames): void
    {
        $permissionIds = DB::table('permissions')
            ->whereIn('name', $permissionNames)
            ->pluck('id');

        DB::table('role_permissions')->where('role_id', $roleId)->delete();

        $inserts = $permissionIds->map(fn($pid) => [
            'role_id'       => $roleId,
            'permission_id' => $pid,
            'granted_at'    => now(),
        ])->toArray();

        DB::table('role_permissions')->insert($inserts);
    }
}
