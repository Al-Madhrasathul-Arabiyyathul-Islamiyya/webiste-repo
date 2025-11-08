<?php

namespace App\Filament\Admin\Resources\Activities\Schemas;

use App\Models\User;
use Filament\Schemas\Components\FileUpload;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Select;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\TextInput;
use Filament\Schemas\Components\Textarea;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Malzariey\FilamentLexicalEditor\LexicalEditor;
use Malzariey\FilamentLexicalEditor\Enums\ToolbarItem;

class ActivityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Activity Details')->tabs([
                Tabs\Tab::make('Basic Information')->schema([
                    Section::make('Activity Details')->schema([
                        Select::make('activity_type')
                            ->label('Activity Type')
                            ->options([
                                'club' => 'Club',
                                'uniform_body' => 'Uniform Body',
                            ])
                            ->required()
                            ->native(false),
                            
                        Select::make('activity_status')
                            ->label('Status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required()
                            ->native(false),
                    ])->columns(2),
                    
                    Section::make('Names')->schema([
                        TextInput::make('name_dv')
                            ->label('Name (Dhivehi)')
                            ->required()
                            ->maxLength(255),
                            
                        TextInput::make('name_ar')
                            ->label('Name (Arabic)')
                            ->maxLength(255),
                            
                        TextInput::make('name_en')
                            ->label('Name (English)')
                            ->maxLength(255),
                    ])->columns(1),
                    
                    Section::make('Descriptions')->schema([
                        LexicalEditor::make('description_dv')
                            ->label('Description (Dhivehi)')
                            ->enabledToolbars([
                                ToolbarItem::UNDO, ToolbarItem::REDO,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BOLD, ToolbarItem::ITALIC, ToolbarItem::UNDERLINE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BULLET, ToolbarItem::NUMBERED,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::RIGHT, ToolbarItem::CENTER, ToolbarItem::LEFT,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LINK,
                            ])
                            ->helperText('Rich text description with RTL support for Dhivehi'),
                            
                        LexicalEditor::make('description_ar')
                            ->label('Description (Arabic)')
                            ->enabledToolbars([
                                ToolbarItem::UNDO, ToolbarItem::REDO,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BOLD, ToolbarItem::ITALIC, ToolbarItem::UNDERLINE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BULLET, ToolbarItem::NUMBERED,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::RIGHT, ToolbarItem::CENTER, ToolbarItem::LEFT,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LINK,
                            ])
                            ->helperText('Rich text description with RTL support for Arabic'),
                            
                        LexicalEditor::make('description_en')
                            ->label('Description (English)')
                            ->enabledToolbars([
                                ToolbarItem::UNDO, ToolbarItem::REDO,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BOLD, ToolbarItem::ITALIC, ToolbarItem::UNDERLINE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BULLET, ToolbarItem::NUMBERED,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LEFT, ToolbarItem::CENTER, ToolbarItem::RIGHT,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LINK,
                            ])
                            ->helperText('Rich text description for English'),
                    ])->columns(1),
                ]),
                
                Tabs\Tab::make('Moderators')->schema([
                    Section::make('Activity Moderators')->schema([
                        Select::make('moderators')
                            ->label('Assign Moderators')
                            ->relationship('moderators', 'email')
                            ->getOptionLabelFromRecordUsing(fn (Model $record) => $record->getNameAttribute() . ' (' . $record->email . ')')
                            ->multiple()
                            ->searchable(['email'])
                            ->preload()
                            ->helperText('Users assigned as moderators will have management access to this activity.'),
                    ]),
                ]),
            ]),
        ]);
    }
}
