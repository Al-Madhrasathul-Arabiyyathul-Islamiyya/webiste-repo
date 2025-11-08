<?php

namespace App\Filament\Admin\Resources\Pages\Schemas;

use Filament\Schemas\Components\FileUpload;
use Filament\Schemas\Components\Hidden;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Select;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\TextInput;
use Filament\Schemas\Components\Textarea;
use Filament\Schemas\Components\Toggle;
use Filament\Schemas\Schema;
use Malzariey\FilamentLexicalEditor\LexicalEditor;
use Malzariey\FilamentLexicalEditor\Enums\ToolbarItem;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Page Content')->tabs([
                Tabs\Tab::make('Basic Information')->schema([
                    Section::make('Page Settings')->schema([
                        TextInput::make('slug')
                            ->label('Page Slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->helperText('URL-friendly identifier (e.g., "about-us", "mission-vision")')
                            ->reactive(),
                            
                        Select::make('content_type')
                            ->label('Content Type')
                            ->options([
                                'institutional' => 'Institutional (About, Mission, Vision)',
                                'general' => 'General Page',
                                'history' => 'School History',
                                'governance' => 'Governance & Leadership',
                                'academics' => 'Academic Information',
                                'policies' => 'Policies & Guidelines',
                                'contact' => 'Contact Information',
                            ])
                            ->required()
                            ->native(false)
                            ->helperText('Select the type of content this page will contain'),
                            
                        Select::make('status')
                            ->label('Publication Status')
                            ->options([
                                'draft' => 'Draft',
                                'published' => 'Published',
                                'archived' => 'Archived'
                            ])
                            ->default('draft')
                            ->required()
                            ->native(false),
                            
                        Toggle::make('featured')
                            ->label('Featured Page')
                            ->helperText('Feature this page in main navigation or homepage'),
                            
                        Hidden::make('author_id')
                            ->default(auth()->id()),
                    ])->columns(2),
                ]),
                
                Tabs\Tab::make('Content (Dhivehi)')->schema([
                    Section::make('Dhivehi Content')->schema([
                        TextInput::make('title_dv')
                            ->label('Title (Dhivehi)')
                            ->required()
                            ->maxLength(255),
                            
                        Textarea::make('excerpt_dv')
                            ->label('Excerpt (Dhivehi)')
                            ->maxLength(500)
                            ->rows(3)
                            ->helperText('Brief summary of the page content'),
                            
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
                                ToolbarItem::BOLD, ToolbarItem::ITALIC, ToolbarItem::UNDERLINE,
                                ToolbarItem::STRIKETHROUGH, ToolbarItem::SUBSCRIPT, ToolbarItem::SUPERSCRIPT,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::QUOTE, ToolbarItem::BULLET, ToolbarItem::NUMBERED,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::RIGHT, ToolbarItem::CENTER, ToolbarItem::LEFT, ToolbarItem::JUSTIFY,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LINK, ToolbarItem::IMAGE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::TABLE,
                            ])
                            ->helperText('Rich text content with RTL support for Dhivehi'),
                    ]),
                ]),
                
                Tabs\Tab::make('Content (Arabic)')->schema([
                    Section::make('Arabic Content')->schema([
                        TextInput::make('title_ar')
                            ->label('Title (Arabic)')
                            ->maxLength(255),
                            
                        Textarea::make('excerpt_ar')
                            ->label('Excerpt (Arabic)')
                            ->maxLength(500)
                            ->rows(3),
                            
                        LexicalEditor::make('content_ar')
                            ->label('Content (Arabic)')
                            ->enabledToolbars([
                                ToolbarItem::UNDO, ToolbarItem::REDO,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::FONT_FAMILY, ToolbarItem::FONT_SIZE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::H1, ToolbarItem::H2, ToolbarItem::H3, ToolbarItem::H4,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BOLD, ToolbarItem::ITALIC, ToolbarItem::UNDERLINE,
                                ToolbarItem::STRIKETHROUGH, ToolbarItem::SUBSCRIPT, ToolbarItem::SUPERSCRIPT,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::QUOTE, ToolbarItem::BULLET, ToolbarItem::NUMBERED,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::RIGHT, ToolbarItem::CENTER, ToolbarItem::LEFT, ToolbarItem::JUSTIFY,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LINK, ToolbarItem::IMAGE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::TABLE,
                            ])
                            ->helperText('Rich text content with RTL support for Arabic'),
                    ]),
                ]),
                
                Tabs\Tab::make('Content (English)')->schema([
                    Section::make('English Content')->schema([
                        TextInput::make('title_en')
                            ->label('Title (English)')
                            ->maxLength(255),
                            
                        Textarea::make('excerpt_en')
                            ->label('Excerpt (English)')
                            ->maxLength(500)
                            ->rows(3),
                            
                        LexicalEditor::make('content_en')
                            ->label('Content (English)')
                            ->enabledToolbars([
                                ToolbarItem::UNDO, ToolbarItem::REDO,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::FONT_FAMILY, ToolbarItem::FONT_SIZE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::H1, ToolbarItem::H2, ToolbarItem::H3, ToolbarItem::H4,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::BOLD, ToolbarItem::ITALIC, ToolbarItem::UNDERLINE,
                                ToolbarItem::STRIKETHROUGH, ToolbarItem::SUBSCRIPT, ToolbarItem::SUPERSCRIPT,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::QUOTE, ToolbarItem::BULLET, ToolbarItem::NUMBERED,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LEFT, ToolbarItem::CENTER, ToolbarItem::RIGHT, ToolbarItem::JUSTIFY,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::LINK, ToolbarItem::IMAGE,
                                ToolbarItem::DIVIDER,
                                ToolbarItem::TABLE,
                            ])
                            ->helperText('Rich text content for English'),
                    ]),
                ]),
                
                Tabs\Tab::make('Media & SEO')->schema([
                    Section::make('Featured Image')->schema([
                        FileUpload::make('featured_image')
                            ->label('Featured Image')
                            ->image()
                            ->maxSize(5120)
                            ->directory('pages/featured')
                            ->helperText('Featured image for the page (max 5MB)'),
                    ]),
                    
                    Section::make('SEO Settings')->schema([
                        TextInput::make('meta_title')
                            ->label('Meta Title')
                            ->maxLength(60)
                            ->helperText('SEO title (recommended: 50-60 characters)'),
                            
                        Textarea::make('meta_description')
                            ->label('Meta Description')
                            ->maxLength(160)
                            ->rows(3)
                            ->helperText('SEO description (recommended: 150-160 characters)'),
                            
                        TextInput::make('keywords')
                            ->label('Keywords')
                            ->helperText('Comma-separated keywords for SEO'),
                    ]),
                ]),
            ]),
        ]);
    }
}