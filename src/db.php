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
    migrate_schema($pdo);
    migrate_schema_v2($pdo);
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
            webcam_url TEXT DEFAULT NULL,
            cached_forecast_json TEXT DEFAULT NULL,
            forecast_updated_at TEXT DEFAULT NULL
        );

        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE COLLATE NOCASE,
            password_hash TEXT NOT NULL,
            is_admin INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            spot_id INTEGER NOT NULL,
            user_id INTEGER DEFAULT NULL,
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
            alert_handled_at TEXT DEFAULT NULL,
            alert_handled_by INTEGER DEFAULT NULL,
            FOREIGN KEY (spot_id) REFERENCES spots(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        );

        -- Failed logins and sign-ups per (hashed) client address, for throttling.
        CREATE TABLE IF NOT EXISTS auth_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client_hash TEXT NOT NULL,
            attempted_at INTEGER NOT NULL
        );

        CREATE INDEX IF NOT EXISTS idx_sessions_spot ON sessions(spot_id);
        CREATE INDEX IF NOT EXISTS idx_sessions_date ON sessions(session_date);
        CREATE INDEX IF NOT EXISTS idx_auth_attempts ON auth_attempts(client_hash, attempted_at);
    SQL);
}

/**
 * Upgrade databases created by earlier versions (e.g. an existing Docker volume).
 * PRAGMA user_version records the schema version already applied.
 */
function migrate_schema(PDO $pdo): void
{
    $version = (int)$pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version >= 1) {
        return;
    }

    $columns = static fn(string $table): array => array_column(
        $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(),
        'name'
    );

    if (!in_array('user_id', $columns('sessions'), true)) {
        $pdo->exec('ALTER TABLE sessions ADD COLUMN user_id INTEGER DEFAULT NULL REFERENCES users(id) ON DELETE SET NULL');
    }
    if (!in_array('webcam_url', $columns('spots'), true)) {
        $pdo->exec('ALTER TABLE spots ADD COLUMN webcam_url TEXT DEFAULT NULL');
    }
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_sessions_user ON sessions(user_id, session_date)');

    $stmt = $pdo->prepare('UPDATE spots SET webcam_url = :url WHERE slug = :slug AND webcam_url IS NULL');
    foreach (SPOT_WEBCAMS as $slug => $url) {
        $stmt->execute([':url' => $url, ':slug' => $slug]);
    }

    $pdo->exec('PRAGMA user_version = 1');
}

/**
 * v2: admin role + alert follow-up. A report with pollution or a symptom is an alert
 * for the admins until one of them marks it handled.
 */
