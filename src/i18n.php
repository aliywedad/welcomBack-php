<?php
declare(strict_types=1);

/**
 * Minimal FR/EN translation layer (pure PHP, no library).
 * French is the default language; the choice is kept in the PHP session.
 */

const SUPPORTED_LANGS = ['fr', 'en'];
const DEFAULT_LANG = 'fr';

function current_lang(): string
{
    $lang = $_SESSION['lang'] ?? DEFAULT_LANG;
    return in_array($lang, SUPPORTED_LANGS, true) ? $lang : DEFAULT_LANG;
}

/**
 * Translate a key, replacing {placeholders}. Returns plain text: escape it with e() when printing.
 */
function t(string $key, array $vars = []): string
{
    $dict = translations();
    $text = $dict[current_lang()][$key] ?? $dict[DEFAULT_LANG][$key] ?? $key;
    foreach ($vars as $name => $value) {
        $text = str_replace('{' . $name . '}', (string)$value, $text);
    }
    return $text;
}

/** Translate a seeded French data value (spot descriptions); unknown text is returned unchanged. */
function td(string $frenchText): string
{
    if (current_lang() === 'fr') {
        return $frenchText;
    }
    return data_translations_en()[$frenchText] ?? $frenchText;
}

/** Localised label lists, keyed like the French constants used for validation and exports. */
function product_labels(): array
{
    return current_lang() === 'en' ? [
        'creme_solaire' => 'Sunscreen',
        'parfum_deo' => 'Perfume / deodorant',
        'creme_hydratante' => 'Moisturiser',
        'maquillage' => 'Make-up',
        'essence' => 'Petrol / fuel',
        'cigarette' => 'Cigarette / butt',
        'engrais_pesticides' => 'Fertiliser / pesticides',
        'peintures' => 'Paint / varnish',
        'autre' => 'Other product',
    ] : SURFRIDER_PRODUCTS;
}

function pollution_labels(): array
{
    return current_lang() === 'en' ? [
        'aucune' => 'No pollution seen',
        'dechets' => 'Litter / macro-plastics',
        'bacterio' => 'Suspected bacterial (sewage / runoff)',
        'chimique' => 'Suspected chemical (hydrocarbons / unusual foam)',
    ] : POLLUTION_LEVELS;
}

function symptom_labels(): array
{
    return current_lang() === 'en' ? [
        'aucun' => 'No symptoms',
        'otite' => 'Ear infection / ear pain',
        'gastro' => 'Gastroenteritis',
        'irritation' => 'Skin or eye irritation',
        'autre' => 'Other symptom',
    ] : HEALTH_SYMPTOMS;
}

/** URL of the current page with ?lang=xx, used by the FR | EN links. */
function lang_switch_url(string $lang): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $query = $_GET;
    $query['lang'] = $lang;
    return $path . '?' . http_build_query($query);
}

function data_translations_en(): array
{
    return [
        // Seabed
        'Sable & rochers plats' => 'Sand and flat rocks',
        'Sable (beach break)' => 'Sand (beach break)',
        'Sable (shorebreak puissant)' => 'Sand (powerful shorebreak)',
        'Sable (bancs mobiles)' => 'Sand (shifting banks)',
        'Sable & pointe rocheuse' => 'Sand and rocky point',
        'Sable (baie exposée)' => 'Sand (exposed bay)',
        'Sable & dalles rocheuses' => 'Sand and rock slabs',
        'Galets & plateau calcaire' => 'Pebbles and chalk reef',
        // Tide
        'Optimal à marée basse à mi-montante' => 'Best from low tide to mid rising',
        'Fonctionne à toutes marées hors très haute' => 'Works at all tides except very high',
        'Mi-marée à marée basse' => 'Mid to low tide',
        'Mi-marée montante' => 'Mid rising tide',
        'Toutes marées, courant latéral au jusant' => 'All tides, side current on the ebb',
        'Mi-marée à marée haute' => 'Mid to high tide',
        'Marée basse à mi-marée uniquement' => 'Low to mid tide only',
        // Viewpoints
        'Vue falaise Sud — Biarritz' => 'South cliff view — Biarritz',
        'Digue des Sables d’Or — Anglet' => 'Sables d’Or seawall — Anglet',
        'Poste MNS Centrale — Hossegor' => 'Central lifeguard post — Hossegor',
        'Front de mer — Lacanau Océan' => 'Seafront — Lacanau Océan',
        'Presqu’île de la Torche' => 'La Torche peninsula',
        'Arche de Port Blanc' => 'Port Blanc arch',
        'Digue promenade — Étretat' => 'Promenade seawall — Étretat',
    ];
}

