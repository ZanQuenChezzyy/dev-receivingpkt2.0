<?php

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\UserImpersonationService;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('npk')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('avatar_url')->nullable();
            $table->string('cover_photo_url')->nullable();
            $table->json('left_rail_shortcuts')->nullable();
            $table->string('developer_badge_style', 30)->nullable()->default('none');
            $table->boolean('has_exclusive_badge')->nullable()->default(null);
            $table->json('unlocked_exclusive_badges')->nullable();
            $table->json('badge_milestone_notified')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('permissions')) {
        $permissionMigration = include database_path('migrations/2026_05_15_101350_create_permission_tables.php');
        $permissionMigration->up();
    }

    $devRole = Role::firstOrCreate(['name' => 'Developer', 'guard_name' => 'web']);
    $viewAnyUser = Permission::firstOrCreate(['name' => 'View Any User', 'guard_name' => 'web']);
    $devRole->givePermissionTo($viewAnyUser);
    Role::firstOrCreate(['name' => 'Operator', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'AVP Receiving', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Staff Invoice', 'guard_name' => 'web']);
});

test('Developer can impersonate an active user via route and Users table, sees banner, and cleanly leaves back to Developer', function (): void {
    $developer = User::query()->create([
        'name' => 'Andereyan Developer',
        'npk' => '2100901',
        'email' => 'dev.imp@pupukkaltim.com',
        'password' => bcrypt('dev-secret'),
        'is_active' => true,
    ]);
    $developer->assignRole('Developer');

    $target = User::query()->create([
        'name' => 'Rizki Staff Invoice',
        'npk' => null,
        'email' => 'rizki.imp@pupukkaltim.com',
        'password' => bcrypt('staff-secret'),
        'is_active' => true,
    ]);
    $target->assignRole('Staff Invoice');

    $anotherUser = User::query()->create([
        'name' => 'Budi Operator',
        'npk' => '2100903',
        'email' => 'budi.imp@pupukkaltim.com',
        'password' => bcrypt('op-secret'),
        'is_active' => true,
    ]);
    $anotherUser->assignRole('Operator');

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    // 1. Developer sees impersonate table action on other active users, but not on self
    $this->actingAs($developer);
    Livewire::test(ListUsers::class)
        ->assertTableActionVisible('impersonate', $target)
        ->assertTableActionHidden('impersonate', $developer);

    // 2. Developer starts impersonation via POST endpoint
    $response = $this->actingAs($developer)
        ->post(route('filament.admin.impersonate.start', $target), [
            'return_url' => UserResource::getUrl('index'),
        ]);

    $response->assertRedirect(url('/receiving'));
    expect(Auth::id())->toBe($target->id)
        ->and(UserImpersonationService::isImpersonating())->toBeTrue()
        ->and(UserImpersonationService::impersonatorId())->toBe($developer->id)
        ->and(session('password_hash_web'))->toBe($target->getAuthPassword());

    // 3. Banner renders with target user's name and leave form
    $bannerHtml = view('filament.components.impersonation-banner')->render();
    expect($bannerHtml)
        ->toContain('Mode Impersonate')
        ->toContain('Rizki Staff Invoice')
        ->toContain('Andereyan Developer')
        ->toContain(route('filament.admin.impersonate.leave'));

    // 4. Nested impersonation is strictly forbidden while already impersonating
    $this->post(route('filament.admin.impersonate.start', $anotherUser))
        ->assertForbidden();
    expect(Auth::id())->toBe($target->id);

    // 5. Leaving impersonation restores the Developer account and clears session keys
    $leaveResponse = $this->post(route('filament.admin.impersonate.leave'));

    $leaveResponse->assertRedirect(UserResource::getUrl('index'));
    expect(Auth::id())->toBe($developer->id)
        ->and(UserImpersonationService::isImpersonating())->toBeFalse()
        ->and(UserImpersonationService::impersonatorId())->toBeNull()
        ->and(session('password_hash_web'))->toBe($developer->getAuthPassword());
});

test('non-Developer roles and invalid targets cannot be impersonated', function (): void {
    $developer = User::query()->create([
        'name' => 'Dev Utama',
        'npk' => '2100911',
        'email' => 'dev.guard@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $developer->assignRole('Developer');

    $avp = User::query()->create([
        'name' => 'AVP User',
        'npk' => '2100912',
        'email' => 'avp.guard@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $avp->assignRole('AVP Receiving');

    $operator = User::query()->create([
        'name' => 'Operator User',
        'npk' => '2100913',
        'email' => 'op.guard@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $operator->assignRole('Operator');

    $inactive = User::query()->create([
        'name' => 'Inactive User',
        'npk' => '2100914',
        'email' => 'inactive.guard@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => false,
    ]);
    $inactive->assignRole('Operator');

    $noRole = User::query()->create([
        'name' => 'No Role User',
        'npk' => '2100915',
        'email' => 'norole.guard@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);

    // Non-Developer (even AVP Receiving) cannot impersonate anyone
    expect(UserImpersonationService::canImpersonate($avp, $operator))->toBeFalse()
        ->and(UserImpersonationService::canImpersonate($operator, $avp))->toBeFalse();

    $this->actingAs($avp)
        ->post(route('filament.admin.impersonate.start', $operator))
        ->assertForbidden();
    expect(Auth::id())->toBe($avp->id);

    // Developer cannot impersonate self, inactive user, or user without role
    expect(UserImpersonationService::canImpersonate($developer, $developer))->toBeFalse()
        ->and(UserImpersonationService::canImpersonate($developer, $inactive))->toBeFalse()
        ->and(UserImpersonationService::canImpersonate($developer, $noRole))->toBeFalse();

    $this->actingAs($developer)
        ->post(route('filament.admin.impersonate.start', $developer))
        ->assertForbidden();

    $this->actingAs($developer)
        ->post(route('filament.admin.impersonate.start', $inactive))
        ->assertForbidden();

    $this->actingAs($developer)
        ->post(route('filament.admin.impersonate.start', $noRole))
        ->assertForbidden();
});

test('leaving impersonation logs out if original Developer lost role or was deactivated', function (): void {
    $developer = User::query()->create([
        'name' => 'Dev Revoked',
        'npk' => '2100921',
        'email' => 'dev.revoked@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $developer->assignRole('Developer');

    $operator = User::query()->create([
        'name' => 'Target Operator',
        'npk' => '2100922',
        'email' => 'target.revoked@pupukkaltim.com',
        'password' => bcrypt('password'),
        'is_active' => true,
    ]);
    $operator->assignRole('Operator');

    Filament::setCurrentPanel(Filament::getPanel('admin'));

    $this->actingAs($developer)
        ->post(route('filament.admin.impersonate.start', $operator))
        ->assertRedirect(url('/receiving'));

    // Revoke Developer role mid-session
    $developer->removeRole('Developer');

    $this->post(route('filament.admin.impersonate.leave'))
        ->assertRedirect(url('/receiving/login'));

    expect(Auth::check())->toBeFalse()
        ->and(UserImpersonationService::isImpersonating())->toBeFalse();
});
