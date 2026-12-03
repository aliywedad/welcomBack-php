<?php
declare(strict_types=1);

/**
 * Global configuration for Surfrider WaterWatch (Pure PHP from scratch).
 */

define('APP_NAME', 'Surfrider WaterWatch');
define('APP_SUBTITLE', 'Suivi de l’activité des surfeurs et exposition au milieu littoral');
define('ROOT_DIR', dirname(__DIR__));
// Persistent storage folder (overridable for Docker volumes / PaaS mounted disks)
define('DATA_DIR', rtrim((string)(getenv('SURFRIDER_DATA_DIR') ?: ROOT_DIR . '/data'), '/'));
define('DB_PATH', DATA_DIR . '/surfrider.sqlite');
define('LOG_PATH', DATA_DIR . '/app.log');
define('TEMPLATES_DIR', ROOT_DIR . '/templates');
define('FORECAST_CACHE_TTL_SECONDS', 1800); // 30 minutes

// All local dates/times (session form, "today", tide times) are French coastal time.
date_default_timezone_set('Europe/Paris');

// Rain over the last 48 h that flushes runoff and sewage overflows into the sea (mm).
define('RAIN_WATCH_MM', 10.0);
define('RAIN_ALERT_MM', 25.0);

// Months covered by the official (EU) bathing-water monitoring season.
const BATHING_SEASON_MONTHS = [6, 7, 8, 9];

// Anti-spam / brute-force limits.
define('MAX_SESSIONS_PER_DAY', 6);
define('AUTH_MAX_ATTEMPTS', 8);
define('AUTH_WINDOW_SECONDS', 900);

// Public live webcam pages for each seeded spot (opened as plain links, nothing embedded).
const SPOT_WEBCAMS = [
    'biarritz-cote-des-basques' => 'https://www.quiksilver.fr/surf-webcams/biarritz-cote-des-basques.html',
    'anglet-chambre-damour' => 'https://www.quiksilver.fr/surf-webcams/anglet.html',
    'hossegor-la-graviere' => 'https://www.quiksilver.fr/surf-webcams/hossegor.html',
    'lacanau-ocean-central' => 'https://www.quiksilver.fr/surf-webcams/lacanau.html',
    'la-torche-plomeur' => 'https://fr.surf-forecast.com/breaks/Pointdela-Torche/webcams/latest',
    'crozon-la-palue' => 'https://fr.surf-forecast.com/breaks/La-Palue/webcams/latest',
    'quiberon-cote-sauvage' => 'https://www.baiedequiberon.bzh/webcams',
    'etretat-aval' => 'https://www.allosurf.net/meteo/live/webcam-live-etretat-falaise-la-porte-d-aval-340-787-vue-2378.html',
];

const SURFRIDER_PRODUCTS = [
    'creme_solaire' => 'Crème solaire',
    'parfum_deo' => 'Parfum / Déodorant',
    'creme_hydratante' => 'Crème hydratante',
    'maquillage' => 'Maquillage',
    'essence' => 'Essence / Carburant',
    'cigarette' => 'Cigarette / Mégot',
    'engrais_pesticides' => 'Engrais / Pesticides',
    'peintures' => 'Peintures / Vernis',
    'autre' => 'Autre produit',
];

const POLLUTION_LEVELS = [
    'aucune' => 'Aucune pollution observée',
    'dechets' => 'Déchets / macro-plastiques',
    'bacterio' => 'Suspicion bactériologique (eaux usées / ruissellement)',
    'chimique' => 'Suspicion chimique (hydrocarbures / mousse suspecte)',
];

const HEALTH_SYMPTOMS = [
    'aucun' => 'Aucun symptôme',
    'otite' => 'Otite / douleur auriculaire',
    'gastro' => 'Gastro-entérite',
    'irritation' => 'Irritation cutanée ou oculaire',
    'autre' => 'Autre symptôme',
];
