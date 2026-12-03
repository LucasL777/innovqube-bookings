# InnovQube Bookings — test technique Laravel

Mini-application de réservation de biens immobiliers : catalogue avec filtre de disponibilité, réservation avec calcul du prix en direct, gestion de ses propres réservations, et administration Filament.

![Catalogue des biens](docs/01-catalogue.png)

## Stack

| Composant | Version |
|---|---|
| PHP | 8.2 |
| Laravel | 12.75 |
| Livewire | 3 |
| Filament | 3.3 |
| Tailwind CSS | 3.4 |
| Base de données | MySQL 8 (CI) · MariaDB 10.4 (poste de dev) |

## Fonctionnalités

- **Catalogue public** — recherche plein texte (nom + description), filtre de disponibilité sur une plage de dates, pagination, et URL partageables : `/properties?q=villa&from=2026-12-07&to=2026-12-09`.
- **Réservation** — validation serveur (arrivée non passée, départ > arrivée, capacité), anti-chevauchement, prix total recalculé en direct à chaque changement de date.
- **Mes réservations** — uniquement les réservations de l'utilisateur connecté, annulation autorisée par policy, la période annulée redevient immédiatement disponible.
- **Administration Filament** — CRUD biens et réservations, filtres (statut, bien, client, disponibilité sur une période), badges de statut, accès réservé aux administrateurs, et **même règle d'anti-chevauchement que le front**. L'administrateur **valide ou refuse** les demandes depuis la liste ou depuis la file d'attente du tableau de bord.

## Installation

Prérequis : PHP 8.2+, Composer, MySQL ou MariaDB, Node 18+.

```bash
composer install        # publie aussi les assets du panel Filament
cp .env.example .env
php artisan key:generate

# créer la base
mysql -u root -e "CREATE DATABASE booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan migrate --seed
npm install
npm run build

php artisan serve
```

L'application est disponible sur http://localhost:8000.

> Les assets du panel (`public/css/filament`, `public/js/filament`) ne sont pas versionnés : ils sont générés par `php artisan filament:upgrade`, exécuté automatiquement par `composer install`. Pour les republier manuellement : `php artisan filament:upgrade`.

### Comptes de démonstration

| Rôle | Email | Mot de passe | Accès |
|---|---|---|---|
| Administrateur | `admin@example.com` | `password` | `/admin` |
| Client | `client@example.com` | `password` | `/properties`, `/my-bookings` |

