<?php

namespace App\Http\Controllers;

use App\Models\SauceRecipe;
use App\Models\Table;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerSauceRecipeController extends Controller
{
    /**
     * Display the sauce mixing recipes for a customer sitting at the given table.
     */
    public function index(Request $request, string $tableId): Response
    {
        $table = Table::findOrFail($tableId);

        $recipes = SauceRecipe::with('media')
            ->orderBy('order')
            ->orderBy('id')
            ->get()
            ->map(fn (SauceRecipe $recipe): array => [
                'id' => $recipe->id,
                'name' => $recipe->name,
                'image' => $recipe->getFirstMediaUrl('default', 'preview'),
                'video' => $recipe->videoEmbedUrl() ? [
                    'url' => $recipe->videoEmbedUrl(),
                    'is_vertical' => $recipe->video_is_vertical,
                ] : null,
            ]);

        $selected = $recipes->firstWhere('id', $request->integer('recipe')) ?? $recipes->first();

        return Inertia::render('menu/sauce-recipes', [
            'tableId' => $table->id,
            'recipes' => $recipes,
            'selectedId' => $selected['id'] ?? null,
        ]);
    }
}
