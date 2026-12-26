<?php

namespace App\Filament\Resources\SauceRecipes\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class SauceRecipesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order')
                    ->label(__('Thứ tự')),
                SpatieMediaLibraryImageColumn::make('image')
                    ->label(__('Ảnh'))
                    ->collection('default')
                    ->conversion('preview'),
                TextColumn::make('name')
                    ->label(__('Tên'))
                    ->searchable(),
                TextColumn::make('video_provider')
                    ->label(__('Video'))
                    ->badge()
                    ->formatStateUsing(fn ($state): string => ucfirst($state->value))
                    ->placeholder(__('Chưa có')),
                TextColumn::make('updated_at')
                    ->label(__('Cập nhật lúc'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make()
                    ->native(false),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->defaultSort('order', 'asc')
            ->reorderable('order');
    }
}
