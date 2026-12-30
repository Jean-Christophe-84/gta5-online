<h1 align="center">
GTA5 Online
</h1>
<div align="center">

[![Dependency](https://img.shields.io/badge/apache-2.4-green.svg)](https://httpd.apache.org/docs/2.4/)
[![Dependency](https://img.shields.io/badge/mariadb-12.3-green.svg)](https://mariadb.com/docs/release-notes/community-server/12.3)
[![Minimum PHP Version](https://img.shields.io/badge/php-8.6-green)](https://www.php.net/supported-versions.php)
[![Dependency](https://img.shields.io/badge/symfony-7.4-green.svg)](https://symfony.com/releases)

</div>

Suivi de progression dans GTA Online : véhicules, propriétés, armes, cibles du bureau des cautions et braquages (Casino, Cayo Perico, Kortz Center) avec le calcul des butins, l'état « possédé » propre à chaque joueur, des listes de référence traduites en français et en anglais, et des imports depuis gtabase.com (traduction DeepL). Application Symfony 7.4 / PHP 8.6 sur MariaDB, en SQL DBAL dans les repositories et en AJAX côté front (JS sans framework, Tom Select, Tippy, Highcharts).

## Prérequis

- [DDEV](https://ddev.com/) (Apache-FPM, PHP 8.6, MariaDB 12.3, Chromium pour les tests navigateur)
- Une clé DeepL (`DEEPL_AUTH_KEY` dans `.env.local`) pour les imports et les traductions

## Installation locale

```bash
ddev start
make composer-install
make reset            # crée la base depuis backup/gta5_online.sql
```

Le site répond sur `https://gta5-online.local`. Toutes les commandes passent par le `Makefile` (`make help` pour la liste complète).

Il n'y a pas de fixtures : la base vient du dump `backup/gta5_online.sql`, qui contient les vrais comptes. Pour un compte local, passer par la modale d'inscription de la page de connexion : le lien de confirmation arrive dans Mailpit (`ddev mailpit`). Le compte créé a le rôle `ROLE_USER` dans le groupe par défaut ; le passer en `ROLE_ADMIN` dans la base pour accéder à la configuration et aux commandes. La connexion utilise les clés de test Turnstile de Cloudflare en local.

## Base de données

Pas de migrations Doctrine : `backup/gta5_online.sql` est la source de vérité du schéma et des données. Toute écriture en `dev` déclenche une sauvegarde automatique de ce fichier (avec un historique gzip dans `backup/history/`) ; un changement de schéma doit donc aussi y être reporté.

| Commande | Effet |
| --- | --- |
| `make reset` | Supprime et recrée la base depuis `backup/gta5_online.sql`, puis purge le cache |
| `make reset FILE=backup/history/…` | Restaure une sauvegarde plus ancienne |
| `make backup` | Sauvegarde la base maintenant (`app:backup`) |
| `ddev phpmyadmin` | Ouvre phpMyAdmin |

L'historique garde les données des comptes anonymisés ou supprimés : il est à purger avant toute mise en ligne avec de vrais utilisateurs.

## Outils de développement

```bash
make cc               # vide le cache (make purge pour supprimer var/cache)
ddev mailpit          # ouvre Mailpit
make phpstan          # PHPStan niveau 6 sur src et tests
make rector-list      # Rector en simulation (make rector pour appliquer)
make cs-list          # php-cs-fixer en simulation (make cs pour appliquer, après Rector)
make composer-outdated  # dépendances directes à mettre à jour
```

Les imports gtabase.com et la suppression des promotions se lancent en arrière-plan depuis l'interface (administrateurs) ; leurs logs horodatés sont dans `var/log/`.

## Tests

### PHPUnit

Tests fonctionnels, d'intégration et unitaires dans `tests/`. La base `<db>_test` est supprimée puis recréée depuis `backup/gta5_online.sql` à chaque lancement (`tests/bootstrap.php`) ; les sauvegardes des tests vont dans `var/backup_test`, jamais dans `backup/`.

```bash
make test                         # toute la suite
make test FILTER=testNomDuTest    # quelques tests
ddev exec php bin/phpunit tests/Functional/BountyTargetTest.php   # un fichier
```

La suite échoue sur toute dépréciation, notice ou warning. La base n'étant recréée qu'une fois par lancement, un test qui modifie un état partagé (permissions, langue, braquage) doit le restaurer.

### Tests navigateur

Symfony Panther pilote Chromium dans le conteneur DDEV (groupe `js`, exclu par défaut, environ 4 min), à lancer après toute modification de JS, de Twig ou de CSS :

```bash
make test-js
make test-js FILTER=ScenarioTest
```

Les captures des échecs sont dans `var/error-screenshots`.

## Versions et mise en production

- Branches : `develop` pour le développement, `master` pour la prod.
- Site : « Los Santos Games », servi sur `https://www.los-santos.games` (comme mobility-app). `.env.prod` (versionné) porte `URL_SITE` (liens des mails, URL générées en ligne de commande) et `SYMFONY_TRUSTED_HOSTS` (tout autre nom d'hôte est refusé par une page d'erreur) ; `MAILER_DOMAIN` (`.env`) donne l'expéditeur des mails et l'adresse `contact@`.
- Sur le serveur, `APP_ENV=prod`, `APP_SECRET`, `DATABASE_URL`, `DEEPL_AUTH_KEY`, `MAILER_DSN` et les clés `TURNSTILE_*` vont dans `.env.local`. `.env.prod` est lu après `.env.local` : pour remplacer une de ses valeurs, passer par `.env.prod.local`.
- `public/.htaccess` n'est pas versionné : le copier sur le serveur avec, juste après `RewriteEngine On`, la redirection vers `www` en HTTPS (sans effet en local, elle ne vise que le domaine de production) :

```apache
RewriteCond %{HTTP_HOST} ^los-santos\.games$ [NC,OR]
RewriteCond %{HTTPS} off
RewriteCond %{HTTP_HOST} ^(www\.)?los-santos\.games$ [NC]
RewriteRule ^ https://www.los-santos.games%{REQUEST_URI} [R=301,L]
```

- Hébergement : o2switch. Les commandes `users:purge` (quotidienne) et `logins:remove-old` sont à planifier en production.
- La sauvegarde automatique n'est active qu'en `dev` et `test`, jamais en production.

## Balises SEO

Le `<head>` commun (`templates/layout.html.twig`) pose `lang`, viewport, titre, meta description, lien canonical et balises Open Graph (`og:site_name`, `og:title`, `og:description`, `og:image`, `og:type`, `og:url`). Chaque page remplit ses blocs :

| Bloc | Rôle | Règle |
|------|------|-------|
| `title` | `<title>` | 30 à 60 caractères avec le suffixe ` \| <site>` ; filtre `meta_title` pour un titre tiré des données (suffixe retiré s'il ne tient pas, sinon coupe sur un mot) |
| `description` | meta description | unique par page, 70 à 155 caractères ; filtre `meta_description` (balises retirées, entités décodées, coupe sur un mot) |
| `og_title` / `og_description` | Open Graph | titre et description de la page par défaut ; filtres `og_title` (60 caractères, suffixe retiré d'abord) et `og_description` (90) |
| `robots` | indexation | `noindex, nofollow` : connexion, compte, réinitialisation et vérification d'e-mail, administration et listes de référence, pages d'erreur |
| `canonical` | URL canonique | route courante et ses paramètres, sans query string |

Les règles sont dans `App\Helper\MetaHelper` (testées par `MetaHelperTest`), les filtres Twig dans `App\Twig\MetaExtension`. Une page a un seul `h1` et ne saute aucun niveau de titre.

Titres et descriptions sont traduits : clés `seo_<page>_title` / `seo_<page>_description` de la section `# SEO #` de `translations/messages+intl-icu.{fr,en}.yml`.