function translations(): array
{
    static $t = null;
    if ($t !== null) {
        return $t;
    }

    $t = [
        'fr' => [
            // Layout
            'meta.description' => "Suivi de l'activité des surfeurs et de leur exposition au milieu littoral",
            'skip' => 'Aller au contenu',
            'masthead.bulletin' => 'Bulletin des spots',
            'masthead.sources' => 'Prévisions Open-Meteo · relevés des surfeurs',
            'lang.label' => 'Langue',
            'nav.label' => 'Navigation principale',
            'nav.spots' => 'Spots',
            'nav.observatory' => 'Observatoire',
            'nav.log' => 'Remplir une fiche',
            'footer.p1' => "Projet Nuit de l'Info 2026, sujet 3 (Surfrider Foundation). Site écrit en PHP, sans framework ni JavaScript ; base SQLite.",
            'footer.forecasts' => 'Prévisions marines :',
            'footer.disclaimer' => "Les fiches sont saisies par les surfeurs eux-mêmes et ne remplacent pas les contrôles officiels de qualité de l'eau.",
            'footer.csv' => 'Toutes les fiches en CSV',
            'footer.json' => 'Toutes les fiches en JSON',

            // Page titles
            'title.home' => 'Conditions des spots et fiches de session',
            'title.spot_404' => 'Spot introuvable',
            'title.log' => 'Remplir une fiche de session',
            'title.dashboard' => 'Observatoire',
            'title.404' => 'Page introuvable',

            // Flash messages & errors
            'flash.csrf' => 'Jeton de sécurité invalide. Veuillez réessayer.',
            'flash.refreshed' => 'Prévisions actualisées pour {spot}.',
            'flash.saved' => "Fiche enregistrée ({duration} dans l'eau). Merci !",
            'err.csrf' => 'Votre session a expiré. Veuillez renvoyer le formulaire.',
            'err.spot' => 'Choisissez un spot dans la liste.',
            'err.name' => 'Indiquez un nom ou un pseudo (1 à 80 caractères).',
            'err.date' => 'Date invalide (format AAAA-MM-JJ).',
            'err.time' => "L'heure de sortie doit être après l'heure d'entrée (format HH:MM).",
            'err.count' => '{label} : nombre entier entre 0 et 5000.',
            'err.pollution' => 'Valeur de pollution invalide.',
            'err.symptom' => 'Symptôme invalide.',
            'err.notes' => 'Les notes ne doivent pas dépasser 600 caractères.',

            // Water status
            'status.alert' => 'Vigilance',
            'status.alert_detail' => '{alerts} signalement(s) de pollution, {symptoms} symptôme(s) sur les 5 dernières fiches',
            'status.watch' => 'Déchets signalés',
            'status.watch_detail' => '{n} fiche(s) récente(s) mentionnent des déchets',
            'status.ok' => 'Rien de signalé',
            'status.ok_detail' => 'Aucune pollution ni symptôme sur les dernières fiches',

            // Directions & coordinates
            'dir.wind' => 'Vent',
            'dir.swell' => 'Houle',
            'dir.label' => '{what} de secteur {dir} ({deg}°)',
            'coord.e' => 'E',
            'coord.w' => 'O',
            'chart.empty' => 'Pas encore de données pour ce graphique.',

            // Shared table columns
            'col.spot' => 'Spot',
            'col.swell' => 'Houle',
            'col.wind' => 'Vent',
            'col.water' => 'Eau',
            'col.reports' => 'Fiches',
            'col.flags' => 'Signalements',
            'col.date' => 'Date',
            'col.surfer' => 'Surfeur',
            'col.in_water' => "Dans l'eau",
            'col.swimmers' => 'Baigneurs',
            'col.swimmers_short' => 'Baign.',
            'col.nautical' => 'Pratiquants nautiques',
            'col.nautical_short' => 'Naut.',
            'col.boats' => 'Bateaux',
            'col.boats_detail' => 'Bateaux : pêche / loisir / voile',
            'col.boats_abbr' => 'P/L/V',
            'col.products' => 'Produits',
            'col.observations' => 'Observations',
            'col.hours' => 'Heures',
            'col.sessions' => 'Sessions',
            'col.product' => 'Produit',
            'none' => 'aucun',
            'tag.ok' => 'RAS',

            // Home
            'home.kicker' => 'Avant et après la session',
            'home.title' => "Ce que les surfeurs ont vu dans l'eau.",
            'home.flagged' => 'Sur les {total} spots suivis, {n} ont un signalement récent (déchets, pollution ou symptôme après la baignade).',
            'home.none_flagged' => "Aucun des {total} spots suivis n'a de signalement récent.",
            'home.intro' => "Regardez la houle avant de partir, et en rentrant, remplissez la fiche : deux minutes, et vos observations rejoignent celles des autres pratiquants.",
            'home.cta' => 'Remplir une fiche de session',
            'home.see_obs' => "Voir l'observatoire",
            'home.ledger' => "Totaux de l'observatoire",
            'stat.reports' => 'Fiches de session',
            'stat.hours' => "Heures passées dans l'eau",
            'stat.pollution' => 'Fiches avec pollution ou déchets',
            'stat.symptoms' => 'Symptômes déclarés',
            'home.spots_title' => 'Conditions par spot',
            'home.updated' => 'Mis à jour {time}, actualisé toutes les 30 min.',
            'home.board_caption' => "Houle, vent, température de l'eau et signalements pour chaque spot",
            'home.estimate_title' => 'Estimation, source distante indisponible',
            'home.estimate_note' => "* Estimation locale : le service de prévisions n'a pas répondu, valeurs indicatives.",
            'home.latest' => 'Dernières fiches',
            'home.all' => 'Toutes les fiches',
            'home.no_reports' => "Aucune fiche pour l'instant.",
            'home.first' => 'Remplir la première',
            'home.at' => 'à',
            'home.in_water' => "dans l'eau",
            'home.why_title' => 'Pourquoi remplir une fiche ?',
            'home.why_1' => "Les contrôles officiels de qualité de l'eau s'arrêtent avec la saison balnéaire. Les surfeurs, eux, vont à l'eau toute l'année.",
            'home.why_2' => "Chaque fiche indique combien de temps vous êtes resté dans l'eau, qui était autour (baigneurs, bateaux), quels produits vous aviez sur la peau et ce que vous avez remarqué. Surfrider peut ainsi mesurer l'exposition réelle des pratiquants et repérer les spots à surveiller.",

            // Spot page
            'crumbs' => "Fil d'Ariane",
            'spot.src.live' => 'relevé en direct',
            'spot.src.cached' => 'relevé de moins de 30 min',
            'spot.src.stale' => 'dernier relevé connu, le service ne répond pas',
            'spot.src.fallback' => 'estimation locale, le service ne répond pas',
            'spot.conditions' => 'Conditions',
            'spot.swell' => 'Houle',
            'spot.period_sector' => 'période {period} s, secteur {dir}',
            'spot.wind' => 'Vent à 10 m',
            'spot.sector' => 'secteur {dir} ({deg}°)',
            'spot.water' => 'Eau',
            'spot.seabed' => 'Fond',
            'spot.tide' => 'Marée',
            'spot.webcam' => 'Point de vue',
            'spot.source' => 'Source Open-Meteo, {state} ({time}).',
            'spot.flags_title' => 'Signalements des surfeurs',
            'spot.log_here' => 'Remplir une fiche pour ce spot',
            'spot.refresh' => 'Actualiser les prévisions',
            'spot.reports_title' => 'Fiches sur ce spot',
            'spot.analyse' => "Analyser dans l'observatoire",
            'spot.none' => "Personne n'a encore rempli de fiche ici.",
            'spot.be_first' => 'Être le premier',

            // Session form
            'log.kicker' => 'Après la session',
            'log.title' => 'Fiche de session',
            'log.intro' => "La version numérique de la fiche papier Surfrider. Les champs marqués d'un astérisque sont obligatoires ; la durée est calculée à partir des heures d'entrée et de sortie.",
            'log.not_saved' => "La fiche n'a pas été enregistrée",
            'log.s1' => 'Où et quand',
            'log.spot' => 'Spot',
            'log.choose_spot' => 'Choisir un spot',
            'log.name' => 'Votre nom ou pseudo',
            'log.date' => 'Date',
            'log.start' => "Entrée dans l'eau",
            'log.end' => "Sortie de l'eau",
            'log.s2' => 'Qui était autour de vous',
            'log.s2_hint' => 'Une estimation suffit. Laissez 0 si personne.',
            'count.swimmers' => 'Baigneurs',
            'count.swimmers_help' => "dans l'eau sans planche",
            'count.nautical' => 'Pratiquants',
            'count.nautical_help' => 'surf, bodyboard, kite…',
            'count.fishing' => 'Bateaux de pêche',
            'count.leisure' => 'Bateaux de loisir',
            'count.leisure_help' => 'moteur, jet-ski',
            'count.sailing' => 'Voiliers',
            'log.s3' => 'Produits utilisés dans la journée',
            'log.s3_hint' => "Cochez tout ce que vous avez appliqué ou manipulé avant d'aller à l'eau.",
            'log.s4' => 'Ce que vous avez remarqué',
            'log.pollution' => 'Pollution ou déchets',
            'log.symptom' => 'Symptôme après la session',
            'log.notes' => 'Notes',
            'log.notes_help' => 'facultatif, 600 caractères max.',
            'log.notes_hint' => "Couleur ou odeur de l'eau, rejet pluvial, mousse, déchets sur la plage…",
            'log.submit' => 'Enregistrer la fiche',
            'log.cancel' => 'Annuler',

            // Observatory
            'dash.kicker' => 'Données ouvertes',
            'dash.title' => 'Observatoire',
            'dash.intro' => 'Toutes les fiches remplies par les surfeurs, à filtrer et à télécharger.',
            'dash.intro_filtered' => 'Les exports reprennent les filtres en cours.',
            'dash.csv' => 'Télécharger CSV',
            'dash.json' => 'Télécharger JSON',
            'dash.filters_label' => 'Filtrer les fiches',
            'dash.f_spot' => 'Spot',
            'dash.all_m' => 'Tous',
            'dash.from' => 'Du',
            'dash.to' => 'Au',
            'dash.f_obs' => 'Observation',
            'dash.all_f' => 'Toutes',
            'dash.filter' => 'Filtrer',
            'dash.clear' => 'Effacer',
            'stat.reports_short' => 'Fiches',
            'stat.time' => "Temps dans l'eau",
            'stat.pollution_short' => 'Pollution ou déchets',
            'stat.symptoms_short' => 'Symptômes',
            'dash.chart1' => "Heures dans l'eau, par spot",
            'dash.chart1_summary' => '{spot} arrive en tête avec {hours} h sur {n} session(s).',
            'dash.chart1_svg' => "Heures passées dans l'eau par spot",
            'dash.chart2' => 'Produits utilisés avant la session',
            'dash.chart2_summary' => '{product} : cité dans {n} fiche(s) sur {total} ({pct} %).',
            'dash.chart2_svg' => 'Nombre de fiches citant chaque produit',
            'dash.see_numbers' => 'Voir les chiffres',
            'unit.h' => 'h',
            'unit.reports' => 'fiches',
            'unit.report' => 'fiche',
            'dash.reports' => 'Fiches',
            'dash.add' => 'Ajouter une fiche',
            'dash.none' => 'Aucune fiche ne correspond à ces filtres.',
            'dash.show_all' => 'Tout afficher',
            'dash.list_label' => 'Liste des fiches',

            // 404
            'nf.kicker' => 'Erreur 404',
            'nf.title' => 'Rien à cet endroit.',
            'nf.text' => "La page ou le spot demandé n'existe pas, ou l'adresse est mal recopiée.",
            'nf.back' => 'Retour aux spots',
        ],

        'en' => [
            'meta.description' => 'Tracking surfer activity and their exposure to the coastal environment',
            'skip' => 'Skip to content',
            'masthead.bulletin' => 'Spot report',
            'masthead.sources' => 'Open-Meteo forecasts · surfer reports',
            'lang.label' => 'Language',
            'nav.label' => 'Main navigation',
            'nav.spots' => 'Spots',
            'nav.observatory' => 'Observatory',
            'nav.log' => 'Log a session',
            'footer.p1' => "Nuit de l'Info 2026 project, topic 3 (Surfrider Foundation). Written in PHP with no framework and no JavaScript; SQLite database.",
            'footer.forecasts' => 'Marine forecasts:',
            'footer.disclaimer' => 'Reports are entered by surfers themselves and do not replace official water quality testing.',
            'footer.csv' => 'All reports as CSV',
            'footer.json' => 'All reports as JSON',

            'title.home' => 'Spot conditions and session reports',
            'title.spot_404' => 'Spot not found',
            'title.log' => 'Log a session',
            'title.dashboard' => 'Observatory',
            'title.404' => 'Page not found',

            'flash.csrf' => 'Invalid security token. Please try again.',
            'flash.refreshed' => 'Forecast refreshed for {spot}.',
            'flash.saved' => 'Report saved ({duration} in the water). Thank you!',
            'err.csrf' => 'Your session expired. Please submit the form again.',
            'err.spot' => 'Pick a spot from the list.',
            'err.name' => 'Enter a name or nickname (1 to 80 characters).',
            'err.date' => 'Invalid date (YYYY-MM-DD).',
            'err.time' => 'Exit time must be after entry time (HH:MM).',
            'err.count' => '{label}: whole number between 0 and 5000.',
            'err.pollution' => 'Invalid pollution value.',
            'err.symptom' => 'Invalid symptom.',
            'err.notes' => 'Notes must be 600 characters or fewer.',

            'status.alert' => 'Caution',
            'status.alert_detail' => '{alerts} pollution report(s), {symptoms} symptom(s) in the last 5 reports',
            'status.watch' => 'Litter reported',
            'status.watch_detail' => '{n} recent report(s) mention litter',
            'status.ok' => 'Nothing reported',
            'status.ok_detail' => 'No pollution or symptoms in recent reports',

            'dir.wind' => 'Wind',
            'dir.swell' => 'Swell',
            'dir.label' => '{what} from {dir} ({deg}°)',
            'coord.e' => 'E',
            'coord.w' => 'W',
            'chart.empty' => 'No data for this chart yet.',

            'col.spot' => 'Spot',
            'col.swell' => 'Swell',
            'col.wind' => 'Wind',
            'col.water' => 'Water',
            'col.reports' => 'Reports',
            'col.flags' => 'Flags',
            'col.date' => 'Date',
            'col.surfer' => 'Surfer',
            'col.in_water' => 'In the water',
            'col.swimmers' => 'Swimmers',
            'col.swimmers_short' => 'Swim.',
            'col.nautical' => 'Water-sports users',
            'col.nautical_short' => 'Board',
            'col.boats' => 'Boats',
            'col.boats_detail' => 'Boats: fishing / leisure / sailing',
            'col.boats_abbr' => 'F/L/S',
            'col.products' => 'Products',
            'col.observations' => 'Observations',
            'col.hours' => 'Hours',
            'col.sessions' => 'Sessions',
            'col.product' => 'Product',
            'none' => 'none',
            'tag.ok' => 'All clear',

            'home.kicker' => 'Before and after your session',
            'home.title' => 'What surfers saw in the water.',
            'home.flagged' => 'Of the {total} spots we follow, {n} have a recent report (litter, pollution or a symptom after surfing).',
            'home.none_flagged' => 'None of the {total} spots we follow has a recent report.',
            'home.intro' => "Check the swell before you go, and fill in a report when you get back: it takes two minutes, and your observations join everyone else's.",
            'home.cta' => 'Log a session',
            'home.see_obs' => 'Open the observatory',
            'home.ledger' => 'Observatory totals',
            'stat.reports' => 'Session reports',
            'stat.hours' => 'Hours in the water',
            'stat.pollution' => 'Reports with pollution or litter',
            'stat.symptoms' => 'Symptoms reported',
            'home.spots_title' => 'Conditions by spot',
            'home.updated' => 'Updated {time}, refreshed every 30 min.',
            'home.board_caption' => 'Swell, wind, water temperature and reports for each spot',
            'home.estimate_title' => 'Estimate, forecast service unavailable',
            'home.estimate_note' => '* Local estimate: the forecast service did not respond, values are indicative.',
            'home.latest' => 'Latest reports',
            'home.all' => 'All reports',
            'home.no_reports' => 'No reports yet.',
            'home.first' => 'Fill in the first one',
            'home.at' => 'at',
            'home.in_water' => 'in the water',
            'home.why_title' => 'Why fill in a report?',
            'home.why_1' => 'Official water quality testing stops when the bathing season ends. Surfers go in all year round.',
            'home.why_2' => 'Each report records how long you stayed in, who was around (swimmers, boats), which products you had on your skin and what you noticed. Surfrider can then measure how exposed people really are and find the spots that need watching.',

            'crumbs' => 'Breadcrumb',
            'spot.src.live' => 'live reading',
            'spot.src.cached' => 'reading less than 30 min old',
            'spot.src.stale' => 'last known reading, service not responding',
            'spot.src.fallback' => 'local estimate, service not responding',
            'spot.conditions' => 'Conditions',
            'spot.swell' => 'Swell',
            'spot.period_sector' => 'period {period} s, from {dir}',
            'spot.wind' => 'Wind at 10 m',
            'spot.sector' => 'from {dir} ({deg}°)',
            'spot.water' => 'Water',
            'spot.seabed' => 'Seabed',
            'spot.tide' => 'Tide',
            'spot.webcam' => 'Viewpoint',
            'spot.source' => 'Source: Open-Meteo, {state} ({time}).',
            'spot.flags_title' => 'Surfer reports',
            'spot.log_here' => 'Log a session here',
            'spot.refresh' => 'Refresh forecast',
            'spot.reports_title' => 'Reports for this spot',
            'spot.analyse' => 'Analyse in the observatory',
            'spot.none' => 'Nobody has logged a session here yet.',
            'spot.be_first' => 'Be the first',

            'log.kicker' => 'After your session',
            'log.title' => 'Session report',
            'log.intro' => "The digital version of Surfrider's paper form. Fields marked with an asterisk are required; the duration is worked out from your entry and exit times.",
            'log.not_saved' => 'The report was not saved',
            'log.s1' => 'Where and when',
            'log.spot' => 'Spot',
            'log.choose_spot' => 'Choose a spot',
            'log.name' => 'Your name or nickname',
            'log.date' => 'Date',
            'log.start' => 'Into the water',
            'log.end' => 'Out of the water',
            'log.s2' => 'Who was around you',
            'log.s2_hint' => 'A rough count is fine. Leave 0 if nobody.',
            'count.swimmers' => 'Swimmers',
            'count.swimmers_help' => 'in the water without a board',
            'count.nautical' => 'Water-sports users',
            'count.nautical_help' => 'surf, bodyboard, kite…',
            'count.fishing' => 'Fishing boats',
            'count.leisure' => 'Leisure boats',
            'count.leisure_help' => 'motorboats, jet skis',
            'count.sailing' => 'Sailing boats',
            'log.s3' => 'Products used during the day',
            'log.s3_hint' => 'Tick everything you applied or handled before going in.',
            'log.s4' => 'What you noticed',
            'log.pollution' => 'Pollution or litter',
            'log.symptom' => 'Symptom after the session',
            'log.notes' => 'Notes',
            'log.notes_help' => 'optional, 600 characters max.',
            'log.notes_hint' => 'Water colour or smell, storm-drain outflow, foam, litter on the beach…',
            'log.submit' => 'Save report',
            'log.cancel' => 'Cancel',

            'dash.kicker' => 'Open data',
            'dash.title' => 'Observatory',
            'dash.intro' => 'Every report filled in by surfers, ready to filter and download.',
            'dash.intro_filtered' => 'Downloads use the current filters.',
            'dash.csv' => 'Download CSV',
            'dash.json' => 'Download JSON',
            'dash.filters_label' => 'Filter reports',
            'dash.f_spot' => 'Spot',
            'dash.all_m' => 'All',
            'dash.from' => 'From',
            'dash.to' => 'To',
            'dash.f_obs' => 'Observation',
            'dash.all_f' => 'All',
            'dash.filter' => 'Filter',
            'dash.clear' => 'Clear',
            'stat.reports_short' => 'Reports',
            'stat.time' => 'Time in the water',
            'stat.pollution_short' => 'Pollution or litter',
            'stat.symptoms_short' => 'Symptoms',
            'dash.chart1' => 'Hours in the water, by spot',
            'dash.chart1_summary' => '{spot} comes first with {hours} h over {n} session(s).',
            'dash.chart1_svg' => 'Hours spent in the water per spot',
            'dash.chart2' => 'Products used before the session',
            'dash.chart2_summary' => '{product}: mentioned in {n} of {total} report(s) ({pct}%).',
            'dash.chart2_svg' => 'Number of reports mentioning each product',
            'dash.see_numbers' => 'Show the numbers',
            'unit.h' => 'h',
            'unit.reports' => 'reports',
            'unit.report' => 'report',
            'dash.reports' => 'Reports',
            'dash.add' => 'Add a report',
            'dash.none' => 'No report matches these filters.',
            'dash.show_all' => 'Show all',
            'dash.list_label' => 'Report list',

            'nf.kicker' => 'Error 404',
            'nf.title' => 'Nothing here.',
            'nf.text' => "The page or spot you asked for doesn't exist, or the address has a typo.",
            'nf.back' => 'Back to spots',
        ],
    ];

    return $t;
}
