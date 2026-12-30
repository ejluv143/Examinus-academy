<?php

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\ProjectRubric;
use App\Models\Term;
use App\Models\User;
use App\Notifications\StaffInvitation;
use App\Services\StorageProbe;
use App\Services\SystemHealth;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Volt\Volt;

beforeEach(function () {
    openTerm();
    $this->boss = User::factory()->superAdmin()->create(['name' => 'Sue Per']);
});

test('a super admin lands on the super admin dashboard', function () {
    $this->actingAs($this->boss)->get('/dashboard')->assertRedirect(route('super-admin.dashboard'));
    $this->actingAs($this->boss)->get('/super-admin')->assertOk()->assertSee('System')->assertSee('Accounts by role')->assertSee('Audit log');
});

test('only a super admin can open the super admin pages', function () {
    foreach (['admin', 'coordinator', 'faculty', 'student'] as $role) {
        $user = User::factory()->{$role}()->create();
        foreach (['/super-admin', '/super-admin/users', '/super-admin/audit-log'] as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
    }
    auth()->logout();
    $this->get('/super-admin')->assertRedirect('/login');
});

test('a super admin has accounts, the audit log and reports, not the capstone work screens', function () {
    $this->actingAs($this->boss)->get('/reports')->assertOk();
    $this->actingAs($this->boss)->get('/settings')->assertOk();
    foreach (['/advisers', '/approvals', '/evaluation-criteria', '/projects', '/document-reviews', '/defense-schedules', '/evaluations', '/diagrams', '/consultations', '/student'] as $url) {
        $this->actingAs($this->boss)->get($url)->assertForbidden();
    }
    $this->actingAs($this->boss)->get('/super-admin')->assertDontSee('Assign Advisers')->assertDontSee('Panel Assignments')->assertDontSee('Approvals')->assertSee('Accounts')->assertSee('Audit Log');
});

test('a super admin creates a staff account without choosing a password', function () {
    Notification::fake();
    $this->actingAs($this->boss)->post('/super-admin/users', ['name' => 'New Admin', 'email' => 'New@School.test', 'role' => 'admin'])->assertRedirect();

    $user = User::where('email', 'new@school.test')->first();
    expect($user->role)->toBe(UserRole::Admin)->and($user->hasVerifiedEmail())->toBeTrue();
    expect(Event::where('type', 'user.created')->where('actor_id', $this->boss->id)->exists())->toBeTrue();
});

test('students cannot be created here', function () {
    $this->actingAs($this->boss)->post('/super-admin/users', ['name' => 'S', 'email' => 's@school.test', 'role' => 'student'])->assertSessionHasErrors('role');
    expect(User::where('email', 's@school.test')->exists())->toBeFalse();
});

test('roles change and are audited, but never your own', function () {
    $user = User::factory()->faculty()->create();

    $this->actingAs($this->boss)->put("/super-admin/users/{$user->id}", ['role' => 'coordinator'])->assertSessionHas('status');
    expect($user->fresh()->role)->toBe(UserRole::Coordinator);
    expect(Event::where('type', 'user.role_changed')->first()->after)->toBe(['role' => 'coordinator']);

    $this->actingAs($this->boss)->put("/super-admin/users/{$this->boss->id}", ['role' => 'admin'])->assertSessionHasErrors('role');
    expect($this->boss->fresh()->role)->toBe(UserRole::SuperAdmin);
});

test('a deactivated account cannot sign in and is signed out on its next request', function () {
    $user = User::factory()->coordinator()->create(['email' => 'off@school.test']);

    $this->actingAs($this->boss)->post("/super-admin/users/{$user->id}/toggle")->assertSessionHas('status');
    expect($user->fresh()->isActive())->toBeFalse();

    Volt::test('pages.auth.login')->set('form.email', 'off@school.test')->set('form.password', 'password')->call('login')->assertHasErrors('form.email');
    $this->assertGuest();

    $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();

    $this->actingAs($this->boss)->post("/super-admin/users/{$user->id}/toggle");
    expect($user->fresh()->isActive())->toBeTrue();
    expect(Event::whereIn('type', ['user.deactivated', 'user.reactivated'])->count())->toBe(2);
});

test('you cannot deactivate yourself', function () {
    $this->actingAs($this->boss)->post("/super-admin/users/{$this->boss->id}/toggle")->assertSessionHasErrors('state');
    expect($this->boss->fresh()->isActive())->toBeTrue();
});

test('a password reset works and is audited', function () {
    $user = User::factory()->faculty()->create();

    $this->actingAs($this->boss)->put("/super-admin/users/{$user->id}/password", ['password' => 'brand-new-passphrase-7'])->assertSessionHas('status');
    expect(Hash::check('brand-new-passphrase-7', $user->fresh()->password))->toBeTrue();
    expect(Event::where('type', 'user.password_reset')->exists())->toBeTrue();
});

test('the account list can be searched and filtered', function () {
    User::factory()->faculty()->create(['name' => 'Findable Prof']);
    User::factory()->student()->create(['name' => 'Other Student']);

    $this->actingAs($this->boss)->get('/super-admin/users?q=Findable')->assertSee('Findable Prof')->assertDontSee('Other Student');
    $this->actingAs($this->boss)->get('/super-admin/users?role=student')->assertSee('Other Student')->assertDontSee('Findable Prof');
});

test('the audit log lists events and filters by area', function () {
    $user = User::factory()->faculty()->create();
    Event::record('user.created', $user, $this->boss);
    Event::record('team.created', $user, $this->boss);

    $this->actingAs($this->boss)->get('/super-admin/audit-log')->assertOk()->assertSee('created an account')->assertSee('created the team');
    $this->actingAs($this->boss)->get('/super-admin/audit-log?type=user')->assertSee('created an account')->assertDontSee('created the team');
});

test('the command can create a super admin', function () {
    $this->artisan('academy:user', ['email' => 'root@school.test', 'name' => 'Root', 'role' => 'super_admin', '--password' => 'a-long-passphrase-1'])->assertSuccessful();

    expect(User::where('email', 'root@school.test')->first()->role)->toBe(UserRole::SuperAdmin);
});

test('a super admin adds a coordinator who then sees the coordinator dashboard', function () {
    $this->actingAs($this->boss)->get('/super-admin/users')->assertSee('Add coordinator');
    $this->actingAs($this->boss)->post('/super-admin/users', ['name' => 'Cora Ordinator', 'email' => 'cora@school.test', 'role' => 'coordinator'])->assertSessionHas('status');

    $coordinator = User::where('email', 'cora@school.test')->first();
    expect($coordinator->role)->toBe(UserRole::Coordinator);
    $this->actingAs($coordinator)->get('/dashboard')->assertOk()->assertSee('Capstone Coordinator Dashboard');
    $this->actingAs($coordinator)->get('/super-admin')->assertForbidden();
});

test('system health shows the database, queue, storage and environment', function () {
    $this->actingAs($this->boss)->get('/super-admin/system')->assertOk()
        ->assertSee('Connected')->assertSee('Pending migrations')->assertSee('Failed jobs')->assertSee('Uploaded files')->assertSee('Laravel')->assertSee('users');
    $this->actingAs($this->boss)->get('/super-admin')->assertSee('System healthy')->assertDontSee('System needs attention');
    $this->actingAs(User::factory()->admin()->create())->get('/super-admin/system')->assertForbidden();
});

test('a failed job is flagged on the dashboard', function () {
    DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()]);

    $this->actingAs($this->boss)->get('/super-admin')->assertSee('System needs attention');
    $this->actingAs($this->boss)->get('/super-admin/system')->assertSee('1 failed');
});