Le seeder crée 10 biens et 4 réservations : 2 confirmées, 1 **en attente de validation** (pour la file de l'admin) et 1 annulée. Les dates sont relatives au jour du seed, les tests et le catalogue restent donc cohérents quelle que soit la date d'exécution.

### Repartir de zéro

```bash
php artisan migrate:fresh --seed
```

## Tests

```bash
php artisan test
```

**79 tests, 181 assertions.**

| Fichier | Ce qui est vérifié |
|---|---|
| `BookingRulesTest` | refus du chevauchement, séjour dos à dos accepté, réservation annulée ignorée, prix (3 nuits × 120 € = 360 €), date passée refusée, contrainte unique en base |
| `BookingStatusTest` | transitions `pending → confirmed`, refus de confirmer une annulée, libération des nuits à l'annulation, re-réservation de la même période |
| `BookingRescheduleTest` | déplacement refusé en cas de conflit, réécriture des nuits et du prix, ancienne période libérée |
| `BookingPolicyTest` | propriétaire, intrus, annulée, séjour commencé, administrateur |
| `PropertyCatalogTest` | bien réservé masqué, dos à dos conservé, bien annulé réaffiché, recherche, page publique |
| `BookingFormTest` | total en direct, création + nuits + redirection, erreur de champ sur conflit, dates invalides, authentification |
| `MyBookingsTest` | filtrage par utilisateur, annulation, 404 sur la réservation d'autrui |
| `AdminPanelTest` | 403 pour un client, redirection pour un invité, 200 et contenu pour un admin |
| `AdminBookingActionsTest` | validation et refus depuis la table Filament, actions absentes sur une annulée, file d'attente du dashboard |

En local les tests tournent sur **SQLite en mémoire** (rapide, isolé). La CI exporte `DB_CONNECTION=mysql` : `phpunit.xml` déclare ses valeurs avec `force="false"`, donc l'environnement réel gagne et la suite s'exécute contre **MySQL 8**. J'ai vérifié les deux modes localement : 64 tests verts dans chacun.

## Choix techniques

### 1. Intervalles semi-ouverts `[arrivée, départ)`

Un séjour occupe les nuits `arrivée … départ-1`. Deux séjours se chevauchent si et seulement si :

```php
$query->where('start_date', '<', $end)->where('end_date', '>', $start);
```

Les bornes sont **strictes** : un départ le 10 et une arrivée le 10 sont compatibles (séjours dos à dos). Un `<=` ou `>=` interdit cette situation, qui est pourtant la norme dans l'hôtellerie. Un test dédié verrouille ce comportement.

Seuls les statuts `pending` et `confirmed` bloquent (`BookingStatus::blocking()`) : une réservation annulée libère la période.

### 2. Le prix est un instantané

`bookings.total_price` est écrit à la création (nuits × prix du bien). Si le tarif du bien change ensuite, l'historique ne bouge pas. Le modèle le calcule une seule fois, dans un hook `creating`, ce qui garantit la cohérence quel que soit le point d'entrée (formulaire, admin, factory, seeder). Un déplacement explicite depuis l'admin re-tarifie le séjour, puisque les dates changent.

### 3. Double-booking bloqué au niveau de la base

MySQL n'a pas de contrainte d'exclusion (contrairement à PostgreSQL). La parade retenue : une table **`booking_nights (booking_id, property_id, date)`** avec `unique(property_id, date)`. Chaque réservation écrit une ligne par nuit ; deux réservations qui se chevauchent violent la contrainte, même si elles arrivent exactement au même instant. En complément, la création verrouille la ligne du bien (`SELECT … FOR UPDATE`) dans une transaction, ce qui sérialise les demandes concurrentes.

C'est une garantie réelle, pas une convention : un test insère deux fois la même nuit et attend une `QueryException`.

### 4. Une seule définition du chevauchement

La sémantique vit dans deux scopes Eloquent (`Booking::active()`, `Booking::overlapping()`), utilisés par `BookingService`, par le catalogue public et par le filtre Filament. Aucune requête ne réimplémente la règle, donc aucune ne peut la contredire.

### 5. Autorisation en profondeur

- `BookingPolicy::cancel()` : propriétaire **et** séjour non commencé **et** non annulé.
- `BookingPolicy::before()` : un admin passe tous les contrôles, puisqu'il opère l'ensemble du panel.
- La page « Mes réservations » cumule `Auth::user()->bookings()` (une réservation d'autrui renvoie 404) et `Gate::authorize()` (403 sur une action interdite). Deux barrières indépendantes.
- `User implements FilamentUser` : `canAccessPanel()` renvoie `is_admin`, donc un client connecté reçoit un 403 sur `/admin`.

### 6. Un cast de date « pure »

Le cast natif `date` de Laravel sérialise en `Y-m-d H:i:s`. MySQL tronque (colonne `DATE`), **SQLite non** : la comparaison `'2026-12-17 00:00:00' > '2026-12-17'` renvoie vrai et le séjour dos à dos est refusé. Le cast `App\Casts\DateOnly` lit et écrit strictement `Y-m-d`, ce qui rend le comportement identique sur les deux moteurs. Le test « dos à dos » a détecté ce bug avant toute mise en production.

### 7. Laravel 12 plutôt que 11

La spec autorise « Laravel 11+ ». Laravel 11 est sorti du support de sécurité et Composer 2.11 refuse d'installer un framework porteur d'avis de sécurité ; Laravel 13 exige PHP 8.3. Laravel 12 est donc le seul choix à la fois compatible (PHP 8.2) et maintenu. Filament 3.3.60 et Breeze 2.4 supportent Laravel 12.

### 8. Des transitions d'état explicites

Un statut ne change jamais « à la main » : `BookingService::transitionTo()` définit les transitions autorisées (`pending → confirmed`, `pending → cancelled`, `confirmed → cancelled`, et rien d'autre). Une annulation est définitive, une réservation confirmée ne redevient pas « en attente ». Les actions Filament **Valider** / **Refuser** passent par le même service : les garde-fous valent aussi pour l'admin, et un refus libère immédiatement les nuits.

### 9. L'admin ne contourne pas les règles

`CreateBooking::handleRecordCreation()` appelle `BookingService::create()` ; un conflit produit une notification et un `Halt` qui annule la transaction. `EditBooking::handleRecordUpdate()` valide **avant** d'écrire, puis délègue à `BookingService::reschedule()`. Sans cela, le panel aurait été une porte dérobée.

## Limites connues

- Pas de calendrier visuel de disponibilité (le filtre par dates couvre le besoin fonctionnel).
- Pas d'e-mail de confirmation ni de file d'attente.
- Pas de gestion de paiement.
- Développement local sur MariaDB 10.4 (XAMPP) : le schéma et les requêtes sont identiques, la CI valide sur MySQL 8.
- L'interface Filament conserve quelques libellés anglais (`Dashboard`, `Search`) : les composants métier sont traduits.

## Structure

```
app/
├── Casts/DateOnly.php              # cast de date Y-m-d
├── Enums/BookingStatus.php         # pending / confirmed / cancelled
├── Filament/Resources/             # PropertyResource, BookingResource (+ pages)
├── Livewire/
│   ├── PropertyCatalog.php         # catalogue public
│   ├── BookingForm.php             # réservation + total en direct
│   └── MyBookings.php              # mes réservations + annulation
├── Models/{Property,Booking,BookingNight,User}.php
├── Policies/BookingPolicy.php
└── Services/
    ├── BookingAvailability.php     # overlaps()
    └── BookingService.php          # create / reschedule / cancel / confirm
database/
├── migrations/                     # properties, bookings, booking_nights, is_admin
├── factories/                      # Property, Booking, User (+ état admin)
└── seeders/DatabaseSeeder.php
tests/Feature/                      # 8 fichiers, 64 tests
```

## Captures

| Écran | Fichier |
|---|---|
| Catalogue filtré sur une période partiellement occupée | `docs/01-catalogue.png` |
| Réservation avec total calculé en direct | `docs/02-reservation.png` |
| Administration Filament — réservations et actions de modération | `docs/03-admin.png` |
| Tableau de bord admin — file de validation | `docs/04-admin-validation.png` |

![Formulaire de réservation](docs/02-reservation.png)

![Administration Filament](docs/03-admin.png)
