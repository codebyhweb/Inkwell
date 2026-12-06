<?php

declare(strict_types=1);

namespace app\services;

class ContentSanitizer
{
    private const ALLOWED_TAGS = '<p><br><strong><b><em><i><u><blockquote><ul><ol><li><h2><h3><h4><hr>';

    public static function isHtml(string $value): bool
    {
        return (bool) preg_match('/<\/?(p|div|br|strong|em|b|i|u|h[1-6]|ul|ol|li|blockquote|span|a|img|script|iframe)\b/i', $value);
    }

    public static function clean(string $value): string
    {
        $value = str_replace(["\0", "\r\n", "\r"], ['', "\n", "\n"], $value);
        if (strpos($value, '&lt;') !== false || strpos($value, '&#60;') !== false) {
            $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $value = preg_replace('#<(script|style|iframe|object|embed|form|input|link|meta)\b[^>]*>.*?</\1>#is', '', $value) ?? '';
        $value = preg_replace('#<(script|style|iframe|object|embed|form|input|link|meta)\b[^>]*/?>#is', '', $value) ?? '';
        $value = preg_replace('#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $value) ?? '';
        $value = preg_replace('#(href|src)\s*=\s*("|\')?\s*(javascript|data|vbscript):[^"\'>\s]*("|\')?#i', '', $value) ?? '';
        $value = strip_tags($value, self::ALLOWED_TAGS);
        $value = preg_replace('#<(\w+)((?:\s[^>]*)?)>#i', '<$1$2>', $value) ?? '';
        return trim($value);
    }

    public static function plain(string $value): string
    {
        $text = strip_tags(self::clean($value));
        return trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public static function wordCount(string $value): int
    {
        return str_word_count(self::plain($value));
    }

    public static function htmlToText(string $value): string
    {
        $text = preg_replace('#<(br|/p|/h[1-6]|/blockquote|/li)\s*/?>#i', "\n", $value) ?? $value;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("#\n{3,}#", "\n\n", $text) ?? $text;
        return trim($text);
    }

    public static function render(string $value): string
    {
        $clean = self::clean($value);
        if (!self::isHtml($clean)) {
            return nl2br(htmlspecialchars($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8'), false);
        }
        return $clean;
    }
}
