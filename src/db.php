<?php
declare(strict_types=1);

/**
 * PDO SQLite database connection, auto-migration, and seed data.
 */

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0750, true);
    }

    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA journal_mode = WAL;');

    init_schema($pdo);
    seed_initial_data($pdo);

    return $pdo;
}

function init_schema(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
        CREATE TABLE IF NOT EXISTS spots (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            name TEXT NOT NULL,
            city TEXT NOT NULL,
            region TEXT NOT NULL,
            lat REAL NOT NULL,
            lon REAL NOT NULL,
            seabed_type TEXT NOT NULL,
            tide_note TEXT NOT NULL,
            webcam_label TEXT NOT NULL,
            cached_forecast_json TEXT DEFAULT NULL,
            forecast_updated_at TEXT DEFAULT NULL
        );

        CREATE TABLE IF NOT EXISTS sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            spot_id INTEGER NOT NULL,
            waterman_name TEXT NOT NULL,
            session_date TEXT NOT NULL,
            start_time TEXT NOT NULL,
            end_time TEXT NOT NULL,
            duration_minutes INTEGER NOT NULL,
            swimmers_count INTEGER NOT NULL DEFAULT 0,
            nautical_users_count INTEGER NOT NULL DEFAULT 0,
            boats_fishing INTEGER NOT NULL DEFAULT 0,
            boats_leisure INTEGER NOT NULL DEFAULT 0,
            boats_sailing INTEGER NOT NULL DEFAULT 0,
            products_used TEXT NOT NULL DEFAULT '[]',
            pollution_observed TEXT NOT NULL DEFAULT 'aucune',
            health_symptoms TEXT NOT NULL DEFAULT 'aucun',
            notes TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL,
            FOREIGN KEY (spot_id) REFERENCES spots(id) ON DELETE CASCADE
        );

        CREATE INDEX IF NOT EXISTS idx_sessions_spot ON sessions(spot_id);
        CREATE INDEX IF NOT EXISTS idx_sessions_date ON sessions(session_date);
    SQL);
}

