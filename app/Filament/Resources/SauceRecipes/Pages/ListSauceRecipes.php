<?php

namespace App\Filament\Resources\SauceRecipes\Pages;

use App\Filament\Resources\SauceRecipes\SauceRecipeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSauceRecipes extends ListRecords
{
    protected static string $resource = SauceRecipeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