// The Term factory picks a year from 2030 to 2090 for the term every test opens, so a term made by hand here uses
// 2029-2030, a year the factory can never pick (2031-2032 collided with it now and then and failed CI).
test('a super admin opens a term and makes it current', function () {
    $old = Term::current();

    $this->actingAs($this->boss)->post('/super-admin/terms', ['school_year' => '2029-2030', 'semester' => 1, 'make_current' => 1])->assertSessionHas('status');

    $term = Term::where('school_year', '2029-2030')->first();
    expect($term->is_current)->toBeTrue()->and($old->fresh()->is_current)->toBeFalse()->and($term->label)->toBe('AY 2029–2030 • Term 1');

    $this->actingAs($this->boss)->post("/super-admin/terms/{$old->id}/current");
    expect($old->fresh()->is_current)->toBeTrue()->and($term->fresh()->is_current)->toBeFalse();
    expect(Event::where('type', 'term.made_current')->count())->toBe(2);
});

test('bad or duplicate terms are refused', function () {
    $this->actingAs($this->boss)->post('/super-admin/terms', ['school_year' => '2031-2035', 'semester' => 1])->assertSessionHasErrors('school_year');
    $this->actingAs($this->boss)->post('/super-admin/terms', ['school_year' => '2031', 'semester' => 1])->assertSessionHasErrors('school_year');
    $this->actingAs($this->boss)->post('/super-admin/terms', ['school_year' => '2029-2030', 'semester' => 1]);
    $this->actingAs($this->boss)->post('/super-admin/terms', ['school_year' => '2029-2030', 'semester' => 1])->assertSessionHasErrors('semester');
});

