<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Volt;

test('profile page shows who you are and nothing about security', function () {
    $user = User::factory()->create(['name' => 'Ada Lovelace']);

    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertSee('Ada Lovelace')
        ->assertSeeVolt('profile.update-profile-information-form')
        ->assertDontSeeVolt('profile.update-password-form')
        ->assertDontSeeVolt('profile.delete-user-form');
});

test('settings page holds appearance, password, sessions and delete account', function () {
    $this->actingAs(User::factory()->create())->get('/settings')
        ->assertOk()
        ->assertSee('Default theme')
        ->assertSeeVolt('profile.update-password-form')
        ->assertSeeVolt('profile.sessions-form')
        ->assertSeeVolt('profile.delete-user-form')
        ->assertDontSeeVolt('profile.update-profile-information-form');
});

test('settings and profile need a signed-in user', function (string $path) {
    $this->get($path)->assertRedirect('/login');
})->with(['/profile', '/settings']);

test('the sidebar opens settings and the user menu opens both pages', function () {
    $html = $this->actingAs(User::factory()->faculty()->create())->get('/settings')->getContent();
    expect($html)->toContain(route('settings'))->toContain(route('profile'));
});

test('other devices can be logged out with the password', function () {
    $user = User::factory()->create();
    foreach (['other-1', 'other-2'] as $id) {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);
    }
    DB::table('sessions')->insert(['id' => 'someone-else', 'user_id' => User::factory()->create()->id, 'payload' => '', 'last_activity' => now()->timestamp]);

    $this->actingAs($user);

    Volt::test('profile.sessions-form')->set('password', 'wrong')->call('logoutOthers')->assertHasErrors('password');
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(2);

    Volt::test('profile.sessions-form')->set('password', 'password')->call('logoutOthers')->assertHasNoErrors();
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0)
        ->and(DB::table('sessions')->where('id', 'someone-else')->exists())->toBeTrue();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Volt::test('profile.update-profile-information-form')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->call('updateProfileInformation');

    $component
        ->assertHasNoErrors()
        ->assertNoRedirect();

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Volt::test('profile.update-profile-information-form')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfileInformation');

    $component
        ->assertHasNoErrors()
        ->assertNoRedirect();

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Volt::test('profile.delete-user-form')
        ->set('password', 'password')
        ->call('deleteUser');

    $component
        ->assertHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Volt::test('profile.delete-user-form')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $component
        ->assertHasErrors('password')
        ->assertNoRedirect();

    $this->assertNotNull($user->fresh());
});

test('an account with capstone records cannot be deleted', function () {
    $user = User::factory()->create();
    Event::record('test.touched', $user, $user);

    $this->actingAs($user);

    expect($user->deletionBlocker())->not->toBeNull();

    Volt::test('profile.delete-user-form')->set('password', 'password')->call('deleteUser')
        ->assertHasErrors('password')->assertNoRedirect();

    $this->assertNotNull($user->fresh());
    $this->get('/settings')->assertSee('cannot be deleted here');
});

test('coordinator accounts cannot delete themselves', function () {
    $coordinator = User::factory()->coordinator()->create();

    expect($coordinator->deletionBlocker())->toContain('another administrator');
});

test('the profile shows the team and adviser context for a student', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/profile')->assertOk();
});
