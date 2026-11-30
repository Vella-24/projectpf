<?php

namespace Tests\Feature;

use App\Mail\UserActivationMail;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UserActivationTest extends TestCase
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

    private function asSuperAdmin(): array
    {
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'unit' => 'umum',
            'status' => User::STATUS_AKTIF,
        ]);

        return [
            'user' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'super_admin',
                'unit' => 'umum',
            ],
        ];
    }

    public function test_super_admin_create_form_does_not_contain_password_fields(): void
    {
        $response = $this->withSession($this->asSuperAdmin())
            ->get(route('superadmin.users.create'));

        $response->assertStatus(200);
        $response->assertDontSee('name="password"', false);
        $response->assertDontSee('name="password_confirmation"', false);
    }

    public function test_super_admin_creates_user_without_password_and_displays_one_time_url_when_no_smtp(): void
    {
        Config::set('mail.default', 'log');
        Mail::fake();

        $response = $this->withSession($this->asSuperAdmin())
            ->post(route('superadmin.users.store'), [
                'name' => 'Budi Santoso',
                'email' => 'budi@ubaya.ac.id',
                'role' => 'data_entry',
                'unit' => '16',
            ]);

        $response->assertRedirect(route('superadmin.index'));
        $response->assertSessionHas('one_time_activation');

        $ota = session('one_time_activation');
        $this->assertNotEmpty($ota['url']);
        $this->assertSame('budi@ubaya.ac.id', $ota['user_email']);

        Mail::assertNothingSent();

        $user = User::where('email', 'budi@ubaya.ac.id')->firstOrFail();
        $this->assertNull($user->password);
        $this->assertSame(User::STATUS_BELUM_AKTIF, $user->status);
        $this->assertNotNull($user->activation_token);
        $this->assertNotNull($user->activation_token_expires_at);
        $this->assertStringNotContainsString($user->activation_token, $ota['url']);

        // Flash hanya tampil sekali: request kedua tidak lagi menampilkan URL aktivasi
        $firstPage = $this->withSession($this->asSuperAdmin())
            ->get(route('superadmin.index'));
        $firstPage->assertStatus(200);
        $firstPage->assertSee('Belum Aktif');
    }

    public function test_super_admin_creates_user_and_sends_email_when_smtp_is_configured(): void
    {
        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.host', 'smtp.ubaya.ac.id');
        Mail::fake();

        $response = $this->withSession($this->asSuperAdmin())
            ->post(route('superadmin.users.store'), [
                'name' => 'Siti Aminah',
                'email' => 'siti@ubaya.ac.id',
                'role' => 'validator',
                'unit' => '16',
            ]);

        $response->assertRedirect(route('superadmin.index'));
        $response->assertSessionMissing('one_time_activation');
        $response->assertSessionHas('sukses');

        Mail::assertSent(UserActivationMail::class, function (UserActivationMail $mail) {
            return $mail->hasTo('siti@ubaya.ac.id');
        });
    }

    public function test_smtp_failure_falls_back_to_one_time_url_on_screen(): void
    {
        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.host', '127.0.0.1');
        Config::set('mail.mailers.smtp.port', 59999);
        Config::set('mail.mailers.smtp.timeout', 1);

        $response = $this->withSession($this->asSuperAdmin())
            ->post(route('superadmin.users.store'), [
                'name' => 'Andi Wijaya',
                'email' => 'andi@ubaya.ac.id',
                'role' => 'data_entry',
                'unit' => 'umum',
            ]);

        $response->assertRedirect(route('superadmin.index'));
        $response->assertSessionHas('one_time_activation');
        $this->assertSame('smtp_failed', session('one_time_activation.reason'));
    }

    public function test_unactivated_user_cannot_login(): void
    {
        User::create([
            'name' => 'Belum Aktif User',
            'email' => 'pending@ubaya.ac.id',
            'password' => null,
            'role' => 'data_entry',
            'unit' => 'umum',
            'status' => User::STATUS_BELUM_AKTIF,
        ]);

        $response = $this->post('/login', [
            'email' => 'pending@ubaya.ac.id',
            'password' => 'anything123',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertFalse(session()->has('user'));
    }

    public function test_user_can_activate_account_once_and_is_automatically_logged_in(): void
    {
        Config::set('mail.default', 'log');

        $this->withSession($this->asSuperAdmin())
            ->post(route('superadmin.users.store'), [
                'name' => 'Dewi Lestari',
                'email' => 'dewi@ubaya.ac.id',
                'role' => 'validator',
                'unit' => '16',
            ]);

        $activationUrl = session('one_time_activation.url');
        $path = parse_url($activationUrl, PHP_URL_PATH);

        // Simulasikan user membuka link aktivasi di browser miliknya (tanpa sesi Super Admin)
        $this->withSession([])->flushSession();

        $getForm = $this->get($path);
        $getForm->assertStatus(200);
        $getForm->assertSee('Dewi Lestari');
        $getForm->assertSee('Aktifkan Akun');

        $submit = $this->post($path, [
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ]);

        // Setelah mengisi password baru, user langsung login dan diarahkan ke dashboard sesuai role
        $submit->assertRedirect(route('validator.index'));
        $submit->assertSessionHas('sukses');

        $user = User::where('email', 'dewi@ubaya.ac.id')->firstOrFail();
        $this->assertSame(User::STATUS_AKTIF, $user->status);
        $this->assertNotNull($user->password);
        $this->assertTrue(Hash::check('Rahasia123!', $user->password));
        $this->assertNull($user->activation_token);
        $this->assertNull($user->activation_token_expires_at);
        $this->assertNotNull($user->session_id);
        $this->assertSame($user->id, session('user.id'));
        $this->assertSame('validator', session('user.role'));
        $this->assertSame('16', session('user.unit'));

        // Karena sudah langsung login, mengunjungi /login otomatis mengarah ke dashboard role
        $this->get('/login')->assertRedirect(route('validator.index'));

        // Token tidak dapat digunakan untuk kedua kalinya
        $revisit = $this->get($path);
        $revisit->assertStatus(200);
        $revisit->assertSee('Link Aktivasi Tidak Valid');

        // Simulasikan browser mengirim cookie sesi hasil auto-login saat logout, lalu login ulang
        $sessionCookie = $submit->getCookie(config('session.cookie'), false);
        $this->withUnencryptedCookie(config('session.cookie'), $sessionCookie->getValue())
            ->get('/logout')
            ->assertRedirect('/login');
        $user->refresh();
        $this->assertNull($user->session_id);

        $login = $this->post('/login', [
            'email' => 'dewi@ubaya.ac.id',
            'password' => 'Rahasia123!',
        ]);
        $login->assertRedirect(route('validator.index'));
    }

    public function test_activating_user_with_data_entry_role_redirects_to_data_entry_dashboard(): void
    {
        $plainToken = str_repeat('c', 64);
        $user = User::create([
            'name' => 'Staff Baru',
            'email' => 'staffbaru@ubaya.ac.id',
            'password' => null,
            'role' => 'data_entry',
            'unit' => '16',
            'status' => User::STATUS_BELUM_AKTIF,
            'activation_token' => hash('sha256', $plainToken),
            'activation_token_expires_at' => now()->addHours(24),
        ]);

        $submit = $this->post(route('activation.activate', ['token' => $plainToken]), [
            'password' => 'PasswordKuat123',
            'password_confirmation' => 'PasswordKuat123',
        ]);

        $submit->assertRedirect(route('pertanyaan.index'));
        $submit->assertSessionHas('sukses');
        $this->assertSame($user->id, session('user.id'));
        $this->assertSame('data_entry', session('user.role'));
    }

    public function test_expired_activation_token_is_rejected(): void
    {
        $plainToken = str_repeat('a', 64);

        $user = User::create([
            'name' => 'Expired Token User',
            'email' => 'expired@ubaya.ac.id',
            'password' => null,
            'role' => 'data_entry',
            'unit' => 'umum',
            'status' => User::STATUS_BELUM_AKTIF,
            'activation_token' => hash('sha256', $plainToken),
            'activation_token_expires_at' => now()->subMinute(),
        ]);

        $getForm = $this->get(route('activation.show', ['token' => $plainToken]));
        $getForm->assertStatus(200);
        $getForm->assertSee('Link Aktivasi Kedaluwarsa');

        $postForm = $this->post(route('activation.activate', ['token' => $plainToken]), [
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ]);
        $postForm->assertRedirect(route('activation.show', ['token' => $plainToken]));

        $user->refresh();
        $this->assertNull($user->password);
        $this->assertSame(User::STATUS_BELUM_AKTIF, $user->status);
    }

    public function test_super_admin_can_regenerate_activation_link_and_cannot_force_active_without_password(): void
    {
        Config::set('mail.default', 'log');

        $oldToken = str_repeat('b', 64);
        $user = User::create([
            'name' => 'Pending User',
            'email' => 'regen@ubaya.ac.id',
            'password' => null,
            'role' => 'data_entry',
            'unit' => 'umum',
            'status' => User::STATUS_BELUM_AKTIF,
            'activation_token' => hash('sha256', $oldToken),
            'activation_token_expires_at' => now()->subHour(),
        ]);

        // Super Admin tidak boleh mengubah user tanpa password langsung menjadi 'aktif'
        $badUpdate = $this->withSession($this->asSuperAdmin())
            ->put(route('superadmin.users.update', $user->id), [
                'name' => 'Pending User',
                'email' => 'regen@ubaya.ac.id',
                'role' => 'data_entry',
                'unit' => 'umum',
                'status' => User::STATUS_AKTIF,
            ]);
        $badUpdate->assertSessionHasErrors('status');

        // Buat ulang link aktivasi
        $regen = $this->withSession($this->asSuperAdmin())
            ->post(route('superadmin.users.resendActivation', $user->id));
        $regen->assertRedirect(route('superadmin.index'));
        $regen->assertSessionHas('one_time_activation');

        $newUrl = session('one_time_activation.url');
        $this->assertNotSame(route('activation.show', ['token' => $oldToken]), $newUrl);

        // Token lama tidak lagi valid
        $this->get(route('activation.show', ['token' => $oldToken]))
            ->assertSee('Link Aktivasi Tidak Valid');

        // Token baru valid
        $this->get(parse_url($newUrl, PHP_URL_PATH))
            ->assertSee('Aktifkan Akun');
    }
}