test('the permissions page shows roles against permissions', function () {
    $this->actingAs($this->boss)->get('/super-admin/permissions')->assertOk()->assertSee('Assign advisers')->assertSee('Coordinator')->assertSee('See every team');
    $this->actingAs(User::factory()->admin()->create())->get('/super-admin/permissions')->assertForbidden();
});

test('defaults keep today\'s behaviour: coordinators and admins manage, faculty only read their screens', function () {
    $faculty = User::factory()->faculty()->create();
    $coordinator = User::factory()->coordinator()->create();

    $this->actingAs($coordinator)->get('/advisers')->assertOk();
    $this->actingAs($coordinator)->get('/reports')->assertOk();
    $this->actingAs($faculty)->get('/advisers')->assertForbidden();
    $this->actingAs($faculty)->get('/reports')->assertForbidden();
    $this->actingAs($faculty)->get('/projects')->assertOk();
    $this->actingAs(User::factory()->student()->create())->get('/projects')->assertForbidden();
});

test('removing a permission from a role blocks it at once, and the menu hides it', function () {
    $coordinator = User::factory()->coordinator()->create();
    $grants = collect(Permission::editableRoles())->mapWithKeys(fn ($r) => [$r->value => collect(Permission::defaultsFor($r))->map->value->all()])->all();
    $grants['coordinator'] = array_values(array_diff($grants['coordinator'], ['advisers.assign']));

    $this->actingAs($this->boss)->put('/super-admin/permissions', ['grants' => $grants])->assertSessionHas('status', '1 permission changed.');

    $this->actingAs($coordinator)->get('/advisers')->assertForbidden();
    $this->actingAs($coordinator)->get('/dashboard')->assertDontSee('Assign Advisers');
    $this->actingAs(User::factory()->admin()->create())->get('/advisers')->assertOk();
    expect(Event::where('type', 'permissions.updated')->first()->after)->toBe(['coordinator.advisers.assign' => false]);
});

test('granting a permission to faculty opens it, and see-every-team widens what they see', function () {
    $faculty = User::factory()->faculty()->create();
    $team = teamWith(Term::current(), 3);
    $grants = collect(Permission::editableRoles())->mapWithKeys(fn ($r) => [$r->value => collect(Permission::defaultsFor($r))->map->value->all()])->all();

    $this->actingAs($faculty)->get('/reports')->assertForbidden();
    expect($faculty->can('view', $team))->toBeFalse();

    $grants['faculty'][] = 'reports.view';
    $grants['faculty'][] = 'teams.view_all';
    $this->actingAs($this->boss)->put('/super-admin/permissions', ['grants' => $grants]);

    $this->actingAs($faculty)->get('/reports')->assertOk();
    expect($faculty->can('view', $team))->toBeTrue();
});

