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
