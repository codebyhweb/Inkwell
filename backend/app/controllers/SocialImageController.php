<?php

declare(strict_types=1);

namespace app\controllers;

use core\Controller;

class SocialImageController extends Controller
{
    private const PALETTES = [
        'purple' => ['#2A1B5E', '#7C5CFF'],
        'blue' => ['#0E2A4F', '#3BA1FF'],
        'coral' => ['#4A1720', '#FF6B6B'],
        'amber' => ['#3A2508', '#F4A542'],
        'green' => ['#0F2E1D', '#4CC38A'],
        'author' => ['#1E1B2E', '#8B7CFF'],
    ];

    public function cover($request)
    {
        $title = trim((string) ($_GET['title'] ?? 'Inkwell'));
        $key = strtolower(trim((string) ($_GET['key'] ?? 'purple')));
        $palette = self::PALETTES[$key] ?? self::PALETTES['purple'];

        $title = mb_substr($title, 0, 70);

        $lines = $this->wrap($title, 22, 3);
        $startY = 300 - (count($lines) - 1) * 34;

        $text = '';
        foreach ($lines as $i => $line) {
            $y = $startY + $i * 68;
            $text .= '<text x="60" y="' . $y . '" font-family="Georgia, serif" font-size="52" fill="#FFFFFF">'
                . htmlspecialchars($line, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</text>';
        }

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="630" viewBox="0 0 1200 630">'
            . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0%" stop-color="' . $palette[0] . '"/>'
            . '<stop offset="100%" stop-color="' . $palette[1] . '"/>'
            . '</linearGradient></defs>'
            . '<rect width="1200" height="630" fill="url(#g)"/>'
            . '<circle cx="1050" cy="110" r="180" fill="#FFFFFF" opacity="0.06"/>'
            . '<circle cx="140" cy="560" r="140" fill="#FFFFFF" opacity="0.05"/>'
            . $text
            . '<text x="60" y="560" font-family="Helvetica, Arial, sans-serif" font-size="26" fill="#FFFFFF" opacity="0.85">Inkwell</text>'
            . '</svg>';

        header('Content-Type: image/svg+xml; charset=utf-8');
        header('Cache-Control: public, max-age=86400');
        echo $svg;
        exit;
    }

    private function wrap(string $text, int $perLine, int $maxLines): array
    {
        $words = preg_split('/\s+/', $text) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current . ' ' . $word;
            if (mb_strlen($candidate) > $perLine && $current !== '') {
                $lines[] = $current;
                $current = $word;
                if (count($lines) >= $maxLines) {
                    break;
                }
            } else {
                $current = $candidate;
            }
        }

        if (count($lines) < $maxLines && $current !== '') {
            $lines[] = $current;
        }

        if (count($lines) === $maxLines && $current !== '' && !in_array($current, $lines, true)) {
            $lines[$maxLines - 1] = mb_substr($lines[$maxLines - 1], 0, $perLine - 1) . '…';
        }

        return $lines === [] ? ['Inkwell'] : $lines;
    }
}