test('reset puts every role back to the defaults', function () {
    $coordinator = User::factory()->coordinator()->create();
    $this->actingAs($this->boss)->put('/super-admin/permissions', ['grants' => ['coordinator' => ['projects.view'], 'faculty' => [], 'admin' => []]]);
    $this->actingAs($coordinator)->get('/reports')->assertForbidden();

    $this->actingAs($this->boss)->post('/super-admin/permissions/reset');

    $this->actingAs($coordinator)->get('/reports')->assertOk();
    expect(DB::table('permission_overrides')->count())->toBe(0);
});

test('a super admin keeps only reports and cannot be edited out of it', function () {
    $this->actingAs($this->boss)->put('/super-admin/permissions', ['grants' => ['coordinator' => [], 'faculty' => [], 'admin' => []]]);

    $this->actingAs($this->boss)->get('/reports')->assertOk();
    $this->actingAs($this->boss)->get('/super-admin/permissions')->assertOk();
    $this->actingAs($this->boss)->get('/advisers')->assertForbidden();
});

test('the password rule needs 12 characters with letters and a number, and accepts a passphrase', function () {
    $rule = fn (string $pw) => validator(['password' => $pw], ['password' => [Password::defaults()]])->passes();

    expect($rule('short1'))->toBeFalse()
        ->and($rule('onlylettersnonumber'))->toBeFalse()
        ->and($rule('123456789012345'))->toBeFalse()
        ->and($rule('a-long-passphrase-1'))->toBeTrue();
});

test('creating a staff account emails an invitation that sets the password and ends at the sign-in page', function () {
    Notification::fake();

    $this->actingAs($this->boss)->post('/super-admin/users', ['name' => 'Ana Staff', 'email' => 'ana@school.test', 'role' => 'coordinator'])
        ->assertSessionHas('status');

    $user = User::where('email', 'ana@school.test')->first();
    Notification::assertSentTo($user, StaffInvitation::class, function ($n) use ($user) {
        $mail = $n->toMail($user)->render();
        $this->token = $n->token;

        return str_contains($mail, '/reset-password/'.$n->token) && str_contains($mail, 'Set your password') && str_contains($mail, 'Coordinator');
    });

    // The invited person opens the link, sets a password and lands on the sign-in page.
    Volt::test('pages.auth.reset-password', ['token' => $this->token])
        ->set('email', 'ana@school.test')
        ->set('password', 'my-own-long-passphrase-9')
        ->set('password_confirmation', 'my-own-long-passphrase-9')
        ->call('resetPassword')
        ->assertHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('my-own-long-passphrase-9', $user->fresh()->password))->toBeTrue();
});

test('the add-staff form has no password field', function () {
    $this->actingAs($this->boss)->get('/super-admin/users')->assertOk()->assertSee('set their own password')->assertDontSee('name="password" required autocomplete="new-password" class="rounded-lg border-0 bg-surface');
});

