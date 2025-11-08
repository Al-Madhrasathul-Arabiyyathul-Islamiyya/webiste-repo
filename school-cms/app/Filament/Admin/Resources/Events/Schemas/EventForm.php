<?php

namespace App\Filament\Admin\Resources\Events\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->required(),
                Select::make('status')
                    ->options(['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'])
                    ->default('draft')
                    ->required(),
                Toggle::make('is_featured')
                    ->required(),
                DateTimePicker::make('event_start')
                    ->required(),
                DateTimePicker::make('event_end')
                    ->required(),
                TextInput::make('location')
                    ->default(null),
                Toggle::make('is_all_day')
                    ->required(),
                DateTimePicker::make('published_at'),
                Select::make('author_id')
                    ->relationship('author', 'name')
                    ->required(),
                Toggle::make('posted_to_twitter')
                    ->required(),
                Toggle::make('posted_to_facebook')
                    ->required(),
                Textarea::make('social_media_ids')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('meta')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
