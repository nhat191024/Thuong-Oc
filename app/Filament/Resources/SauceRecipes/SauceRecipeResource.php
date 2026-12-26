<?php

namespace App\Filament\Resources\SauceRecipes;

use App\Models\SauceRecipe;

use BackedEnum;

use App\Filament\Resources\SauceRecipes\Pages\ListSauceRecipes;
use App\Filament\Resources\SauceRecipes\Schemas\SauceRecipeForm;
use App\Filament\Resources\SauceRecipes\Tables\SauceRecipesTable;

use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SauceRecipeResource extends Resource
{
    protected static ?string $model = SauceRecipe::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    public static function getModelLabel(): string
    {
        return __('Công thức pha mắm');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Công thức pha mắm');
    }

    public static function form(Schema $schema): Schema
    {
        return SauceRecipeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SauceRecipesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSauceRecipes::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