test('connections fall back to the process list when SHOW STATUS has no count, and say so when nothing can be read', function () {
    $fake = fn (array $answers) => new class($answers) extends SystemHealth
    {
        public function __construct(private array $answers) {}

        protected function firstRow(string $sql): ?object
        {
            foreach ($this->answers as $needle => $answer) {
                if (str_contains($sql, $needle)) {
                    return $answer instanceof Throwable ? throw $answer : $answer;
                }
            }

            return parent::firstRow($sql);
        }
    };

    $mysql = $fake(['Threads_connected' => (object) ['Variable_name' => 'Threads_connected', 'Value' => '7']]);
    expect($mysql->report()['database']['connections'])->toBe(7);

    $tidb = $fake(['Threads_connected' => null, 'processlist' => (object) ['total' => 3]]);
    expect($tidb->report()['database']['connections'])->toBe(3);

    $none = $fake(['Threads_connected' => new RuntimeException('denied'), 'processlist' => new RuntimeException('denied')]);
    expect($none->report()['database']['connections'])->toBeNull();

    $this->app->instance(SystemHealth::class, $none);
    $this->actingAs($this->boss)->get('/super-admin/system')->assertOk()->assertSee('Not readable on this database');
});

test('system health shows database usage', function () {
    $this->actingAs($this->boss)->get('/super-admin/system')->assertOk()
        ->assertSee('Database usage')->assertSee('Response time')->assertSee('Connections now')->assertSee('Storage used')->assertSee('Request Units');
});

test('the accounts list scrolls inside its own box', function () {
    $this->actingAs($this->boss)->get('/super-admin/users')->assertOk()
        ->assertSee('aria-label="Accounts"', false)->assertSee('overflow-y-auto', false)->assertSee('max-h-[62vh]', false);
});

test('the audit log scrolls inside its own box', function () {
    $this->actingAs($this->boss)->get('/super-admin/audit-log')->assertOk()
        ->assertSee('aria-label="Audit log entries"', false)->assertSee('overflow-y-auto', false)->assertSee('max-h-[62vh]', false);
});

// ---- The upload storage test ----

test('the storage test writes, reads and deletes a file and says so', function () {
    $disk = Storage::fake('probe');
    app()->bind(StorageProbe::class, fn () => new StorageProbe(fn () => $disk));

    $this->actingAs($this->boss)->post(route('super-admin.system.storage'))->assertRedirect(route('super-admin.system'));
    $this->actingAs($this->boss)->get(route('super-admin.system'))->assertOk()->assertSee('Upload storage');

    $result = null;
    $this->actingAs($this->boss)->followingRedirects()->post(route('super-admin.system.storage'))
        ->assertSee('Storage works')->assertSee('Write a test file')->assertSee('Delete it');
    expect($disk->allFiles())->toBeEmpty()
        ->and(Event::where('type', 'system.storage_checked')->count())->toBe(2);
});

test('the storage test shows the real reason when storage refuses, without the key or secret', function () {
    config(['filesystems.disks.local.key' => 'AKIA-TOP-KEY', 'filesystems.disks.local.secret' => 'sup3r-s3cret-value']);
    $broken = Mockery::mock(Filesystem::class);
    $broken->shouldReceive('put')->andThrow(new RuntimeException('Forbidden: signature for AKIA-TOP-KEY with sup3r-s3cret-value does not match'));
    app()->bind(StorageProbe::class, fn () => new StorageProbe(fn () => $broken));

    $this->actingAs($this->boss)->followingRedirects()->post(route('super-admin.system.storage'))
        ->assertSee('Storage has a problem')->assertSee('Forbidden: signature for')->assertSee('***')
        ->assertDontSee('AKIA-TOP-KEY')->assertDontSee('sup3r-s3cret-value')->assertDontSee('Check its size');
});

test('the storage test says where uploads go and never prints credentials', function () {
    config(['filesystems.disks.local' => ['driver' => 's3', 'key' => 'AKIA-TOP-KEY', 'secret' => 'sup3r-s3cret-value', 'region' => 'ap-southeast-1', 'bucket' => 'uploads', 'endpoint' => 'https://s3.example.test']]);

    $this->actingAs($this->boss)->get(route('super-admin.system'))->assertOk()
        ->assertSee('ap-southeast-1')->assertSee('uploads')->assertSee('https://s3.example.test')->assertSee('key and secret are set')
        ->assertDontSee('AKIA-TOP-KEY')->assertDontSee('sup3r-s3cret-value');
});

