<?php

namespace App\Filament\Admin\Resources\News\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Action;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title_dv')
                    ->label('Title (Dhivehi)')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 50 ? $state : null;
                    }),
                    
                TextColumn::make('title_en')
                    ->label('Title (English)')
                    ->searchable()
                    ->limit(50)
                    ->toggleable()
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 50 ? $state : null;
                    }),
                    
                SelectColumn::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ])
                    ->selectablePlaceholder(false),
                    
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->trueIcon('heroicon-s-star')
                    ->falseIcon('heroicon-o-star')
                    ->sortable(),
                    
                TextColumn::make('author.name')
                    ->label('Author')
                    ->getStateUsing(fn ($record) => $record->author?->getNameAttribute())
                    ->searchable()
                    ->sortable(),
                    
                TextColumn::make('published_at')
                    ->label('Published')
                    ->dateTime('M j, Y g:i A')
                    ->sortable()
                    ->placeholder('Not scheduled'),
                    
                IconColumn::make('posted_to_twitter')
                    ->label('Twitter')
                    ->boolean()
                    ->toggleable()
                    ->trueColor('primary')
                    ->falseColor('gray'),
                    
                IconColumn::make('posted_to_facebook')
                    ->label('Facebook')
                    ->boolean()
                    ->toggleable()
                    ->trueColor('primary')
                    ->falseColor('gray'),
                    
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('M j, Y g:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                    
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime('M j, Y g:i A')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ]),
                    
                Filter::make('featured')
                    ->label('Featured Articles')
                    ->query(fn (Builder $query): Builder => $query->where('is_featured', true)),
                    
                Filter::make('my_articles')
                    ->label('My Articles')
                    ->query(fn (Builder $query): Builder => $query->where('author_id', auth()->id()))
                    ->visible(fn (): bool => !auth()->user()->hasRole(['super_admin', 'admin'])),
                    
                Filter::make('social_posted')
                    ->label('Posted to Social')
                    ->query(fn (Builder $query): Builder => $query->where(function ($q) {
                        $q->where('posted_to_twitter', true)->orWhere('posted_to_facebook', true);
                    })),
                    
                SelectFilter::make('author')
                    ->relationship('author', 'email')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->getNameAttribute() . ' (' . $record->email . ')')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('Preview')
                    ->icon('heroicon-s-eye')
                    ->url(fn ($record) => route('news.show', $record->slug ?? $record->id))
                    ->openUrlInNewTab()
                    ->visible(fn ($record) => $record->status === 'published'),
                    
                EditAction::make(),
                
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalDescription('Are you sure you want to delete this news article? This action cannot be undone.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->requiresConfirmation(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped()
            ->persistSortInSession()
            ->persistSearchInSession()
            ->persistFiltersInSession();
    }
}
