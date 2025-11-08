<?php

namespace App\Filament\Admin\Resources\Pages\Tables;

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

class PagesTable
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
                    
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(),
                    
                SelectColumn::make('content_type')
                    ->label('Type')
                    ->options([
                        'institutional' => 'Institutional',
                        'general' => 'General',
                        'history' => 'History',
                        'governance' => 'Governance',
                        'academics' => 'Academics',
                        'policies' => 'Policies',
                        'contact' => 'Contact',
                    ])
                    ->selectablePlaceholder(false),
                    
                SelectColumn::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ])
                    ->selectablePlaceholder(false),
                    
                IconColumn::make('featured')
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
                SelectFilter::make('content_type')
                    ->label('Content Type')
                    ->options([
                        'institutional' => 'Institutional Pages',
                        'general' => 'General Pages',
                        'history' => 'School History',
                        'governance' => 'Governance & Leadership',
                        'academics' => 'Academic Information',
                        'policies' => 'Policies & Guidelines',
                        'contact' => 'Contact Information',
                    ]),
                    
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ]),
                    
                Filter::make('featured')
                    ->label('Featured Pages')
                    ->query(fn (Builder $query): Builder => $query->where('featured', true)),
                    
                Filter::make('my_pages')
                    ->label('My Pages')
                    ->query(fn (Builder $query): Builder => $query->where('author_id', auth()->id()))
                    ->visible(fn (): bool => !auth()->user()->hasRole(['super_admin', 'admin'])),
                    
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
                    ->url(fn ($record) => route('pages.show', $record->slug ?? $record->id))
                    ->openUrlInNewTab()
                    ->visible(fn ($record) => $record->status === 'published'),
                    
                EditAction::make(),
                
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->modalDescription('Are you sure you want to delete this page? This action cannot be undone.'),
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
