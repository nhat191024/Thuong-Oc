<?php

namespace App\Filament\Resources\SauceRecipes\Schemas;

use App\Models\SauceRecipe;
use App\Services\VideoLinkService;
use Closure;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SauceRecipeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('Tên'))
                    ->placeholder(__('Nhập tên công thức'))
                    ->maxLength(255)
                    ->columnSpanFull()
                    ->required(),
                SpatieMediaLibraryFileUpload::make('image')
                    ->label(__('Ảnh'))
                    ->collection('default')
                    ->conversion('preview')
                    ->disk('public')
                    ->visibility('public')
                    ->image()
                    ->maxSize(10240)
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('video_url')
                    ->label(__('Link video YouTube hoặc TikTok'))
                    ->placeholder('https://www.youtube.com/watch?v=...')
                    ->helperText(__('Có thể để trống.'))
                    ->maxLength(500)
                    ->rule(fn (?SauceRecipe $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if ($record?->video_id && $record->video_url === $value) {
                            return;
                        }

                        if (VideoLinkService::parse((string) $value) === null) {
                            $fail(__('Không đọc được video. Hãy dán link video YouTube hoặc TikTok.'));
                        }
                    })
                    ->columnSpanFull(),
            ]);
    }
}
