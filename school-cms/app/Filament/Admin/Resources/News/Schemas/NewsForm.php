<?php

namespace App\Filament\Admin\Resources\News\Schemas;

use Filament\Schemas\Components\DateTimePicker;
use Filament\Schemas\Components\FileUpload;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Select;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\TextInput;
use Filament\Schemas\Components\Textarea;
use Filament\Schemas\Components\Toggle;
use Filament\Schemas\Schema;
use Malzariey\FilamentLexicalEditor\LexicalEditor;
use Malzariey\FilamentLexicalEditor\Enums\ToolbarItem;

class NewsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('News Article')->tabs([
                Tabs\Tab::make('Content')->schema([
                    Section::make('Titles')->schema([
                        TextInput::make('title_dv')
                            ->label('Title (Dhivehi)')
                            ->required()
                            ->maxLength(255),
                            
                        TextInput::make('title_ar')
                            ->label('Title (Arabic)')
                            ->maxLength(255),
                            
                        TextInput::make('title_en')
                            ->label('Title (English)')
                            ->maxLength(255),
                    ])->columns(1),
                    
                    Section::make('Content')->schema([
                        LexicalEditor::make('content_dv')
                            ->label('Content (Dhivehi)')
                            ->required()
                            ->enabledToolbars([
                                ToolbarItem::UNDO, ToolbarItem::REDO,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::FONT_FAMILY, ToolbarItem::FONT_SIZE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::H1, ToolbarItem::H2, ToolbarItem::H3, ToolbarItem::H4,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BOLD, ToolbarItem::ITALIC, ToolbarItem::UNDERLINE, ToolbarItem::STRIKETHROUGH,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BULLET, ToolbarItem::NUMBERED,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::RIGHT, ToolbarItem::CENTER, ToolbarItem::LEFT, ToolbarItem::JUSTIFY,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LINK, ToolbarItem::IMAGE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::QUOTE, ToolbarItem::CODE,
                            ])
                            ->helperText('Rich text editor with RTL support for Dhivehi content'),
                            
                        LexicalEditor::make('content_ar')
                            ->label('Content (Arabic)')
                            ->enabledToolbars([
                                ToolbarItem::UNDO, ToolbarItem::REDO,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::FONT_FAMILY, ToolbarItem::FONT_SIZE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::H1, ToolbarItem::H2, ToolbarItem::H3, ToolbarItem::H4,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BOLD, ToolbarItem::ITALIC, ToolbarItem::UNDERLINE, ToolbarItem::STRIKETHROUGH,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BULLET, ToolbarItem::NUMBERED,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::RIGHT, ToolbarItem::CENTER, ToolbarItem::LEFT, ToolbarItem::JUSTIFY,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LINK, ToolbarItem::IMAGE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::QUOTE, ToolbarItem::CODE,
                            ])
                            ->helperText('Rich text editor with RTL support for Arabic content'),
                            
                        LexicalEditor::make('content_en')
                            ->label('Content (English)')
                            ->enabledToolbars([
                                ToolbarItem::UNDO, ToolbarItem::REDO,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::FONT_FAMILY, ToolbarItem::FONT_SIZE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::H1, ToolbarItem::H2, ToolbarItem::H3, ToolbarItem::H4,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BOLD, ToolbarItem::ITALIC, ToolbarItem::UNDERLINE, ToolbarItem::STRIKETHROUGH,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BULLET, ToolbarItem::NUMBERED,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LEFT, ToolbarItem::CENTER, ToolbarItem::RIGHT, ToolbarItem::JUSTIFY,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LINK, ToolbarItem::IMAGE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::QUOTE, ToolbarItem::CODE,
                            ])
                            ->helperText('Rich text editor for English content'),
                    ])->columns(1),
                ]),
                
                Tabs\Tab::make('Settings')->schema([
                    Section::make('Publication Settings')->schema([
                        TextInput::make('slug')
                            ->label('URL Slug')
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->helperText('Leave empty to auto-generate from title'),
                            
                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'draft' => 'Draft', 
                                'published' => 'Published', 
                                'archived' => 'Archived'
                            ])
                            ->default('draft')
                            ->required(),
                            
                        Toggle::make('is_featured')
                            ->label('Featured Article')
                            ->default(false),
                            
                        DateTimePicker::make('published_at')
                            ->label('Publication Date')
                            ->helperText('Leave empty to publish immediately when status is set to published'),
                    ])->columns(2),
                    
                    Section::make('Author & Permissions')->schema([
                        Select::make('author_id')
                            ->label('Author')
                            ->relationship('author', 'email')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->getNameAttribute() . ' (' . $record->email . ')')
                            ->searchable(['email'])
                            ->default(fn () => auth()->id())
                            ->required(),
                    ])->columns(1),
                ]),
                
                Tabs\Tab::make('Media')->schema([
                    Section::make('Article Media')->schema([
                        FileUpload::make('featured_image')
                            ->label('Featured Image')
                            ->image()
                            ->maxSize(10240)
                            ->directory('news')
                            ->visibility('public'),
                            
                        FileUpload::make('attachments')
                            ->label('Additional Files')
                            ->multiple()
                            ->maxSize(50240)
                            ->directory('news/attachments')
                            ->visibility('public'),
                    ]),
                ]),
                
                Tabs\Tab::make('Social Media')->schema([
                    Section::make('Social Media Integration')->schema([
                        Toggle::make('auto_post_social')
                            ->label('Auto-post to Social Media')
                            ->default(true)
                            ->helperText('Automatically post to social media when published'),
                            
                        Toggle::make('posted_to_twitter')
                            ->label('Posted to Twitter')
                            ->disabled()
                            ->default(false),
                            
                        Toggle::make('posted_to_facebook')
                            ->label('Posted to Facebook')
                            ->disabled()
                            ->default(false),
                            
                        Textarea::make('social_media_ids')
                            ->label('Social Media Post IDs')
                            ->disabled()
                            ->helperText('Automatically populated when posts are published'),
                    ])->columns(2),
                ]),
                
                Tabs\Tab::make('SEO')->schema([
                    Section::make('SEO Settings')->schema([
                        Textarea::make('meta_description_dv')
                            ->label('Meta Description (Dhivehi)')
                            ->maxLength(160)
                            ->rows(3),
                            
                        Textarea::make('meta_description_ar')
                            ->label('Meta Description (Arabic)')
                            ->maxLength(160)
                            ->rows(3),
                            
                        Textarea::make('meta_description_en')
                            ->label('Meta Description (English)')
                            ->maxLength(160)
                            ->rows(3),
                            
                        TextInput::make('keywords')
                            ->label('SEO Keywords')
                            ->helperText('Comma-separated keywords for search engines'),
                    ])->columns(1),
                ]),
            ]),
        ]);
    }
}
