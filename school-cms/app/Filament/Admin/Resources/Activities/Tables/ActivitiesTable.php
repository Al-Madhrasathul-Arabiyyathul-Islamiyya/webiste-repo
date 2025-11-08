<?php

namespace App\Filament\Admin\Resources\Activities\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name_dv')
                    ->label('Name (Dhivehi)')
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('name_en')
                    ->label('Name (English)')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                    
                SelectColumn::make('activity_type')
                    ->label('Type')
                    ->options([
                        'club' => 'Club',
                        'uniform_body' => 'Uniform Body',
                    ])
                    ->sortable(),
                    
                SelectColumn::make('activity_status')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ])
                    ->sortable(),
                    
                TextColumn::make('moderators_count')
                    ->label('Moderators')
                    ->counts('moderators')
                    ->sortable(),
                    
                TextColumn::make('posts_count')
                    ->label('Posts')
                    ->counts('posts')
                    ->sortable(),
                    
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('activity_type')
                    ->label('Activity Type')
                    ->options([
                        'club' => 'Clubs',
                        'uniform_body' => 'Uniform Bodies',
                    ]),
                    
                SelectFilter::make('activity_status')
                    ->label('Status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ]),
                    
                Filter::make('has_moderators')
                    ->label('Has Moderators')
                    ->query(fn (Builder $query): Builder => $query->has('moderators')),
                    
                Filter::make('my_activities')
                    ->label('My Activities')
                    ->query(fn (Builder $query): Builder => $query->whereHas('moderators', fn ($q) => $q->where('users.id', auth()->id())))
                    ->visible(fn (): bool => !auth()->user()->hasRole(['super_admin', 'admin'])),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
