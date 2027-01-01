# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Objet

« Los Santos Games » : suivi de progression dans GTA Online (véhicules, propriétés, armes, cibles du bureau des cautions, braquages avec calcul des butins), avec l'état « possédé » propre à chaque joueur, des listes de référence traduites FR / EN et des imports depuis gtabase.com.

## Documentation détaillée

Ce fichier ne contient que ce qui sert à chaque session. Le détail est dans `docs/architecture/` : **avant de modifier ou d'expliquer un de ces domaines, lire d'abord son fichier** (seulement ceux concernés), et le mettre à jour dans la même modification que le code.

| Domaine | Fichier |
|---|---|
| Dump SQL, sauvegarde automatique (`BackupMiddleware`, `BackupListener`, `BackupHelper`), historique et rétention, base de test | `docs/architecture/base-de-donnees.md` |
| Rôle de chaque classe de test, où ajouter une liste, un filtre ou une liste de référence, tests navigateur (Panther) | `docs/architecture/tests.md` |
| Contrôleurs, helpers, repositories, filtres des grandes listes (`FILTERS`, `AbstractListRepository`, `ListFilterTrait`), tris, données par utilisateur, `InfoUpdateTrait` | `docs/architecture/acces-donnees.md` |
| Les 13 listes de référence (`AbstractReferenceRepository`, `AbstractReferenceHelper`, `ReferenceListResponder`, templates communs) | `docs/architecture/listes-reference.md` |
| Réponses AJAX, rôle de chaque fichier de `public/js/`, configuration JSON des pages, librairies, CSS | `docs/architecture/front-end.md` |
| Permissions (`PermissionVoter`), CSRF, CSP et déclencheurs `data-*`, connexion et Turnstile, RGPD | `docs/architecture/securite.md` |
| Libellés ICU, entités `*Locale`, DeepL | `docs/architecture/traductions.md` |
| Imports gtabase.com, commandes lancées en arrière-plan (`BackgroundCommand`, `BackgroundJob`), logs et verrous | `docs/architecture/imports.md` |
| Braquages : calculs de butin, rendu des lignes | `docs/architecture/braquages.md` |
| Head des pages, titres, descriptions, Open Graph, canonical, robots | `docs/architecture/seo.md` |
| Registre des traitements RGPD | `docs/registre-rgpd.md` |

Tout nouveau détail va dans ces fichiers (un nouveau fichier = une nouvelle ligne ici), pas dans `CLAUDE.md`.

## Environnement et commandes

Application Symfony 7.4 / PHP 8.6 / Apache 2.4 / MariaDB 12.3, exécutée dans **DDEV** (`gta5-online.local`). Toutes les commandes passent par le conteneur :

```bash
ddev exec php bin/phpunit                                          # toute la suite
ddev exec php bin/phpunit tests/Functional/BountyTargetTest.php    # un fichier
ddev exec php bin/phpunit --filter testNomDuTest                   # un test
make test                                                          # toute la suite (FILTER=… pour quelques tests)
make test-js                                                       # tests navigateur (FILTER=… pour quelques tests)
make cc                                                            # vider le cache (ddev php bin/console c:c)
make phpstan                                                       # PHPStan niveau 6 sur src et tests (phpstan.dist.neon, extensions Symfony, Doctrine et PHPUnit), sans erreur ni baseline
make rector-list                                                   # Rector en dry-run sur config, public, src et tests (sets PHP 8.6, deadCode, codeQuality, Symfony, Doctrine)
make rector                                                        # appliquer Rector
make cs-list                                                       # php-cs-fixer en dry-run (.php-cs-fixer.dist.php : @Symfony, var et vendor exclus, PHP 8.6 autorisé)
make cs                                                            # appliquer php-cs-fixer (après Rector)
make reset                                                         # recréer la base depuis backup/gta5_online.sql (FILE=backup/history/… pour une sauvegarde plus ancienne)
make backup                                                        # sauvegarder la base maintenant (ddev php bin/console app:backup)
```

`phpunit.dist.xml` échoue sur deprecation, notice et warning.

## Tests

**À maintenir à chaque évolution** : toute nouvelle route, règle métier, liste, filtre, colonne triable, formulaire ou commande reçoit ses tests dans la même modification, et un test existant suit le changement de comportement (jamais supprimé pour faire passer la suite). Relancer toute la suite après chaque modification.

