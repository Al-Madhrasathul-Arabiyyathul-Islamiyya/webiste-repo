<?php

use App\Services\ContentConversionService;

beforeEach(function () {
    $this->service = new ContentConversionService();
});

describe('ContentConversionService', function () {
    test('converts plain text to html', function () {
        $plainText = 'This is plain text content';
        $result = $this->service->convertToHtml($plainText);
        
        expect($result)->toBe('This is plain text content');
    });
    
    test('handles empty content', function () {
        expect($this->service->convertToHtml(''))->toBe('')
            ->and($this->service->convertToHtml(null))->toBe('')
            ->and($this->service->convertToHtml([]))->toBe('');
    });
    
    test('converts lexical paragraph to html', function () {
        $lexicalContent = [
            'root' => [
                'children' => [
                    [
                        'type' => 'paragraph',
                        'children' => [
                            [
                                'type' => 'text',
                                'text' => 'This is a paragraph.'
                            ]
                        ]
                    ]
                ]
            ]
        ];
        
        $result = $this->service->convertToHtml($lexicalContent);
        
        expect($result)->toContain('<p>')
            ->and($result)->toContain('This is a paragraph.')
            ->and($result)->toContain('</p>');
    });
    
    test('converts lexical heading to html', function () {
        $lexicalContent = [
            'root' => [
                'children' => [
                    [
                        'type' => 'heading',
                        'tag' => 'h1',
                        'children' => [
                            [
                                'type' => 'text',
                                'text' => 'Main Heading'
                            ]
                        ]
                    ]
                ]
            ]
        ];
        
        $result = $this->service->convertToHtml($lexicalContent);
        
        expect($result)->toContain('<h1>')
            ->and($result)->toContain('Main Heading')
            ->and($result)->toContain('</h1>');
    });
    
    test('converts lexical list to html', function () {
        $lexicalContent = [
            'root' => [
                'children' => [
                    [
                        'type' => 'list',
                        'listType' => 'bullet',
                        'children' => [
                            [
                                'type' => 'listitem',
                                'children' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'First item'
                                    ]
                                ]
                            ],
                            [
                                'type' => 'listitem',
                                'children' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'Second item'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];
        
        $result = $this->service->convertToHtml($lexicalContent);
        
        expect($result)->toContain('<ul>')
            ->and($result)->toContain('<li>First item</li>')
            ->and($result)->toContain('<li>Second item</li>')
            ->and($result)->toContain('</ul>');
    });
    
    test('converts lexical numbered list to html', function () {
        $lexicalContent = [
            'root' => [
                'children' => [
                    [
                        'type' => 'list',
                        'listType' => 'number',
                        'children' => [
                            [
                                'type' => 'listitem',
                                'children' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'First item'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];
        
        $result = $this->service->convertToHtml($lexicalContent);
        
        expect($result)->toContain('<ol>')
            ->and($result)->toContain('<li>First item</li>')
            ->and($result)->toContain('</ol>');
    });
    
    test('converts lexical link to html', function () {
        $lexicalContent = [
            'root' => [
                'children' => [
                    [
                        'type' => 'paragraph',
                        'children' => [
                            [
                                'type' => 'link',
                                'url' => 'https://example.com',
                                'children' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'Example Link'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];
        
        $result = $this->service->convertToHtml($lexicalContent);
        
        expect($result)->toContain('<a href="https://example.com">')
            ->and($result)->toContain('Example Link')
            ->and($result)->toContain('</a>');
    });
    
    test('handles text formatting in lexical content', function () {
        $lexicalContent = [
            'root' => [
                'children' => [
                    [
                        'type' => 'paragraph',
                        'children' => [
                            [
                                'type' => 'text',
                                'text' => 'Bold text',
                                'format' => 'bold'
                            ],
                            [
                                'type' => 'text',
                                'text' => ' and '
                            ],
                            [
                                'type' => 'text',
                                'text' => 'italic text',
                                'format' => 'italic'
                            ]
                        ]
                    ]
                ]
            ]
        ];
        
        $result = $this->service->convertToHtml($lexicalContent);
        
        expect($result)->toContain('<strong>Bold text</strong>')
            ->and($result)->toContain('<em>italic text</em>')
            ->and($result)->toContain(' and ');
    });
    
    test('handles rtl content direction', function () {
        $lexicalContent = [
            'root' => [
                'children' => [
                    [
                        'type' => 'paragraph',
                        'direction' => 'rtl',
                        'children' => [
                            [
                                'type' => 'text',
                                'text' => 'ކުރީ ހުރި ވީދެ'
                            ]
                        ]
                    ]
                ]
            ]
        ];
        
        $result = $this->service->convertToHtml($lexicalContent);
        
        expect($result)->toContain('dir="rtl"')
            ->and($result)->toContain('ކުރީ ހުރި ވީދެ');
    });
    
    test('handles nested content structures', function () {
        $lexicalContent = [
            'root' => [
                'children' => [
                    [
                        'type' => 'paragraph',
                        'children' => [
                            [
                                'type' => 'text',
                                'text' => 'Paragraph with '
                            ],
                            [
                                'type' => 'link',
                                'url' => 'https://example.com',
                                'children' => [
                                    [
                                        'type' => 'text',
                                        'text' => 'a link',
                                        'format' => 'bold'
                                    ]
                                ]
                            ],
                            [
                                'type' => 'text',
                                'text' => ' inside.'
                            ]
                        ]
                    ]
                ]
            ]
        ];
        
        $result = $this->service->convertToHtml($lexicalContent);
        
        expect($result)->toContain('<p>')
            ->and($result)->toContain('Paragraph with ')
            ->and($result)->toContain('<a href="https://example.com">')
            ->and($result)->toContain('<strong>a link</strong>')
            ->and($result)->toContain('</a>')
            ->and($result)->toContain(' inside.')
            ->and($result)->toContain('</p>');
    });
    
    test('handles malformed lexical content gracefully', function () {
        $malformedContent = [
            'invalid' => 'structure'
        ];
        
        $result = $this->service->convertToHtml($malformedContent);
        
        // Should not crash and return empty string or handle gracefully
        expect($result)->toBeString();
    });
    
    test('handles json string input', function () {
        $lexicalContent = [
            'root' => [
                'children' => [
                    [
                        'type' => 'paragraph',
                        'children' => [
                            [
                                'type' => 'text',
                                'text' => 'JSON string content'
                            ]
                        ]
                    ]
                ]
            ]
        ];
        
        $jsonString = json_encode($lexicalContent);
        $result = $this->service->convertToHtml($jsonString);
        
        expect($result)->toContain('<p>')
            ->and($result)->toContain('JSON string content')
            ->and($result)->toContain('</p>');
    });
});