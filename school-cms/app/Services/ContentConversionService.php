<?php

namespace App\Services;

class ContentConversionService
{
    /**
     * Convert content to HTML format.
     *
     * @param mixed $content
     * @return string
     */
    public function convertToHtml($content): string
    {
        if (empty($content)) {
            return '';
        }

        // Handle JSON string input
        if (is_string($content) && $this->isJson($content)) {
            $content = json_decode($content, true);
        }

        // Handle plain text
        if (is_string($content)) {
            return $content;
        }

        // Handle empty array
        if (is_array($content) && empty($content)) {
            return '';
        }

        // Handle Lexical JSON structure
        if (is_array($content) && isset($content['root'])) {
            return $this->convertLexicalToHtml($content);
        }

        // Handle malformed content gracefully
        return '';
    }

    /**
     * Convert Lexical JSON structure to HTML.
     *
     * @param array $lexicalContent
     * @return string
     */
    private function convertLexicalToHtml(array $lexicalContent): string
    {
        if (!isset($lexicalContent['root']['children'])) {
            return '';
        }

        $html = '';
        foreach ($lexicalContent['root']['children'] as $node) {
            $html .= $this->convertNode($node);
        }

        return $html;
    }

    /**
     * Convert a single Lexical node to HTML.
     *
     * @param array $node
     * @return string
     */
    private function convertNode(array $node): string
    {
        $type = $node['type'] ?? '';
        $html = '';

        switch ($type) {
            case 'paragraph':
                $direction = isset($node['direction']) ? ' dir="' . $node['direction'] . '"' : '';
                $html = '<p' . $direction . '>' . $this->convertChildren($node['children'] ?? []) . '</p>';
                break;

            case 'heading':
                $tag = $node['tag'] ?? 'h1';
                $html = '<' . $tag . '>' . $this->convertChildren($node['children'] ?? []) . '</' . $tag . '>';
                break;

            case 'list':
                $listType = $node['listType'] ?? 'bullet';
                $tag = $listType === 'number' ? 'ol' : 'ul';
                $html = '<' . $tag . '>' . $this->convertChildren($node['children'] ?? []) . '</' . $tag . '>';
                break;

            case 'listitem':
                $html = '<li>' . $this->convertChildren($node['children'] ?? []) . '</li>';
                break;

            case 'link':
                $url = $node['url'] ?? '#';
                $html = '<a href="' . htmlspecialchars($url) . '">' . $this->convertChildren($node['children'] ?? []) . '</a>';
                break;

            case 'text':
                $text = $node['text'] ?? '';
                $format = $node['format'] ?? '';
                
                if ($format === 'bold') {
                    $html = '<strong>' . htmlspecialchars($text) . '</strong>';
                } elseif ($format === 'italic') {
                    $html = '<em>' . htmlspecialchars($text) . '</em>';
                } else {
                    $html = htmlspecialchars($text);
                }
                break;

            default:
                // Handle unknown node types by converting their children
                if (isset($node['children'])) {
                    $html = $this->convertChildren($node['children']);
                }
                break;
        }

        return $html;
    }

    /**
     * Convert an array of child nodes to HTML.
     *
     * @param array $children
     * @return string
     */
    private function convertChildren(array $children): string
    {
        $html = '';
        foreach ($children as $child) {
            $html .= $this->convertNode($child);
        }
        return $html;
    }

    /**
     * Check if a string is valid JSON.
     *
     * @param string $string
     * @return bool
     */
    private function isJson(string $string): bool
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
}