function seed_initial_data(PDO $pdo): void
{
    $count = (int)$pdo->query('SELECT COUNT(*) FROM spots')->fetchColumn();
    if ($count > 0) {
        return;
    }

    $spots = [
        [
            'slug' => 'biarritz-cote-des-basques',
            'name' => 'Côte des Basques',
            'city' => 'Biarritz',
            'region' => 'Pays Basque',
            'lat' => 43.4785,
            'lon' => -1.5675,
            'seabed_type' => 'Sable & rochers plats',
            'tide_note' => 'Optimal à marée basse à mi-montante',
            'webcam_label' => 'Vue falaise Sud — Biarritz',
        ],
        [
            'slug' => 'anglet-chambre-damour',
            'name' => "Chambre d'Amour",
            'city' => 'Anglet',
            'region' => 'Pays Basque',
            'lat' => 43.5008,
            'lon' => -1.5453,
            'seabed_type' => 'Sable (beach break)',
            'tide_note' => 'Fonctionne à toutes marées hors très haute',
            'webcam_label' => 'Digue des Sables d’Or — Anglet',
        ],
        [
            'slug' => 'hossegor-la-graviere',
            'name' => 'La Gravière',
            'city' => 'Soorts-Hossegor',
            'region' => 'Landes',
            'lat' => 43.6665,
            'lon' => -1.4437,
            'seabed_type' => 'Sable (shorebreak puissant)',
            'tide_note' => 'Mi-marée à marée basse',
            'webcam_label' => 'Poste MNS Centrale — Hossegor',
        ],
        [
            'slug' => 'lacanau-ocean-central',
            'name' => 'Plage Centrale',
            'city' => 'Lacanau',
            'region' => 'Gironde',
            'lat' => 45.0020,
            'lon' => -1.2015,
            'seabed_type' => 'Sable (bancs mobiles)',
            'tide_note' => 'Mi-marée montante',
            'webcam_label' => 'Front de mer — Lacanau Océan',
        ],
        [
            'slug' => 'la-torche-plomeur',
            'name' => 'Pointe de la Torche',
            'city' => 'Plomeur',
            'region' => 'Finistère',
            'lat' => 47.8367,
            'lon' => -4.3547,
            'seabed_type' => 'Sable & pointe rocheuse',
            'tide_note' => 'Toutes marées, courant latéral au jusant',
            'webcam_label' => 'Presqu’île de la Torche',
        ],
        [
            'slug' => 'crozon-la-palue',
            'name' => 'Plage de la Palue',
            'city' => 'Crozon',
            'region' => 'Finistère',
            'lat' => 48.2039,
            'lon' => -4.5446,
            'seabed_type' => 'Sable (baie exposée)',
            'tide_note' => 'Mi-marée à marée haute',
            'webcam_label' => 'Cap de la Chèvre — Crozon',
        ],
        [
            'slug' => 'quiberon-cote-sauvage',
            'name' => 'Port Blanc (Côte Sauvage)',
            'city' => 'Saint-Pierre-Quiberon',
            'region' => 'Morbihan',
            'lat' => 47.5215,
            'lon' => -3.1538,
            'seabed_type' => 'Sable & dalles rocheuses',
            'tide_note' => 'Mi-marée montante',
            'webcam_label' => 'Arche de Port Blanc',
        ],
        [
            'slug' => 'etretat-aval',
            'name' => 'Falaise d’Aval',
            'city' => 'Étretat',
            'region' => 'Normandie',
            'lat' => 49.7073,
            'lon' => 0.2007,
            'seabed_type' => 'Galets & plateau calcaire',
            'tide_note' => 'Marée basse à mi-marée uniquement',
            'webcam_label' => 'Digue promenade — Étretat',
        ],
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO spots (slug, name, city, region, lat, lon, seabed_type, tide_note, webcam_label)
         VALUES (:slug, :name, :city, :region, :lat, :lon, :seabed_type, :tide_note, :webcam_label)'
    );
    foreach ($spots as $spot) {
        $stmt->execute($spot);
    }

    // Seed representative historical Surfrider sessions so dashboards/charts are rich on first load
    $spotIds = $pdo->query('SELECT id, slug FROM spots')->fetchAll(PDO::FETCH_KEY_PAIR);
    $slugToId = array_flip($spotIds);

    $seedSessions = [
        [
            'spot_id' => $slugToId['biarritz-cote-des-basques'],
            'waterman_name' => 'Camille L.',
            'session_date' => '2026-12-01',
            'start_time' => '08:15',
            'end_time' => '09:45',
            'duration_minutes' => 90,
            'swimmers_count' => 4,
            'nautical_users_count' => 18,
            'boats_fishing' => 1,
            'boats_leisure' => 0,
            'boats_sailing' => 2,
            'products_used' => json_encode(['creme_solaire']),
            'pollution_observed' => 'aucune',
            'health_symptoms' => 'aucun',
            'notes' => 'Eau claire ce matin, belle houle longue d’ouest.',
        ],
        [
            'spot_id' => $slugToId['anglet-chambre-damour'],
            'waterman_name' => 'Lucas M.',
            'session_date' => '2026-12-01',
            'start_time' => '14:00',
            'end_time' => '15:30',
            'duration_minutes' => 90,
            'swimmers_count' => 2,
            'nautical_users_count' => 14,
            'boats_fishing' => 2,
            'boats_leisure' => 1,
            'boats_sailing' => 0,
            'products_used' => json_encode(['creme_solaire', 'parfum_deo']),
            'pollution_observed' => 'bacterio',
            'health_symptoms' => 'otite',
            'notes' => 'Forte pluie la veille, eau trouble près du rejet pluvial.',
        ],
        [
            'spot_id' => $slugToId['hossegor-la-graviere'],
            'waterman_name' => 'Inès R.',
            'session_date' => '2026-12-02',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'duration_minutes' => 120,
            'swimmers_count' => 0,
            'nautical_users_count' => 22,
            'boats_fishing' => 1,
            'boats_leisure' => 0,
            'boats_sailing' => 1,
            'products_used' => json_encode(['creme_hydratante']),
            'pollution_observed' => 'dechets',
            'health_symptoms' => 'aucun',
            'notes' => 'Fragments de filets et plastiques sur la laisse de mer.',
        ],
        [
            'spot_id' => $slugToId['la-torche-plomeur'],
            'waterman_name' => 'Maël K.',
            'session_date' => '2026-12-02',
            'start_time' => '11:30',
            'end_time' => '13:15',
            'duration_minutes' => 105,
            'swimmers_count' => 3,
            'nautical_users_count' => 16,
            'boats_fishing' => 2,
            'boats_leisure' => 0,
            'boats_sailing' => 1,
            'products_used' => json_encode(['creme_solaire']),
            'pollution_observed' => 'aucune',
            'health_symptoms' => 'aucun',
            'notes' => 'Conditions hivernales propres, eau à 12°C.',
        ],
        [
            'spot_id' => $slugToId['etretat-aval'],
            'waterman_name' => 'Théo D.',
            'session_date' => '2026-12-02',
            'start_time' => '15:00',
            'end_time' => '16:10',
            'duration_minutes' => 70,
            'swimmers_count' => 1,
            'nautical_users_count' => 7,
            'boats_fishing' => 3,
            'boats_leisure' => 1,
            'boats_sailing' => 0,
            'products_used' => json_encode(['essence', 'creme_hydratante']),
            'pollution_observed' => 'chimique',
            'health_symptoms' => 'irritation',
            'notes' => 'Odeur d’hydrocarbure en bordure de port.',
        ],
        [
            'spot_id' => $slugToId['lacanau-ocean-central'],
            'waterman_name' => 'Sarah B.',
            'session_date' => '2026-12-03',
            'start_time' => '08:45',
            'end_time' => '10:15',
            'duration_minutes' => 90,
            'swimmers_count' => 2,
            'nautical_users_count' => 12,
            'boats_fishing' => 0,
            'boats_leisure' => 0,
            'boats_sailing' => 1,
            'products_used' => json_encode(['creme_solaire', 'cigarette']),
            'pollution_observed' => 'dechets',
            'health_symptoms' => 'aucun',
            'notes' => 'Plusieurs mégots retrouvés sur l’accès dune.',
        ],
        [
            'spot_id' => $slugToId['biarritz-cote-des-basques'],
            'waterman_name' => 'Nora V.',
            'session_date' => '2026-12-03',
            'start_time' => '10:00',
            'end_time' => '11:45',
            'duration_minutes' => 105,
            'swimmers_count' => 5,
            'nautical_users_count' => 24,
            'boats_fishing' => 0,
            'boats_leisure' => 1,
            'boats_sailing' => 2,
            'products_used' => json_encode(['creme_solaire', 'maquillage']),
            'pollution_observed' => 'aucune',
            'health_symptoms' => 'aucun',
            'notes' => 'Bonne visibilité, houle propre 1.4m.',
        ],
    ];

    $insert = $pdo->prepare(
        'INSERT INTO sessions (
            spot_id, waterman_name, session_date, start_time, end_time, duration_minutes,
            swimmers_count, nautical_users_count, boats_fishing, boats_leisure, boats_sailing,
            products_used, pollution_observed, health_symptoms, notes, created_at
        ) VALUES (
            :spot_id, :waterman_name, :session_date, :start_time, :end_time, :duration_minutes,
            :swimmers_count, :nautical_users_count, :boats_fishing, :boats_leisure, :boats_sailing,
            :products_used, :pollution_observed, :health_symptoms, :notes, :created_at
        )'
    );

    foreach ($seedSessions as $s) {
        $s['created_at'] = $s['session_date'] . 'T' . $s['end_time'] . ':00Z';
        $insert->execute($s);
    }
}
