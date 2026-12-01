<?php

namespace App\Service;

use DOMDocument;
use DOMXPath;

/**
 * Lecture des fiches GTA 5 de gtabase.com : chaque donnée est un <li class="field-entry <champ> ..."> contenant un élément .field-value
 */
readonly class GtaBaseReader
{
    const string GTA_ONLINE = 'GTA Online';

    /**
     * Nombre en tête de valeur : « 91.96 mph (148.00 km/h) » donne 91.96
     */
    public function getFieldFloat(DOMXPath $xpath, string $field): ?float
    {
        $value = $this->getFieldValue($xpath, $field);

        return $value !== null && preg_match('/^\$?([\d,]*\.?\d+)/', $value, $matches) ? round((float)str_replace(',', '', $matches[1]), 2) : null;
    }

    /**
     * Entier en tête de valeur : « $550,000 (Discounted)* » donne 550000, une valeur sans chiffre en tête (« Free ») donne null
     */
    public function getFieldInt(DOMXPath $xpath, string $field): ?int
    {
        $value = $this->getFieldValue($xpath, $field);

        return $value !== null && preg_match('/^\$?([\d,]+)/', $value, $matches) ? (int)str_replace(',', '', $matches[1]) : null;
    }

    /**
     * Valeurs des liens d'un champ, dont le title vaut "<préfixe><valeur>" (ex. "Vehicle Class: Sports")
     */
    public function getFieldLinkTitles(DOMXPath $xpath, string $field, string $prefix): array
    {
        $values = [];

        foreach ($xpath->query($this->getFieldQuery($field) . '//a[@title]') as $node) {
            if (str_starts_with($title = $node->getAttribute('title'), $prefix)) {
                $values[] = trim(substr($title, strlen($prefix)));
            }
        }

        return array_values(array_unique($values));
    }

    public function getFieldValue(DOMXPath $xpath, string $field): ?string
    {
        $value = $xpath->query($this->getFieldQuery($field) . '//*[contains(concat(" ", normalize-space(@class), " "), " field-value ")]')?->item(0)?->textContent;
        $value = $value !== null ? trim(preg_replace('/\s+/u', ' ', $value)) : '';

        return $value !== '' ? $value : null;
    }

    /**
     * Nom sans le fabricant, que le titre de la fiche place devant (ex. "Annis Elegy Retro Custom")
     */
    public function getName(DOMXPath $xpath): string
    {
        $name         = trim(preg_replace('/\s+/u', ' ', $xpath->query('//h1')?->item(0)?->textContent ?? ''));
        $manufacturer = $this->getFieldValue($xpath, 'manufacturer');

        if ($manufacturer && str_starts_with($name, $manufacturer . ' ')) {
            return trim(substr($name, strlen($manufacturer) + 1));
        }

        return $name;
    }

    /**
     * Noms des fiches liées dans un champ en grille (modèle de base, variantes)
     */
    public function getRelatedNames(DOMXPath $xpath, string $field): array
    {
        $names = [];

        foreach ($xpath->query($this->getFieldQuery($field) . '//h3[contains(concat(" ", normalize-space(@class), " "), " contentheading ")]/a') as $node) {
            $names[] = trim($node->textContent);
        }

        return $names;
    }

    public function getThumbnail(DOMXPath $xpath): ?string
    {
        $source = $xpath->query('//figure[contains(@class, "item-image")]//img[@src]')?->item(0)?->getAttribute('src');

        if (!$source) {
            return null;
        }

        return str_starts_with($source, 'http') ? $source : 'https://www.gtabase.com' . $source;
    }

    public function isGtaOnline(DOMXPath $xpath): bool
    {
        return in_array(self::GTA_ONLINE, $this->getFieldLinkTitles($xpath, 'game-edition', 'Game Edition: '), true);
    }

    public function load(string $html): DOMXPath
    {
        $document = new DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">' . $html);

        return new DOMXPath($document);
    }

    /**
     * Le champ est le premier nom de classe : « field-entry purchase manufacturer » est le mode d'obtention, pas le fabricant
     */
    private function getFieldQuery(string $field): string
    {
        return '//li[starts-with(concat(normalize-space(@class), " "), "field-entry ' . $field . ' ")]';
    }
}