function migrate_schema_v2(PDO $pdo): void
{
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() >= 2) {
        return;
    }
    $columns = static fn(string $table): array => array_column(
        $pdo->query('PRAGMA table_info(' . $table . ')')->fetchAll(),
        'name'
    );
    if (!in_array('is_admin', $columns('users'), true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN is_admin INTEGER NOT NULL DEFAULT 0');
    }
    $sessionCols = $columns('sessions');
    if (!in_array('alert_handled_at', $sessionCols, true)) {
        $pdo->exec('ALTER TABLE sessions ADD COLUMN alert_handled_at TEXT DEFAULT NULL');
    }
    if (!in_array('alert_handled_by', $sessionCols, true)) {
        $pdo->exec('ALTER TABLE sessions ADD COLUMN alert_handled_by INTEGER DEFAULT NULL');
    }
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_sessions_alert ON sessions(alert_handled_at, pollution_observed)');
    $pdo->exec('PRAGMA user_version = 2');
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
        'INSERT INTO spots (slug, name, city, region, lat, lon, seabed_type, tide_note, webcam_label, webcam_url)
         VALUES (:slug, :name, :city, :region, :lat, :lon, :seabed_type, :tide_note, :webcam_label, :webcam_url)'
    );
    foreach ($spots as $spot) {
        $spot['webcam_url'] = SPOT_WEBCAMS[$spot['slug']] ?? null;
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

    // Demo surfer account (login "demo" / "surfrider2026") with a year of history,
    // so the personal logbook, streak and badges can be shown right away.
    $pdo->prepare('INSERT INTO users (username, password_hash, created_at) VALUES (:u, :h, :c)')->execute([
        ':u' => 'demo',
        ':h' => password_hash('surfrider2026', PASSWORD_DEFAULT),
        ':c' => '2026-01-01T00:00:00Z',
    ]);
    $demoId = (int)$pdo->lastInsertId();

    // [date, spot slug, start, end, products, pollution, symptom, notes]
    $demoLog = [
        ['2026-01-11', 'lacanau-ocean-central', '09:30', '11:00', [], 'aucune', 'aucun', 'Eau à 11 °C, plage déserte.'],
        ['2026-02-08', 'hossegor-la-graviere', '10:00', '11:45', [], 'bacterio', 'gastro', 'Trois jours de tempête avant, eau marron.'],
        ['2026-03-15', 'anglet-chambre-damour', '08:30', '10:00', ['creme_hydratante'], 'dechets', 'aucun', 'Bois flotté et bouteilles après la tempête.'],
        ['2026-04-19', 'biarritz-cote-des-basques', '17:00', '18:30', ['creme_solaire'], 'aucune', 'aucun', ''],
        ['2026-05-24', 'la-torche-plomeur', '14:00', '16:00', ['creme_solaire'], 'aucune', 'aucun', ''],
        ['2026-06-21', 'biarritz-cote-des-basques', '19:00', '20:30', ['creme_solaire', 'parfum_deo'], 'aucune', 'aucun', ''],
        ['2026-07-14', 'hossegor-la-graviere', '07:30', '09:00', ['creme_solaire'], 'aucune', 'aucun', ''],
        ['2026-08-16', 'lacanau-ocean-central', '18:00', '19:45', ['creme_solaire'], 'dechets', 'aucun', 'Mégots et emballages au pied du poste de secours.'],
        ['2026-09-20', 'anglet-chambre-damour', '09:00', '10:30', [], 'aucune', 'aucun', ''],
        ['2026-10-18', 'hossegor-la-graviere', '08:00', '10:00', [], 'chimique', 'irritation', 'Mousse jaunâtre en bord de plage.'],
        ['2026-11-08', 'biarritz-cote-des-basques', '10:00', '11:30', [], 'aucune', 'aucun', ''],
        ['2026-11-15', 'anglet-chambre-damour', '09:00', '10:15', [], 'aucune', 'aucun', ''],
        ['2026-11-22', 'biarritz-cote-des-basques', '15:00', '16:30', ['creme_hydratante'], 'bacterio', 'otite', 'Session juste après un gros orage.'],
        ['2026-11-29', 'hossegor-la-graviere', '09:30', '11:00', [], 'aucune', 'aucun', ''],
        ['2026-12-02', 'biarritz-cote-des-basques', '08:00', '09:15', [], 'aucune', 'aucun', ''],
    ];
    foreach ($demoLog as $i => [$date, $slug, $start, $end, $products, $pollution, $symptom, $notes]) {
        $seedSessions[] = [
            'spot_id' => $slugToId[$slug],
            'user_id' => $demoId,
            'waterman_name' => 'demo',
            'session_date' => $date,
            'start_time' => $start,
            'end_time' => $end,
            'duration_minutes' => compute_duration_minutes($start, $end),
            'swimmers_count' => in_array((int)substr($date, 5, 2), BATHING_SEASON_MONTHS, true) ? 20 + $i * 3 : $i % 3,
            'nautical_users_count' => 6 + ($i * 7) % 19,
            'boats_fishing' => $i % 3,
            'boats_leisure' => $i % 2,
            'boats_sailing' => ($i + 1) % 3,
            'products_used' => json_encode($products),
            'pollution_observed' => $pollution,
            'health_symptoms' => $symptom,
            'notes' => $notes,
        ];
    }

    $insert = $pdo->prepare(
        'INSERT INTO sessions (
            spot_id, user_id, waterman_name, session_date, start_time, end_time, duration_minutes,
            swimmers_count, nautical_users_count, boats_fishing, boats_leisure, boats_sailing,
            products_used, pollution_observed, health_symptoms, notes, created_at
        ) VALUES (
            :spot_id, :user_id, :waterman_name, :session_date, :start_time, :end_time, :duration_minutes,
            :swimmers_count, :nautical_users_count, :boats_fishing, :boats_leisure, :boats_sailing,
            :products_used, :pollution_observed, :health_symptoms, :notes, :created_at
        )'
    );

    foreach ($seedSessions as $s) {
        $s['user_id'] ??= null;
        $s['created_at'] = $s['session_date'] . 'T' . $s['end_time'] . ':00Z';
        $insert->execute($s);
    }
}
