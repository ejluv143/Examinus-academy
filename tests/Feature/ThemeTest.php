<?php

use App\Models\User;

test('signed-in pages carry the default, light and dark switcher', function () {
    $this->actingAs(User::factory()->coordinator()->create())->get('/dashboard')
        ->assertOk()->assertSee('dimmer-controls', false)->assertSee('aria-label="Theme"', false)->assertSee('Navy sidebar, light pages')->assertSee('Everything light')->assertSee('Easy on the eyes at night');
    $this->actingAs(User::factory()->create())->get(route('student.dashboard'))->assertOk()->assertSee('dimmer-controls', false);
    $this->actingAs(User::factory()->faculty()->create())->get('/dashboard')->assertOk()->assertSee('dimmer-controls', false);
});

test('the saved theme is applied before the page paints, on every layout', function () {
    $this->actingAs(User::factory()->coordinator()->create())->get('/dashboard')->assertSee("localStorage.getItem('dimmer-theme')", false)->assertSee('dataset.theme', false)->assertSee("classList.add('dark')", false);
    auth()->forgetGuards();
    $this->get('/login')->assertOk()->assertSee("localStorage.getItem('dimmer-theme')", false);
});

test('the dark palette redefines the design tokens', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain(':root.dark')->toContain('@custom-variant dark')->toContain('--color-surface-container-lowest: #0a0f19')->toContain('data-theme="light"');
    // every colour token of the light palette has a dark counterpart
    $theme = substr($css, strpos($css, '@theme'), strpos($css, '/* The mockup pairs') - strpos($css, '@theme'));
    $dark = substr($css, strpos($css, ':root.dark {'));
    $dark = substr($dark, 0, strpos($dark, '}'));
    preg_match_all('/--color-([a-z0-9-]+):/', $theme, $light);
    preg_match_all('/--color-([a-z0-9-]+):/', $dark, $dk);
    $missing = array_diff(array_unique($light[1]), array_unique($dk[1]), ['primary-400', 'primary-500']);

    expect($missing)->toBe([]);
});

test('there are three separate themes and the device setting does not pick one', function () {
    $controls = file_get_contents(resource_path('views/vendor/dimmer/components/controls.blade.php'));
    $init = file_get_contents(resource_path('views/partials/theme-init.blade.php'));

    // default, light and dark: no prefers-color-scheme anywhere, and only dark adds the dark class
    expect($controls)->toContain("['default', 'Default'")->toContain("['light', 'Light'")->toContain("['dark', 'Dark'")->not->toContain('prefers-color-scheme')
        ->and($init)->not->toContain('prefers-color-scheme')->toContain("'default', 'light', 'dark'")->toContain("if (t === 'dark')");
    expect(file_get_contents(base_path('lang/vendor/dimmer/en/dimmer.php')))->toContain('Default theme')->toContain('Light theme')->toContain('Dark theme');
});

test('the light theme has its own light sidebar and the default theme keeps the navy one', function () {
    $css = file_get_contents(base_path('resources/css/app.css'));

    expect($css)->toContain(':root[data-theme="light"] aside[aria-label$="navigation"]')->toContain('--color-inverse-surface: #ffffff')
        ->and($css)->toContain('--color-inverse-surface: #213145');   // the default (and dark) sidebar stays navy
});

test('every layout carries the loading bar, and signed-in pages carry the skeleton', function () {
    $this->get('/login')->assertSee('id="page-loader"', false);
    $this->get('/register?role=student')->assertSee('id="page-loader"', false);

    $this->actingAs(User::factory()->student()->create())->get('/student')
        ->assertSee('id="page-loader"', false)->assertSee('id="page-skeleton"', false)->assertSee('id="app-main"', false);
});

test('logging out asks first, and confirming signs the person out', function () {
    $user = User::factory()->student()->create();

    $this->actingAs($user)->get('/student')
        ->assertSee('Log out of Examinus Academy?')->assertSee('confirm-logout', false)->assertSee('Cancel');

    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});
