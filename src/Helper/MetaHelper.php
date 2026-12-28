<?php

declare(strict_types=1);

namespace App\Helper;

class MetaHelper
{
    public const int META_DESCRIPTION_LENGTH = 155;

    public const int META_TITLE_LENGTH = 60;

    public const int OG_DESCRIPTION_LENGTH = 90;

    public const int OG_TITLE_LENGTH = 60;

    public function getMetaDescription(?string $description, int $length = self::META_DESCRIPTION_LENGTH): string
    {
        return $this->truncateOnWord($this->getPlainText((string) $description), $length);
    }

    public function getOgTitle(?string $title, int $length = self::OG_TITLE_LENGTH): string
    {
        $title = $this->getPlainText((string) $title);

        if (mb_strlen($title) <= $length) {
            return $title;
        }

        $suffixPosition = mb_strrpos($title, ' | ');

        if (false !== $suffixPosition && $suffixPosition > 0) {
            $title = mb_substr($title, 0, $suffixPosition);
        }

        return $this->truncateOnWord($title, $length);
    }

    public function getMetaTitle(?string $title, string $suffix, int $length = self::META_TITLE_LENGTH): string
    {
        $title = $this->getPlainText((string) $title);
        $fullTitle = $title.' | '.$this->getPlainText($suffix);

        if (mb_strlen($fullTitle) <= $length) {
            return $fullTitle;
        }

        return $this->truncateOnWord($title, $length);
    }

    public function truncateOnWord(string $text, int $length): string
    {
        if (mb_strlen($text) <= $length) {
            return $text;
        }

        $truncated = mb_substr($text, 0, $length - 1);
        $lastSpace = mb_strrpos($truncated, ' ');

        if (' ' !== mb_substr($text, $length - 1, 1) && false !== $lastSpace && $lastSpace > 0) {
            $truncated = mb_substr($truncated, 0, $lastSpace);
        }

        return rtrim($truncated, " \t\n\r\0\x0B,;:-–|").'…';
    }

    private function getPlainText(string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
