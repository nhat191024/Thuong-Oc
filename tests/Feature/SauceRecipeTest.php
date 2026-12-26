<?php

use App\Enums\Role;
use App\Enums\VideoProvider;
use App\Filament\Resources\SauceRecipes\Pages\ListSauceRecipes;
use App\Models\Branch;
use App\Models\SauceRecipe;
use App\Models\Table;
use App\Models\User;
use App\Services\VideoLinkService;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as PermissionRole;

beforeEach(function () {
    Http::preventStrayRequests();
});

function createSauceRecipeAdmin(): User
{
    PermissionRole::firstOrCreate(['name' => Role::ADMIN->value, 'guard_name' => 'web']);
    $admin = User::create([
        'username' => 'sauce-recipe-admin',
        'password' => Hash::make('password'),
    ]);
    $admin->assignRole(Role::ADMIN->value);

    return $admin;
}

function createSauceRecipeTable(): Table
{
    $branch = Branch::create(['name' => 'Chi nhánh 1']);

    return Table::create(['name' => 'Bàn 1', 'table_number' => 1, 'branch_id' => $branch->id]);
}

it('reads supported video links', function (string $url, VideoProvider $provider, string $id, bool $isVertical) {
    expect(VideoLinkService::parse($url))->toBe(['provider' => $provider, 'id' => $id, 'is_vertical' => $isVertical]);
})->with([
    'youtube watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10', VideoProvider::YOUTUBE, 'dQw4w9WgXcQ', false],
    'youtube short host' => ['https://youtu.be/dQw4w9WgXcQ?si=abc', VideoProvider::YOUTUBE, 'dQw4w9WgXcQ', false],
    'youtube shorts' => ['https://youtube.com/shorts/dQw4w9WgXcQ', VideoProvider::YOUTUBE, 'dQw4w9WgXcQ', true],
    'without scheme' => ['m.youtube.com/watch?v=dQw4w9WgXcQ', VideoProvider::YOUTUBE, 'dQw4w9WgXcQ', false],
    'tiktok video' => ['https://www.tiktok.com/@quan.oc/video/7234567890123456789?lang=vi', VideoProvider::TIKTOK, '7234567890123456789', true],
]);

it('rejects links it cannot embed', function (string $url) {
    expect(VideoLinkService::parse($url))->toBeNull();
})->with([
    'another site' => 'https://www.facebook.com/watch?v=dQw4w9WgXcQ',
    'lookalike host' => 'https://youtube.com.example.com/watch?v=dQw4w9WgXcQ',
    'youtube channel' => 'https://www.youtube.com/@quanoc',
    'malformed id' => 'https://youtu.be/abc',
    'tiktok photo' => 'https://www.tiktok.com/@quan.oc/photo/7234567890123456789',
    'plain text' => 'video nước mắm',
]);

it('follows tiktok share links', function () {
    Http::fake([
        'vt.tiktok.com/*' => Http::response('', 301, ['Location' => 'https://www.tiktok.com/@quan.oc/video/7234567890123456789?_r=1']),
    ]);

    expect(VideoLinkService::parse('https://vt.tiktok.com/ZS123abc/'))
        ->toBe(['provider' => VideoProvider::TIKTOK, 'id' => '7234567890123456789', 'is_vertical' => true]);
});

it('does not follow a share link that leaves tiktok', function () {
    Http::fake([
        'vt.tiktok.com/*' => Http::response('', 302, ['Location' => 'http://127.0.0.1/admin']),
    ]);

    expect(VideoLinkService::parse('https://vt.tiktok.com/ZS123abc/'))->toBeNull();
    Http::assertSentCount(1);
});

it('treats an unreachable share link as unreadable', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    expect(VideoLinkService::parse('https://vm.tiktok.com/ZS123abc/'))->toBeNull();
});

it('keeps the embed data in step with the video link', function () {
    $recipe = SauceRecipe::factory()->withYoutubeVideo()->create();

    expect($recipe->videoEmbedUrl())->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?playsinline=1&rel=0');

    $recipe->update(['video_url' => null]);

    expect($recipe->fresh()->videoEmbedUrl())->toBeNull()
        ->and($recipe->fresh()->video_id)->toBeNull();
});

