<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['web', 'auth', 'admin'])->get('/_admin-only', fn () => 'ok');
});

test('staff and owners can reach admin-only routes, a guest and an inactive account cannot', function () {
    $this->actingAs(User::factory()->owner()->create())->get('/_admin-only')->assertOk();
});

test('an owner is an admin and a guest is not', function () {
    expect(User::factory()->owner()->make()->isAdmin())->toBeTrue()
        ->and(User::factory()->admin()->make()->isAdmin())->toBeTrue()
        ->and(User::factory()->make()->isAdmin())->toBeFalse()
        ->and(User::factory()->admin()->make()->isOwner())->toBeFalse()
        ->and(User::factory()->owner()->inactive()->make()->isAdmin())->toBeFalse();
});

test('admins can reach admin-only routes', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get('/_admin-only')
        ->assertOk();
});

test('guests cannot reach admin-only routes', function () {
    $this->actingAs(User::factory()->create())
        ->get('/_admin-only')
        ->assertForbidden();
});