test('only a super admin can run the storage test', function () {
    foreach (['admin', 'coordinator', 'faculty', 'student'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create())->post(route('super-admin.system.storage'))->assertForbidden();
    }
});

// ---- Resending the email confirmation ----

test('an account that has not confirmed its email is tagged, and can be sent the link again', function () {
    Notification::fake();
    $student = User::factory()->unverified()->create(['name' => 'Adrian Stuck', 'email' => 'stuck@sic.edu.ph']);
    $verified = User::factory()->create(['name' => 'Vera Fied']);

    $page = $this->actingAs($this->boss)->get(route('super-admin.users.index'))->assertOk();
    $page->assertSee('Email not confirmed')->assertSee(route('super-admin.users.verification', $student), false)
        ->assertDontSee(route('super-admin.users.verification', $verified), false);

    $this->actingAs($this->boss)->post(route('super-admin.users.verification', $student))->assertSessionHas('status');

    Notification::assertSentTo($student, VerifyEmail::class);
    expect(Event::where('type', 'user.verification_resent')->where('subject_id', $student->id)->where('actor_id', $this->boss->id)->count())->toBe(1);
});

test('the confirmation link is not sent twice within two minutes', function () {
    Notification::fake();
    $student = User::factory()->unverified()->create();

    $this->actingAs($this->boss)->post(route('super-admin.users.verification', $student))->assertSessionHas('status');
    $this->actingAs($this->boss)->post(route('super-admin.users.verification', $student))->assertSessionHasErrors('verification');

    Notification::assertSentToTimes($student, VerifyEmail::class, 1);
});

test('nothing is sent to a confirmed or a deactivated account', function () {
    Notification::fake();
    $confirmed = User::factory()->create();
    $off = User::factory()->unverified()->create(['deactivated_at' => now()]);

    foreach ([$confirmed, $off] as $user) {
        $this->actingAs($this->boss)->post(route('super-admin.users.verification', $user))->assertSessionHasErrors('verification');
    }

    Notification::assertNothingSent();
    expect(Event::where('type', 'user.verification_resent')->count())->toBe(0);
});

test('a mail failure is reported and does not use up the wait', function () {
    $student = User::factory()->unverified()->create();
    Notification::shouldReceive('send')->andThrow(new RuntimeException('SMTP down'));
    $this->actingAs($this->boss)->post(route('super-admin.users.verification', $student))->assertSessionHasErrors('verification');

    expect(Event::where('type', 'user.verification_resent')->count())->toBe(0)
        ->and(RateLimiter::tooManyAttempts('verification-resend:'.$student->id, 1))->toBeFalse();
});

test('the accounts list can show only the accounts that have not confirmed their email', function () {
    User::factory()->unverified()->create(['name' => 'Waiting Wanda']);
    User::factory()->create(['name' => 'Done Dana']);

    $this->actingAs($this->boss)->get(route('super-admin.users.index', ['state' => 'unverified']))->assertOk()
        ->assertSee('Waiting Wanda')->assertDontSee('Done Dana');
});

test('only a super admin can resend a confirmation email', function () {
    $student = User::factory()->unverified()->create();
    foreach (['admin', 'coordinator', 'faculty', 'student'] as $role) {
        $this->actingAs(User::factory()->{$role}()->create())->post(route('super-admin.users.verification', $student))->assertForbidden();
    }
});

test('a super admin switches a project rubric on and off, and it is audited', function () {
    $this->actingAs($this->boss)->get('/super-admin/project-rubrics')->assertOk()->assertSee('Database Design and Development')->assertSee('Switch on');

    $this->actingAs($this->boss)->post('/super-admin/project-rubrics/database/toggle')->assertRedirect();
    expect(ProjectRubric::enabledKeys())->toBe(['database']);
    expect(Event::where('type', 'rubric.toggled')->count())->toBe(1);

    $this->actingAs($this->boss)->post('/super-admin/project-rubrics/database/toggle');
    expect(ProjectRubric::enabledKeys())->toBe([]);

    $this->actingAs($this->boss)->post('/super-admin/project-rubrics/nope/toggle')->assertNotFound();
});