it('puts a new recipe after the existing ones', function () {
    $first = SauceRecipe::factory()->create();
    $second = SauceRecipe::factory()->create();

    expect($second->order)->toBe($first->order + 1);
});

it('lets an admin create a recipe with an image and a video', function () {
    Storage::fake('public');
    $this->actingAs(createSauceRecipeAdmin());

    Livewire::test(ListSauceRecipes::class)
        ->callAction(CreateAction::class, data: [
            'name' => 'Mắm me',
            'image' => UploadedFile::fake()->image('mam-me.jpg', 1600, 1200),
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ])
        ->assertHasNoActionErrors();

    $recipe = SauceRecipe::sole();

    expect($recipe->name)->toBe('Mắm me')
        ->and($recipe->video_id)->toBe('dQw4w9WgXcQ')
        ->and($recipe->getFirstMedia()->hasGeneratedConversion('preview'))->toBeTrue();
});

it('requires a name and an image and refuses an unreadable video link', function () {
    $this->actingAs(createSauceRecipeAdmin());

    Livewire::test(ListSauceRecipes::class)
        ->callAction(CreateAction::class, data: ['video_url' => 'https://example.com/video'])
        ->assertHasActionErrors(['name', 'image', 'video_url']);

    expect(SauceRecipe::count())->toBe(0);
});

it('does not reread an unchanged share link when a recipe is renamed', function () {
    Storage::fake('public');
    $this->actingAs(createSauceRecipeAdmin());

    $recipe = SauceRecipe::factory()->create();
    $recipe->forceFill([
        'video_url' => 'https://vt.tiktok.com/ZS123abc/',
        'video_provider' => VideoProvider::TIKTOK,
        'video_id' => '7234567890123456789',
    ])->saveQuietly();
    $recipe->addMedia(UploadedFile::fake()->image('mam.jpg'))->toMediaCollection();

    Livewire::test(ListSauceRecipes::class)
        ->callAction(TestAction::make(EditAction::class)->table($recipe), data: ['name' => 'Mắm gừng'])
        ->assertHasNoActionErrors();

    expect($recipe->fresh()->name)->toBe('Mắm gừng')
        ->and($recipe->fresh()->video_id)->toBe('7234567890123456789');
});

it('shows recipes in order and selects the one asked for', function () {
    $this->withoutVite();
    $table = createSauceRecipeTable();
    $second = SauceRecipe::factory()->withYoutubeVideo()->create(['name' => 'Mắm gừng', 'order' => 2]);
    $first = SauceRecipe::factory()->create(['name' => 'Mắm me', 'order' => 1]);
    SauceRecipe::factory()->create()->delete();

    $this->get(route('customer-menu.sauce-recipes', ['tableId' => $table->id, 'recipe' => $second->id]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('menu/sauce-recipes')
            ->has('recipes', 2)
            ->where('recipes.0.id', $first->id)
            ->where('recipes.0.video', null)
            ->where('recipes.1.video.is_vertical', false)
            ->where('selectedId', $second->id));

    $this->get(route('customer-menu.sauce-recipes', ['tableId' => $table->id, 'recipe' => 999]))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('selectedId', $first->id));
});

it('shows an empty recipe page when there are none', function () {
    $this->withoutVite();

    $this->get(route('customer-menu.sauce-recipes', createSauceRecipeTable()->id))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('recipes', 0)->where('selectedId', null));
});

it('returns not found for an unknown table', function () {
    $this->get(route('customer-menu.sauce-recipes', 'unknown-table'))->assertNotFound();
});

it('gives the menu the recipe names for its dropdown', function () {
    $this->withoutVite();
    $recipe = SauceRecipe::factory()->create(['name' => 'Mắm me']);

    $this->get(route('customer-menu.index', createSauceRecipeTable()->id))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('menu/index')
            ->where('sauceRecipes', [['id' => $recipe->id, 'name' => 'Mắm me']]));
});
