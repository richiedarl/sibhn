<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('unauthenticated users are redirected to admin login from protected routes', function (string $uri) {
    $this->get($uri)->assertRedirect(route('admin.login'));
})->with([
    '/admin',
    '/admin/programmes',
    '/admin/stories',
    '/admin/impact',
    '/admin/media',
    '/admin/inquiries',
    '/admin/settings',
    '/admin/users',
]);

test('valid administrator login succeeds, updates last_login_at, and logout invalidates session', function () {
    $admin = User::factory()->create([
        'email' => 'admin@sibhn.test',
        'password' => 'StrongPass123!',
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);

    $response = $this->post(route('admin.login.store'), [
        'email' => 'admin@sibhn.test',
        'password' => 'StrongPass123!',
    ]);

    $response->assertRedirect(route('admin.dashboard'));
    $this->assertAuthenticatedAs($admin);
    expect($admin->fresh()->last_login_at)->not->toBeNull();

    $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
    $this->assertGuest();
});

test('invalid login fails and rate limits after five attempts', function () {
    User::factory()->create([
        'email' => 'editor@sibhn.test',
        'password' => 'StrongPass123!',
        'role' => User::ROLE_EDITOR,
        'is_active' => true,
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => 'editor@sibhn.test',
                'password' => 'WrongPassword!',
            ])
            ->assertSessionHasErrors('email');
    }

    $response = $this->from(route('admin.login'))
        ->post(route('admin.login.store'), [
            'email' => 'editor@sibhn.test',
            'password' => 'StrongPass123!',
        ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('inactive administrator accounts cannot sign in', function () {
    User::factory()->create([
        'email' => 'inactive@sibhn.test',
        'password' => 'StrongPass123!',
        'role' => User::ROLE_EDITOR,
        'is_active' => false,
    ]);

    $this->post(route('admin.login.store'), [
        'email' => 'inactive@sibhn.test',
        'password' => 'StrongPass123!',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('content editor cannot access settings or administrator management', function () {
    $editor = User::factory()->create([
        'role' => User::ROLE_EDITOR,
        'is_active' => true,
    ]);

    $this->actingAs($editor);

    $this->get(route('admin.dashboard'))->assertOk();
    $this->get(route('admin.programmes.index'))->assertOk();
    $this->get(route('admin.stories.index'))->assertOk();
    $this->get(route('admin.settings.edit'))->assertForbidden();
    $this->put(route('admin.settings.update'), [])->assertForbidden();
    $this->get(route('admin.users.index'))->assertForbidden();
    $this->post(route('admin.users.store'), [])->assertForbidden();
});

test('last active super administrator cannot remove their own super admin privileges or deactivate self', function () {
    $superAdmin = User::factory()->create([
        'name' => 'Lead Admin',
        'email' => 'lead@sibhn.test',
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);

    $this->actingAs($superAdmin);

    $this->put(route('admin.users.update', $superAdmin), [
        'name' => 'Lead Admin',
        'email' => 'lead@sibhn.test',
        'role' => User::ROLE_EDITOR,
        'is_active' => '1',
    ])->assertSessionHasErrors('role');

    $this->post(route('admin.users.toggle-active', $superAdmin))
        ->assertSessionHasErrors('user');

    expect($superAdmin->fresh()->role)->toBe(User::ROLE_SUPER_ADMIN);
    expect($superAdmin->fresh()->is_active)->toBeTrue();
});

test('artisan command creates super admin securely and rejects weak passwords', function () {
    $this->artisan('sibhn:create-admin', [
        '--name' => 'Weak Test',
        '--email' => 'weak@sibhn.test',
        '--password' => 'short',
        '--role' => 'super_admin',
    ])->assertFailed();

    $this->artisan('sibhn:create-admin', [
        '--name' => 'Primary Admin',
        '--email' => 'primary@sibhn.test',
        '--password' => 'SecureAdminPass2026!',
        '--role' => 'super_admin',
    ])->assertSuccessful();

    $created = User::query()->where('email', 'primary@sibhn.test')->first();
    expect($created)->not->toBeNull();
    expect($created->role)->toBe(User::ROLE_SUPER_ADMIN);
    expect($created->is_active)->toBeTrue();
});

test('login alias route redirects guests to admin login and supports login post', function () {
    $admin = User::factory()->create([
        'email' => 'alias@sibhn.test',
        'password' => 'StrongPass123!',
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);

    $this->get('/login')->assertRedirect(route('admin.login'));

    $this->post('/login', [
        'email' => 'alias@sibhn.test',
        'password' => 'StrongPass123!',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
    $this->get('/login')->assertRedirect(route('admin.dashboard'));
});

test('admin user seeder creates super admin idempotently', function () {
    $this->seed(AdminUserSeeder::class);
    $this->seed(AdminUserSeeder::class);

    expect(User::query()->where('role', User::ROLE_SUPER_ADMIN)->count())->toBe(1);
});

test('admin user seeder can create and update configured administrator details without overriding default generator', function () {
    // Default generator creates admin@sibhn.local
    $this->seed(AdminUserSeeder::class);
    expect(User::query()->where('email', 'admin@sibhn.local')->exists())->toBeTrue();

    // Configure env vars to create a second local admin
    putenv('SIBHN_ADMIN_NAME=Site Admin');
    putenv('SIBHN_ADMIN_EMAIL=admin@site.com');
    putenv('SIBHN_ADMIN_PASSWORD=password123');
    putenv('SIBHN_ADMIN_ROLE=super_admin');

    try {
        $this->seed(AdminUserSeeder::class);

        $created = User::query()->where('email', 'admin@site.com')->first();
        expect($created)->not->toBeNull();
        expect($created->name)->toBe('Site Admin');
        expect(Hash::check('password123', $created->password))->toBeTrue();

        // Now update that admin's name, email, and password using AdminUserSeeder
        putenv('SIBHN_ADMIN_CURRENT_EMAIL=admin@site.com');
        putenv('SIBHN_ADMIN_EMAIL=updated@site.com');
        putenv('SIBHN_ADMIN_NAME=Updated Admin Name');
        putenv('SIBHN_ADMIN_PASSWORD=UpdatedPass123!');
        putenv('SIBHN_ADMIN_UPDATE=true');

        $this->seed(AdminUserSeeder::class);

        $updated = User::query()->where('email', 'updated@site.com')->first();
        expect($updated)->not->toBeNull();
        expect($updated->name)->toBe('Updated Admin Name');
        expect(Hash::check('UpdatedPass123!', $updated->password))->toBeTrue();
        expect(User::query()->where('email', 'admin@sibhn.local')->exists())->toBeTrue();
    } finally {
        putenv('SIBHN_ADMIN_NAME');
        putenv('SIBHN_ADMIN_CURRENT_EMAIL');
        putenv('SIBHN_ADMIN_EMAIL');
        putenv('SIBHN_ADMIN_PASSWORD');
        putenv('SIBHN_ADMIN_ROLE');
        putenv('SIBHN_ADMIN_UPDATE');
    }
});

test('super administrator can create a new admin and promote another user to super administrator', function () {
    $superAdmin = User::factory()->create([
        'role' => User::ROLE_SUPER_ADMIN,
        'is_active' => true,
    ]);

    $editor = User::factory()->create([
        'name' => 'Regular Editor',
        'email' => 'editor2@sibhn.test',
        'role' => User::ROLE_EDITOR,
        'is_active' => true,
    ]);

    $this->actingAs($superAdmin);

    // Create a brand new administrator via UI endpoint
    $this->post(route('admin.users.store'), [
        'name' => 'New Admin',
        'email' => 'newadmin@sibhn.test',
        'role' => User::ROLE_SUPER_ADMIN,
        'password' => 'SecureAdmin99!',
        'password_confirmation' => 'SecureAdmin99!',
        'is_active' => '1',
    ])->assertRedirect(route('admin.users.index'));

    expect(User::query()->where('email', 'newadmin@sibhn.test')->first()?->role)->toBe(User::ROLE_SUPER_ADMIN);

    // Promote existing Content Editor to Super Administrator via one-click role route
    $this->post(route('admin.users.role', $editor), [
        'role' => User::ROLE_SUPER_ADMIN,
    ])->assertRedirect();

    expect($editor->fresh()->role)->toBe(User::ROLE_SUPER_ADMIN);
});
