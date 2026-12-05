<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to login from the roadmap and overview', function (string $path) {
    $this->get($path)->assertRedirect('/login');
})->with(['/roadmap', '/overview']);

test('authenticated users can open both roadmap application pages', function (string $path, string $component) {
    $this->actingAs(User::factory()->create());

    $this->get($path)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['/roadmap', 'roadmap'],
    ['/overview', 'overview'],
]);
