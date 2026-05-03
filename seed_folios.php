<?php

declare(strict_types=1);

/**
 * seed_folios.php — Import the 13 global philosophy remediation folios into the DB.
 *
 * Usage:  php seed_folios.php
 *
 * Reads Markdown files from $SOURCE_DIR, inserts them as global folios (teacher_id = NULL).
 * Safe to re-run: skips folios whose code already exists as a global folio.
 */

namespace Maya;

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';

$SOURCE_DIR = 'C:\\Users\\samja\\Documents\\metodooo\\Manuel Terminal - Méthode';

// -----------------------------------------------------------------------
// Folio definitions: filename fragment → [code, title, keywords[]]
// -----------------------------------------------------------------------
$folioMap = [
    'A - Analyser un concept' => [
        'code'     => 'A',
        'title'    => 'A — Analyser un concept',
        'keywords' => ['concept', 'analyser', 'définition', 'définir', 'terme', 'vague', 'sens', 'ambigu', 'ambiguïté', 'abstrait'],
    ],
    'B - Construire un argument' => [
        'code'     => 'B',
        'title'    => 'B — Construire un argument',
        'keywords' => ['argument', 'argumenter', 'argumenté', 'démontrer', 'démonstration', 'justifier', 'justification', 'affirmer', 'affirmation', 'raison', 'preuve', 'pas de raison', 'pourquoi'],
    ],
    'C - Utiliser un exemple' => [
        'code'     => 'C',
        'title'    => 'C — Utiliser un exemple de manière pertinente',
        'keywords' => ['exemple', 'exemples', 'illustrer', 'illustration', 'concret', 'concrètement', 'cas particulier', 'instance'],
    ],
    'D - Mobiliser une référence' => [
        'code'     => 'D',
        'title'    => 'D — Mobiliser une référence philosophique',
        'keywords' => ['auteur', 'référence', 'philosophe', 'citer', 'citation', 'texte', 'kant', 'platon', 'descartes', 'aristote', 'hegel', 'sartre', 'marx', 'rousseau', 'nietzsche', 'spinoza', 'hume', 'locke'],
    ],
    'E -Rédiger avec rigueur' => [
        'code'     => 'E',
        'title'    => 'E — Rédiger avec rigueur',
        'keywords' => ['rédiger', 'rédaction', 'phrase', 'formuler', 'formulation', 'clarté', 'flou', 'imprécis', 'style', 'expression', 'écriture', 'précision', 'brouillon', 'vague'],
    ],
    'F - Analyser un sujet' => [
        'code'     => 'F',
        'title'    => 'F — Analyser un sujet',
        'keywords' => ['sujet', 'analyser le sujet', 'enjeux', 'comprendre la question', 'mots du sujet', 'termes', 'question posée'],
    ],
    'G - Problématiser' => [
        'code'     => 'G',
        'title'    => 'G — Problématiser',
        'keywords' => ['problématique', 'problème', 'problématiser', 'tension', 'opposition', 'enjeu', 'conflit', 'thèse antithèse', 'alternative'],
    ],
    'H - Formuler une objection' => [
        'code'     => 'H',
        'title'    => 'H — Formuler une objection',
        'keywords' => ['objection', 'objecter', 'nuancer', 'nuance', 'nuancé', 'certes', 'cependant', 'limite', 'limites', 'contredire', 'contradiction', 'adverse', 'réfuter'],
    ],
    'I - Construire une progression' => [
        'code'     => 'I',
        'title'    => 'I — Construire une progression',
        'keywords' => ['plan', 'progression', 'organisation', 'partie', 'construction', 'développement', 'structure du devoir', 'thèse antithèse synthèse'],
    ],
    'J - Rédiger une transition' => [
        'code'     => 'J',
        'title'    => 'J — Rédiger une transition',
        'keywords' => ['transition', 'lien', 'enchaînement', 'passage', 'articulation', 'articuler', 'connecter'],
    ],
    'K - Identifier la thèse' => [
        'code'     => 'K',
        'title'    => 'K — Identifier la thèse',
        'keywords' => ['thèse', 'identifier la thèse', 'idée principale', 'position de l\'auteur', 'ce que l\'auteur soutient', 'soutient', 'défend', 'affirme'],
    ],
    'L - Repérer la structure argumentative' => [
        'code'     => 'L',
        'title'    => 'L — Repérer la structure argumentative',
        'keywords' => ['structure argumentative', 'raisonnement', 'logique', 'étapes', 'articulation du texte', 'comment l\'auteur'],
    ],
    'M - Expliquer sans paraphraser' => [
        'code'     => 'M',
        'title'    => 'M — Expliquer sans paraphraser',
        'keywords' => ['paraphraser', 'paraphrase', 'expliquer le texte', 'reformuler', 'recopier', 'résumé', 'commentaire de texte', 'pas une explication'],
    ],
];

$db  = Database::getInstance();
$now = date('Y-m-d\TH:i:s\Z');
$inserted = 0;
$skipped  = 0;

// Read all .md files in the source directory
$files = glob($SOURCE_DIR . DIRECTORY_SEPARATOR . '*.md');
if (!$files) {
    echo "Aucun fichier .md trouvé dans : $SOURCE_DIR\n";
    exit(1);
}

foreach ($folioMap as $keyFragment => $meta) {
    // Find matching file
    $matchFile = null;
    foreach ($files as $file) {
        $basename = basename($file, '.md');
        if (str_starts_with($basename, $keyFragment)) {
            $matchFile = $file;
            break;
        }
    }
    if (!$matchFile) {
        echo "⚠  Fichier non trouvé pour : $keyFragment\n";
        continue;
    }

    // Check if already exists
    $existing = $db->fetchOne(
        'SELECT id FROM folios WHERE teacher_id IS NULL AND code = ?',
        [$meta['code']]
    );
    if ($existing) {
        echo "Skipping {$meta['code']} — {$meta['title']} (already exists)\n";
        $skipped++;
        continue;
    }

    $content  = file_get_contents($matchFile);
    $keywords = json_encode($meta['keywords'], JSON_UNESCAPED_UNICODE);
    $id       = Database::cuid();

    $db->execute(
        'INSERT INTO folios (id, teacher_id, code, title, content, keywords, sort_order, created_at, updated_at)
         VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $meta['code'], $meta['title'], $content, $keywords, ord($meta['code']), $now, $now]
    );

    echo "Inserted {$meta['code']} — {$meta['title']}\n";
    $inserted++;
}

echo "\nDone. Inserted: $inserted, Skipped: $skipped\n";
