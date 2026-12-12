<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PasswordSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropAllTables();

        $migrations = [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_10_19_164559_add_role_to_users_table.php',
            'database/migrations/2026_11_08_151601_add_status_to_users_table.php',
            'database/migrations/2026_11_21_093834_add_session_id_to_users_table.php',
        ];

        foreach ($migrations as $file) {
            (require base_path($file))->up();
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('unit', 50)->default('umum')->after('role');
        });

        (require base_path('database/migrations/2026_11_26_000000_add_activation_columns_to_users_table.php'))->up();

        Schema::create('pertanyaans', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });

        (require base_path('database/migrations/2026_11_21_150100_create_notifikasis_table.php'))->up();
    }

    public function test_guest_cannot_access_password_settings(): void
    {
        $this->get(route('pengaturan.password'))->assertRedirect('/login');
        $this->put(route('pengaturan.password.update'), [
            'current_password' => 'password123',
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect('/login');
    }

    public function test_all_roles_can_open_password_settings_and_login_with_new_password(): void
    {
        $rolesAndRoutes = [
            'data_entry' => 'pertanyaan.index',
            'validator' => 'validator.index',
            'super_admin' => 'superadmin.laporan',
        ];

        foreach ($rolesAndRoutes as $role => $dashboardRoute) {
            $email = "{$role}@ubaya.ac.id";
            $user = User::create([
                'name' => "User {$role}",
                'email' => $email,
                'password' => Hash::make('PasswordLama123'),
                'role' => $role,
                'unit' => 'umum',
                'status' => User::STATUS_AKTIF,
            ]);

            // Login terlebih dahulu agar session_id tercatat di DB
            $loginResponse = $this->post('/login', [
                'email' => $email,
                'password' => 'PasswordLama123',
            ]);
            $loginResponse->assertRedirect(route($dashboardRoute));
            $sessionCookie = $loginResponse->getCookie(config('session.cookie'), false);

            // Buka halaman pengaturan ganti password
            $page = $this->withUnencryptedCookie(config('session.cookie'), $sessionCookie->getValue())
                ->get(route('pengaturan.password'));
            $page->assertStatus(200);
            $page->assertSee('Ganti Password');
            $page->assertSee(route('pengaturan.password'));

            // Ganti password
            $update = $this->withUnencryptedCookie(config('session.cookie'), $sessionCookie->getValue())
                ->put(route('pengaturan.password.update'), [
                    'current_password' => 'PasswordLama123',
                    'password' => 'PasswordBaru456',
                    'password_confirmation' => 'PasswordBaru456',
                ]);
            $update->assertRedirect(route('pengaturan.password'));
            $update->assertSessionHas('sukses');

            $user->refresh();
            $this->assertTrue(Hash::check('PasswordBaru456', $user->password));

            // Logout dengan cookie sesi terbaru setelah regenerate()
            $newCookie = $update->getCookie(config('session.cookie'), false);
            $this->withUnencryptedCookie(config('session.cookie'), $newCookie->getValue())
                ->get('/logout')
                ->assertRedirect('/login');

            // Password lama ditolak
            $this->post('/login', [
                'email' => $email,
                'password' => 'PasswordLama123',
            ])->assertSessionHas('error');

            // Password baru berhasil login
            $this->post('/login', [
                'email' => $email,
                'password' => 'PasswordBaru456',
            ])->assertRedirect(route($dashboardRoute));

            // Bersihkan sesi untuk iterasi role berikutnya
            $user->refresh();
            $user->session_id = null;
            $user->save();
            $this->flushSession();
        }
    }

    public function test_wrong_current_password_and_same_password_are_rejected(): void
    {
        $user = User::create([
            'name' => 'Test Validator',
            'email' => 'valtest@ubaya.ac.id',
            'password' => Hash::make('PasswordLama123'),
            'role' => 'validator',
            'unit' => 'umum',
            'status' => User::STATUS_AKTIF,
        ]);

        $sessionData = [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'unit' => $user->unit,
            ],
        ];

        $wrongCurrent = $this->withSession($sessionData)
            ->put(route('pengaturan.password.update'), [
                'current_password' => 'SalahBanget',
                'password' => 'PasswordBaru456',
                'password_confirmation' => 'PasswordBaru456',
            ]);
        $wrongCurrent->assertSessionHasErrors('current_password');

        $samePassword = $this->withSession($sessionData)
            ->put(route('pengaturan.password.update'), [
                'current_password' => 'PasswordLama123',
                'password' => 'PasswordLama123',
                'password_confirmation' => 'PasswordLama123',
            ]);
        $samePassword->assertSessionHasErrors('password');

        $user->refresh();
        $this->assertTrue(Hash::check('PasswordLama123', $user->password));
    }
}
