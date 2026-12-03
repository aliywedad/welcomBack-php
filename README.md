# Surfrider WaterWatch — Nuit de l'Info 2026

Application web citoyenne pour le **Sujet 3 — Surfrider (*Suivre l'activité des surfeurs et l'exposition à leur milieu*)**, réalisée **100 % en PHP from scratch** dans le cadre du défi **[Re-bienvenue au PHP](https://www.nuitdelinfo.com/defis/01a1d3ab-7a57-7cae-89f3-378b38dde48e)**.

- **Site en ligne :** `https://À-COMPLÉTER` <!-- TODO : coller l'URL publique avant 08h01 -->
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
| Aucune ressource externe | Pas de CDN, pas de Google Fonts : icônes SVG inline et graphiques SVG générés en PHP (`src/svg_charts.php`). |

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

Sur le site en ligne, il suffit aussi de **désactiver JavaScript dans le navigateur** : toutes les fonctionnalités (consultation, déclaration de session, filtres, exports) restent identiques. L'onglet *Réseau* des outils de développement ne montre aucun fichier `.js`.

---

## Fonctionnalités

1. **Avant la session (`/`, `/spot?slug=…`)** : houle, période, vent et température de l'eau pour 8 spots français (API Open-Meteo Marine appelée en PHP via cURL, cache SQLite de 30 min, repli local si l'API est indisponible), type de fond marin, conseil de marée et indicateur sanitaire basé sur les derniers relevés des surfeurs.
2. **Après la session (`/log`)** : fiche Surfrider complète — ville, spot, nom du waterman, date, heures de début et de fin, **durée `hh:mm` calculée côté serveur**, baigneurs, pratiquants nautiques, bateaux (pêche / loisir / voile), produits utilisés dans la journée, pollution observée, symptômes et notes. Protection CSRF, validation serveur et messages d'erreur accessibles.
3. **Observatoire & extraction (`/dashboard`, `/export`)** : filtres par spot, période et type de pollution, graphiques SVG générés en PHP avec tableaux accessibles, export **CSV (UTF-8, compatible Excel)** et **JSON** des données filtrées.

4. **Interface bilingue FR / EN** : français par défaut, anglais via les liens « FR | EN » de l'en-tête (`?lang=en`). Le choix est mémorisé dans la session PHP, sans JavaScript ni cookie supplémentaire. Toutes les chaînes passent par `t()` dans `src/i18n.php`. Les exports CSV/JSON restent en français pour garder un format de données stable.

La base est créée et remplie automatiquement au premier lancement (8 spots + relevés d'exemple).

### Interface

Thème clair unique, pensé pour être lu en extérieur sur un téléphone. CSS écrit à la main (`public/assets/style.css`), polices système uniquement, graphiques et flèches de vent/houle dessinés en SVG par PHP. Accessibilité : contrastes AA, focus visible, cibles tactiles de 44 px, erreurs de formulaire reliées à chaque champ, tableaux de données sous chaque graphique, `prefers-reduced-motion` respecté.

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

### Configuration

| Variable | Défaut | Rôle |
|---|---|---|
| `SURFRIDER_DATA_DIR` | `./data` | Dossier de la base `surfrider.sqlite` et du journal `app.log`. À pointer vers un disque persistant chez l'hébergeur. |

Le dossier de données doit être accessible en écriture par PHP. Seul `public/` est exposé au web : base, code et templates restent hors de la racine HTTP.

---

## Structure

```text
public/            Racine web : routeur (index.php) + CSS
src/               Configuration, base de données, API météo marine, graphiques SVG, traductions (i18n.php), logique métier
templates/         Pages HTML générées en PHP
data/              Base SQLite et logs (créés au démarrage, non versionnés)
Dockerfile         Image PHP 8.3 officielle, sans dépendance supplémentaire
docker-compose.yml Lancement avec volume persistant
```