test('every project rubric adds up to 100 and only a super admin can switch it', function () {
    foreach (config('project_rubrics') as $rubric) {
        expect(collect($rubric['criteria'])->sum('weight'))->toBe(100);
    }
    $this->actingAs(User::factory()->coordinator()->create())->post('/super-admin/project-rubrics/api/toggle')->assertForbidden();
});

test('staff pick which term the screens show, and a student cannot', function () {
    $old = Term::factory()->create(['school_year' => '2025-2026', 'semester' => 2, 'label' => 'AY 2025–2026 • Term 2', 'is_current' => false]);

    $this->actingAs($this->boss)->post('/term/select', ['term' => $old->id])->assertRedirect();
    expect(session('viewing_term_id'))->toBe($old->id);
    $this->get('/super-admin')->assertOk()->assertSee('AY 2025–2026 • Term 2');

    $this->post('/term/select', ['term' => Term::current()->id]);
    expect(session('viewing_term_id'))->toBeNull();

    $this->actingAs(User::factory()->student()->create())->post('/term/select', ['term' => $old->id])->assertForbidden();
    $this->actingAs($this->boss)->post('/term/select', ['term' => 9999])->assertSessionHasErrors('term');
});

test('the overview counts activity per local day and draws a seat per account', function () {
    config(['academy.timezone' => 'Asia/Manila']);
    $this->travelTo('2027-03-10 02:00:00');
    Event::query()->toBase()->delete();
    // 17:00 UTC on the 8th is already the 9th in Manila.
    Event::query()->toBase()->insert(['type' => 'term.created', 'subject_type' => 'user', 'subject_id' => $this->boss->id, 'created_at' => '2027-03-08 17:00:00']);
    User::factory()->student()->create(['name' => 'Gone Student', 'deactivated_at' => now()]);

    $this->actingAs($this->boss)->get('/super-admin')->assertOk()
        ->assertSee('Tue, Mar 9: 1 change')->assertSee('Mon, Mar 8: 0 changes')
        ->assertSee('Gone Student (deactivated)')->assertSee('1 deactivated');
});

test('the role tabs count only the accounts the search leaves', function () {
    User::factory()->faculty()->create(['name' => 'Dr. Findable Prof']);
    User::factory()->student()->count(2)->create(['name' => 'Someone Else']);

    $this->actingAs($this->boss)->get('/super-admin/users?q=Findable')->assertOk()
        ->assertViewHas('byRole', fn ($byRole) => $byRole->all() === ['faculty' => 1])->assertSee('FP');
});

test('a permission that differs from the default is marked', function () {
    $this->actingAs($this->boss)->get('/super-admin/permissions')->assertDontSee('(changed from the default)');
    $grants = collect(Permission::editableRoles())->mapWithKeys(fn ($r) => [$r->value => collect(Permission::defaultsFor($r))->map->value->all()])->all();
    $grants['faculty'][] = 'reports.view';
    $this->actingAs($this->boss)->put('/super-admin/permissions', ['grants' => $grants]);

    $this->actingAs($this->boss)->get('/super-admin/permissions')->assertSee('Faculty: Reports (changed from the default)');
});

test('the audit log says what changed in plain words, in the school time zone', function () {
    config(['academy.timezone' => 'Asia/Manila']);
    $this->travelTo('2027-03-08 17:00:00');
    $user = User::factory()->student()->create();
    $this->actingAs($this->boss)->put("/super-admin/users/{$user->id}", ['role' => 'faculty']);

    $this->actingAs($this->boss)->get('/super-admin/audit-log?type=user')->assertOk()
        ->assertSee('Tuesday, March 9, 2027')->assertSee('1:00 AM')->assertSee('student to faculty');
});
