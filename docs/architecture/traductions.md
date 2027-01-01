# Traductions

**Traductions.**
- Les libellés d'interface sont dans `translations/messages+intl-icu.{fr,en}.yml` (ICU), via `ConfigurationHelper::getTranslateLocale()` et les filtres Twig de `src/Twig/`.
- Les données de référence sont traduites par des entités `*Locale` (`VehicleLocale`, `PropertyLocale`...) liées à `Locale`. `ConfigurationHelper::translate()` utilise DeepL (paquet `deepl/deepl-php`) et renvoie une chaîne vide sans appel pour un texte vide.