- `tests/Functional` (base commune `AppWebTestCase`), `tests/Integration`, `tests/Unit` ; `tests/Browser` pour les tests navigateur (groupe `js`, exclus par défaut, environ 4 min) : `make test-js`, **à lancer après toute modification de JS, de Twig ou de CSS**.
- `RouteTest` couvre d'office toute nouvelle route. Une nouvelle liste s'ajoute dans `ListFilterTest::LISTS`, un nouveau filtre dans `ListFilterTest::FILTERS`, une nouvelle liste de référence dans `ReferenceFormTest::referenceProvider`.
- La base `<db>_test` est recréée depuis `backup/gta5_online.sql` une fois par lancement : chaque test pose explicitement l'état dont il a besoin, et restaure (`finally`, `setUp`) tout état partagé qu'il modifie (permissions, langue de l'utilisateur 1, braquage).
- Jamais d'appel à gtabase.com ni à DeepL dans les tests (fiches locales de `tests/Fixtures/gtabase`).

## Règles transversales

- **Base de données** : `backup/gta5_online.sql` est la source de vérité du schéma et des données de référence, sans migrations Doctrine. Un changement de schéma est aussi reporté dans le dump. `backup/` n'est jamais sous `public/` ni touché par les tests.
- **Sauvegarde** : automatique après toute écriture (`dev` et `test` seulement), jamais appelée par un contrôleur. Une écriture de suivi passe par `BackupListener::ignore(fn)`.
- **Un contrôleur par action** (`src/Controller/<Domaine>/`, routes en attributs), fin ; la couche métier est dans les helpers `readonly` (`src/Helper/<Domaine>Helper.php`).
- **SQL uniquement dans `src/Repository/`** (DBAL brut) : ni helper, ni contrôleur, ni listener, ni commande n'en écrit. Un repository s'injecte, jamais `EntityManager::getRepository()`.
- **Filtres des véhicules, propriétés et armes** : décrits une seule fois dans la constante `FILTERS` du `<Entité>ListRepository`. Les tris passent par `OrderByBuilder::build()`.
- **Ligne unique de `configuration`** : `ConfigurationRepository::get()` / `save()`, jamais `find(1)`.
- **Permissions** : chaque action a `#[IsGranted(…)]` (`ROLE_USER`, ou `ROLE_ADMIN` pour la configuration et les commandes), puis vérifie une permission métier `Entity::PERMISSION_…`.
- **CSRF** : tout POST envoie l'en-tête `X-CSRF-Token`, sauf `login` et `switch_locale`.
- **CSP, aucun JS en ligne** : ni `<script>` exécutable dans les templates, ni `onclick` / `onchange`, ni `setTimeout` avec une chaîne. Les déclencheurs passent par les attributs délégués par `layout.js` (`data-click`, `data-change`, `data-page`, `data-sortable`…), qui appellent des fonctions globales.
- **Valeurs de Twig vers le JS** : par un bloc `<script type="application/json">` rendu avec `json_encode|raw`, jamais par interpolation dans le code. Aucun autre `|raw` ; les helpers renvoient des données, jamais du HTML.
- **AJAX** : les POST renvoient `{success, message, ...}` avec des fragments Twig ; erreurs par `ErrorResponder`, suppressions par `DeletionResponder`.
- **Données par utilisateur** : tables `<entité>_user`. Toute nouvelle table avec `user_id` va dans `UserHelper::USER_TABLES` (anonymisation RGPD).
- **Traductions** : tout libellé existe en français et en anglais (`translations/messages+intl-icu.{fr,en}.yml`) ; les données de référence sont traduites par les entités `*Locale`.
- **Commandes longues** : lancées en arrière-plan par `BackgroundCommand`, avec verrou et log horodaté.
- **SEO** : chaque page a son propre titre (30 à 60 caractères), une description unique (70 à 155 caractères), un seul `h1` et aucun niveau de titre sauté.

## Conventions du projet

- Commentaires, docblocks et messages métier en français.
- Garder triés par ordre alphabétique les `use`, méthodes, paramètres injectés et clés de tableaux / YAML de traduction. Les tuiles de l'accueil sont triées à l'affichage par libellé traduit (filtre Twig `sortTiles`).
- Le sens métier d'une ligne de référence se porte par une colonne booléenne éditable, jamais par un identifiant codé en dur en PHP.
- Entités alignées sur le mapping (règles Doctrine de PHPStan) : une colonne ou une jointure `nullable: false` a une propriété non nulle sans valeur par défaut, chaque collection porte `/** @var Collection<int, Entité> */`.
- Nom du site : « Los Santos Games » (« GTA 5 Online » ne désigne que le jeu). Domaine de production : `www.los-santos.games` (sans `www` : redirigé par `public/.htaccess`, non versionné), dans `.env.prod` (`URL_SITE`, `SYMFONY_TRUSTED_HOSTS`) et `MAILER_DOMAIN` (`.env`, expéditeur des mails et `contact_mail`), vérifié par `tests/Unit/ProductionDomainTest`. Le local reste sur `gta5-online.local`.
- Hébergement : o2switch (mentions légales, `gdpr_recipient_host`).
- RGPD : compte anonymisé plutôt que supprimé (`UserHelper::anonymize`), car `created_by` et `updated_by` y font référence. Toute nouvelle table avec `user_id` va dans `UserHelper::USER_TABLES`. `users:purge` (quotidien) et `logins:remove-old` sont à planifier en production.
- `@media` uniquement en fin de `style.css`, un bloc par requête, par ordre décroissant, seulement en `max-width` : 1199, 991, 767, 575, 375 (présents même vides), `hover` et `prefers-reduced-motion` en tête. Une règle n'est écrite qu'au plus grand seuil où elle s'applique.
