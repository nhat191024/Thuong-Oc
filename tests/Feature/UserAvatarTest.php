<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('keeps the generated avatar link untouched', function () {
    $user = User::create(['username' => 'khach', 'name' => 'Khách', 'password' => 'password']);

    expect($user->avatar_url)
        ->toBe($user->avatar)
        ->toStartWith('https://ui-avatars.com/api/');
});

it('links a stored avatar from the root of the site', function () {
    $user = new User(['avatar' => 'avatars/khach.png']);

    expect($user->avatar_url)->toBe(asset('storage/avatars/khach.png'));
});

it('has no avatar link when the user has no avatar', function () {
    expect((new User)->avatar_url)->toBeNull();
});

it('shares the avatar link with the frontend', function () {
    $user = User::create(['username' => 'khach', 'name' => 'Khách', 'password' => 'password']);

    $this->actingAs($user)
        ->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.avatar_url', $user->avatar));
});
