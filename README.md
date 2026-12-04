# Surfrider WaterWatch — Nuit de l'Info 2026

Application web citoyenne pour le **Sujet 3 — Surfrider (*Suivre l'activité des surfeurs et l'exposition à leur milieu*)**, réalisée **100 % en PHP from scratch** dans le cadre du défi **[Re-bienvenue au PHP](https://www.nuitdelinfo.com/defis/01a1d3ab-7a57-7cae-89f3-378b38dde48e)**.

- **Site en ligne :** https://waterwatch-ndi.alwaysdata.net (hébergement alwaysdata, PHP 8 natif + SQLite)
- **Code source :** https://github.com/aliywedad/welcomBack-php

---

## Respect strict des contraintes du défi

| Contrainte | Comment c'est respecté |
|---|---|
| PHP from scratch | PHP 8.3 natif uniquement. Aucun `composer.json`, aucun dossier `vendor/`. |
| Zéro framework | Ni Laravel, ni Symfony, ni Slim : routeur maison dans `public/index.php`, templates PHP natifs dans `templates/`. |
| Zéro JavaScript | Aucune balise `<script>`, aucun attribut `on…=`, aucun lien `javascript:`. Les interactions passent par des formulaires HTML (`GET`/`POST`), des liens et `<details>`. |
| Pas d'autre langage backend | PHP génère le HTML5 ; CSS3 écrit à la main (`public/assets/style.css`). |
| SGBD natif | PDO + SQLite, requêtes préparées uniquement (`src/db.php`, `src/session_service.php`). |
| Aucune ressource externe | Pas de CDN, pas de Google Fonts : icônes SVG inline et graphiques générés en PHP en HTML/CSS pur (`src/svg_charts.php`). |

### Vérifier soi-même (jury)

Depuis la racine du dépôt :

```bash
# 1. Aucune trace de JavaScript dans le code (doit n'afficher aucun résultat)
grep -rniE '<script|\son[a-z]+\s*=|javascript:' public templates src

# 2. Aucun framework ni dépendance (doit indiquer que les fichiers n'existent pas)
ls composer.json composer.lock vendor

# 3. Langages présents dans le livrable : PHP + CSS uniquement
find public src templates -type f | sed 's/.*\.//' | sort | uniq -c
```

Ou directement sur le site en ligne (doit afficher `0`) :

```bash
for p in / /dashboard /login; do curl -s https://waterwatch-ndi.alwaysdata.net$p; done | grep -ciE '<script|\son[a-z]+='
```

Sur le site en ligne, il suffit aussi de **désactiver JavaScript dans le navigateur** : toutes les fonctionnalités (consultation, déclaration de session, filtres, exports) restent identiques. L'onglet *Réseau* des outils de développement ne montre aucun fichier `.js`.

---

## Fonctionnalités

1. **Avant la session (`/`, `/spot?slug=…`)** : pour 8 spots français, houle, période, vent, température de l'eau, **météo du moment, cumul de pluie sur 48 h, prochaines pleines et basses mers** et **lien vers une webcam en direct**. Les données viennent des API Open-Meteo (Marine + Forecast), appelées en PHP via cURL en **deux requêtes groupées pour tous les spots**, avec un cache SQLite de 30 min et un repli local si le service ne répond pas. Les horaires de marée sont calculés en PHP à partir de la courbe horaire du niveau de la mer (interpolation parabolique autour de chaque extremum). L'**indicateur sanitaire** combine les derniers relevés des surfeurs et la pluie récente (ruissellement : vigilance dès 10 mm / 48 h, alerte dès 25 mm).
2. **Compte surfeur (`/register`, `/login`)** : pseudo + mot de passe (hash `password_hash`), sans e-mail ni donnée personnelle, consentement explicite au partage des fiches avec Surfrider. Anti-abus sans JavaScript : champ piège (honeypot), limitation des tentatives de connexion / inscription par adresse (empreinte hachée, pas d'IP en clair), régénération de l'identifiant de session à la connexion.
3. **Après la session (`/log`)** : fiche Surfrider complète — ville, spot, waterman (le compte connecté), date, heures de début et de fin, **durée `hh:mm` calculée côté serveur**, baigneurs, pratiquants nautiques, bateaux (pêche / loisir / voile), produits utilisés dans la journée, pollution observée, symptômes et notes. Pré-remplissage pour aller vite (dernier spot utilisé, heures d'une session qui vient de finir, bouton « Refaire » qui reprend spot, fréquentation et produits d'une fiche précédente). Contrôles serveur : vraie date du calendrier, pas de date ni d'heure de sortie dans le futur, pas de chevauchement avec une autre session du même surfeur, 6 fiches max par 24 h.
4. **Mon carnet (`/me`)** : le « Strava du surfeur » qui manque selon le sujet — nombre de sessions, temps total et moyen dans l'eau, semaines d'affilée (et record), sessions hors saison balnéaire (quand il n'y a aucun contrôle officiel), heures par mois sur 12 mois (graphique en colonnes), spot favori, **7 badges** avec progression (Première vague, Habitué·e, Peau salée, Explorateur·rice, Sentinelle d'hiver, Régulier·e, Vigie). Les nouveaux badges sont annoncés à l'enregistrement d'une fiche. Le surfeur peut supprimer ses propres fiches (confirmation via `<details>`, sans JS).
5. **Observatoire & extraction (`/dashboard`, `/export`)** : filtres par spot, période et type de pollution, graphiques générés en PHP (HTML/CSS, lisibles sur téléphone) avec tableaux accessibles, export **CSV (UTF-8, compatible Excel, protégé contre l'injection de formules)** et **JSON** des données filtrées, avec un identifiant de surfeur pseudonyme pour compter les pratiquants distincts.
6. **Interface bilingue FR / EN** : français par défaut, anglais via les liens « FR | EN » de l'en-tête (`?lang=en`). Le choix est mémorisé dans la session PHP, sans JavaScript ni cookie supplémentaire. Toutes les chaînes passent par `t()` dans `src/i18n.php`. Les exports CSV/JSON restent en français pour garder un format de données stable.

La base est créée et remplie automatiquement au premier lancement (8 spots, relevés d'exemple et un **compte de démonstration `demo` / `surfrider2026`** avec un an de sessions). Une base créée par une version précédente est migrée automatiquement (`PRAGMA user_version`).

### Interface

Système de design « Marée » : principes Material 3 réécrits à la main en CSS (aucun framework, aucune bibliothèque) dans `public/assets/style.css`. Rôles de couleur dérivés d'une seule graine océan (#006A6A), échelle typographique, formes, élévations et couches d'état M3, polices système. Thème clair unique, pensé pour être lu dehors sur un téléphone : barre de navigation en bas de l'écran sur mobile, barre d'application en haut sur grand écran, spots en cartes sur mobile et en tableau sur ordinateur. Accessibilité : contrastes AA, focus visible, cibles tactiles de 44 px, erreurs reliées à chaque champ, tableaux de données sous chaque graphique, états jamais signalés par la seule couleur, `prefers-reduced-motion` respecté.

### Administration (`/admin`)

Réservée aux comptes administrateurs (les autres reçoivent une erreur 403) :

- **Signalements** : chaque fiche qui mentionne des déchets, une pollution (bactériologique, chimique) ou un symptôme devient une alerte. Les admins voient le nombre d'alertes à traiter dans l'en-tête de chaque page, et un message à la connexion (« 4 signalements à traiter, dont 2 de déchets »). Filtres par état et par type (déchets seuls, par exemple), « Marquer traité » / « Rouvrir », ou tout traiter d'un coup.
- **Toutes les fiches** : recherche par surfeur, spot ou note, et suppression (spam, doublons, tests).
- **Comptes & admins** : créer un compte administrateur, nommer ou retirer un admin, supprimer un compte (avec ou sans ses fiches). Un admin ne peut ni modifier ni supprimer son propre compte, et il reste toujours au moins un admin.

Le rôle d'administrateur ne s'obtient jamais par le site public. **Premier admin**, au choix :

```bash
# En ligne de commande (compte existant promu, ou nouveau compte avec mot de passe de 10 caractères min.)
docker compose exec surfrider php bin/make-admin.php <pseudo> '<mot-de-passe>'
```

ou via des variables d'environnement lues au démarrage, uniquement si aucun admin n'existe encore (fichier `.env` à côté de `docker-compose.yml`, déjà ignoré par Git) :

```bash
SURFRIDER_ADMIN_USER=vigie
SURFRIDER_ADMIN_PASSWORD=un-long-mot-de-passe
```

---

## Lancement

### Avec Docker Compose (recommandé — données persistantes)

```bash
docker compose up -d --build
```

Puis ouvrir http://localhost:8080/.

La base SQLite est stockée dans le volume Docker `surfrider-data` : les sessions déclarées **survivent aux redémarrages et aux redéploiements**. Pour repartir de zéro : `docker compose down -v`.

### Avec Docker seul

```bash
docker build -t surfrider-php .
docker run -d -p 8080:8080 -v surfrider-data:/app/data --restart unless-stopped surfrider-php
```

### Avec PHP installé localement (8.2+, extensions `pdo_sqlite`, `curl`, `mbstring`)

```bash
php -S 0.0.0.0:8080 -t public
```

### Hébergement mutualisé PHP (ex. alwaysdata, Apache)

Aucun Docker nécessaire : la racine web du site doit pointer sur le dossier `public/`. Le fichier `public/.htaccess` envoie toutes les URL vers `index.php` (configuration Apache, pas un framework). Le dossier `data/` (base SQLite) reste hors de la racine web.

```bash
git clone https://github.com/aliywedad/welcomBack-php.git ~/waterwatch
php ~/waterwatch/bin/make-admin.php <pseudo> '<mot-de-passe-de-10-caractères-min>'
# Racine du site : ~/waterwatch/public — mise à jour : cd ~/waterwatch && git pull
```

### Configuration

| Variable | Défaut | Rôle |
|---|---|---|
| `SURFRIDER_DATA_DIR` | `./data` | Dossier de la base `surfrider.sqlite` et du journal `app.log`. À pointer vers un disque persistant chez l'hébergeur. |

Le dossier de données doit être accessible en écriture par PHP. Seul `public/` est exposé au web : base, code et templates restent hors de la racine HTTP.

---

## Structure

```text
public/            Racine web : routeur (index.php) + CSS
src/               Configuration, base de données, API météo marine, graphiques, traductions (i18n.php), comptes, administration, logique métier
bin/               make-admin.php : création du premier administrateur en ligne de commande
templates/         Pages HTML générées en PHP
data/              Base SQLite et logs (créés au démarrage, non versionnés)
Dockerfile         Image PHP 8.3 officielle, sans dépendance supplémentaire
docker-compose.yml Lancement avec volume persistant
```
