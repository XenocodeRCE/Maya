<?php
// Public student page — no teacher auth
$competencyLabels = [
    'not_acquired' => 'Non acquis',
    'in_progress'  => 'En cours',
    'acquired'     => 'Acquis',
    'exceeds'      => 'Dépassé',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/main.css">
    <style>
        .student-page { max-width: 680px; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
        .audio-player { width: 100%; margin: .75rem 0; border-radius: 8px; }
        .competency-pill {
            display: inline-block; padding: .3rem .8rem; border-radius: 99px;
            font-size: .875rem; font-weight: 600;
        }
        .cp-not_acquired { background:#fee2e2; color:#991b1b; }
        .cp-in_progress  { background:#fef9c3; color:#713f12; }
        .cp-acquired     { background:#d1fae5; color:#065f46; }
        .cp-exceeds      { background:#dbeafe; color:#1e40af; }
        .reaction-btns   { display:flex; gap:.5rem; flex-wrap:wrap; margin-top:.75rem; }
        .reaction-btn    { padding:.4rem .8rem; border:1px solid var(--border); border-radius:99px;
                           background: var(--surface); cursor:pointer; font-size:.9rem; }
        .reaction-btn.active { background: var(--primary-light); border-color: var(--primary); }
    </style>
</head>
<body style="background:var(--bg)">

<div class="student-page">
    <!-- Header -->
    <div style="text-align:center;margin-bottom:2rem">
        <div style="font-size:2rem">🎙</div>
        <h1 style="font-size:1.3rem;font-weight:800;margin:.25rem 0">
            <?= htmlspecialchars($correction['assignment_title']) ?>
        </h1>
        <p class="text-muted text-sm">Correction de <?= htmlspecialchars($correction['student_name']) ?></p>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <!-- Audio player -->
    <?php if (!empty($timeline)): ?>
        <div class="card" style="margin-bottom:1.25rem">
            <div class="card-header"><span class="card-title">🔊 Écouter la correction</span></div>
            <div class="card-body">
                <?php foreach ($timeline as $item): ?>
                    <audio controls class="audio-player"
                           data-correction="<?= htmlspecialchars($correction['access_code']) ?>"
                           preload="none">
                        <source src="<?= htmlspecialchars($item['source_url']) ?>"
                                type="<?= htmlspecialchars($item['mime_type'] ?? 'audio/webm') ?>">
                        Votre navigateur ne supporte pas la lecture audio.
                    </audio>
                <?php endforeach; ?>

                <!-- Reactions -->
                <div class="reaction-btns" id="reactions">
                    <?php
                    $currentReaction = $listenEvent['reaction'] ?? null;
                    $reactions = ['understood' => '✅ Compris', 'confused' => '❓ Pas compris', 'noted' => '📝 Noté'];
                    foreach ($reactions as $val => $label): ?>
                        <button class="reaction-btn <?= $currentReaction === $val ? 'active' : '' ?>"
                                data-reaction="<?= $val ?>"
                                data-code="<?= htmlspecialchars($correction['access_code']) ?>">
                            <?= $label ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Transcription -->
    <?php if ($correction['transcription']): ?>
        <div class="card" style="margin-bottom:1.25rem">
            <div class="card-header"><span class="card-title">📝 Transcription</span></div>
            <div class="card-body">
                <p style="white-space:pre-wrap;font-size:.9rem;line-height:1.7">
                    <?= htmlspecialchars($correction['transcription']) ?>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- AI synthesis -->
    <?php if ($correction['ai_suggested_comment']): ?>
        <div class="card" style="margin-bottom:1.25rem;border-color:#bbf7d0">
            <div class="card-header" style="background:#f0fdf4"><span class="card-title">🤖 Synthèse IA</span></div>
            <div class="card-body">
                <p style="white-space:pre-wrap;font-size:.9rem;line-height:1.7">
                    <?= htmlspecialchars($correction['ai_suggested_comment']) ?>
                </p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Criteria -->
    <?php if (!empty($criteria)): ?>
        <div class="card" style="margin-bottom:1.25rem">
            <div class="card-header"><span class="card-title">📊 Évaluation par critère</span></div>
            <div class="card-body">
                <?php foreach ($criteria as $c): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid var(--border)">
                        <div style="display:flex;align-items:center;gap:.5rem">
                            <?php if ($c['color']): ?>
                                <span style="width:10px;height:10px;border-radius:50%;background:<?= htmlspecialchars($c['color']) ?>;flex-shrink:0"></span>
                            <?php endif; ?>
                            <span class="text-sm font-bold"><?= htmlspecialchars($c['name']) ?></span>
                        </div>
                        <div>
                            <?php if ($correction['criteria_evaluation_mode'] === 'competency' && $c['competency_level']): ?>
                                <span class="competency-pill cp-<?= htmlspecialchars($c['competency_level']) ?>">
                                    <?= htmlspecialchars($competencyLabels[$c['competency_level']] ?? $c['competency_level']) ?>
                                </span>
                            <?php elseif ($c['grade'] !== null): ?>
                                <span class="font-bold"><?= htmlspecialchars((string)$c['grade']) ?> <span class="text-muted">/ <?= (int)$c['max_points'] ?></span></span>
                            <?php else: ?>
                                <span class="text-muted text-sm">—</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Global grade -->
                <?php if ($correction['global_grade'] !== null || $correction['global_competency_level']): ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:.75rem 0 0">
                        <span class="font-bold">Note globale</span>
                        <?php if ($correction['global_evaluation_mode'] === 'competency' && $correction['global_competency_level']): ?>
                            <span class="competency-pill cp-<?= htmlspecialchars($correction['global_competency_level']) ?>">
                                <?= htmlspecialchars($competencyLabels[$correction['global_competency_level']] ?? $correction['global_competency_level']) ?>
                            </span>
                        <?php else: ?>
                            <span style="font-size:1.25rem;font-weight:800">
                                <?= htmlspecialchars((string)$correction['global_grade']) ?>
                                <span class="text-muted" style="font-size:.875rem">/ <?= (int)$correction['global_max_points'] ?></span>
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($correction['global_comment']): ?>
                    <p style="margin-top:.75rem;font-size:.9rem;color:var(--text);line-height:1.6;white-space:pre-wrap">
                        <?= htmlspecialchars($correction['global_comment']) ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Student feedback -->
    <?php if ($correction['allow_feedback']): ?>
        <div class="card">
            <div class="card-header"><span class="card-title">💬 Laisser un message</span></div>
            <div class="card-body">
                <?php if ($correction['student_comment']): ?>
                    <div class="alert alert-info" style="margin-bottom:1rem">
                        <strong>Votre message :</strong><br>
                        <?= htmlspecialchars($correction['student_comment']) ?>
                    </div>
                <?php endif; ?>
                <?php if ($correction['teacher_reply']): ?>
                    <div class="alert alert-success" style="margin-bottom:1rem">
                        <strong>Réponse de votre professeur :</strong><br>
                        <?= htmlspecialchars($correction['teacher_reply']) ?>
                        <div class="text-xs text-muted" style="margin-top:.3rem">
                            <?= htmlspecialchars(substr($correction['teacher_replied_at'] ?? '', 0, 10)) ?>
                        </div>
                    </div>
                <?php endif; ?>
                <form method="POST" action="/s/<?= rawurlencode($correction['access_code']) ?>/feedback">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                    <textarea name="comment" rows="3" maxlength="2000" required
                              placeholder="Posez une question ou laissez un commentaire…"
                              style="width:100%;padding:.5rem .75rem;border:1px solid var(--border);border-radius:6px;font-size:.9rem;font-family:inherit;resize:vertical"></textarea>
                    <button type="submit" class="btn btn-primary" style="margin-top:.75rem">Envoyer</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Track audio listen
document.querySelectorAll('audio[data-correction]').forEach(audio => {
    let tracked = false;
    audio.addEventListener('play', function() {
        if (tracked) return;
        tracked = true;
        const code = this.dataset.correction;
        fetch('/s/' + encodeURIComponent(code) + '/listen', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_csrf=<?= urlencode(\Maya\Auth::csrfToken()) ?>'
        });
    });
    audio.addEventListener('ended', function() {
        const code = this.dataset.correction;
        fetch('/s/' + encodeURIComponent(code) + '/listen', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_csrf=<?= urlencode(\Maya\Auth::csrfToken()) ?>&listened_full=1'
        });
    });
});

// Reaction buttons
document.querySelectorAll('.reaction-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.reaction-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const code     = this.dataset.code;
        const reaction = this.dataset.reaction;
        fetch('/s/' + encodeURIComponent(code) + '/listen', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: '_csrf=<?= urlencode(\Maya\Auth::csrfToken()) ?>&reaction=' + encodeURIComponent(reaction)
        });
    });
});
</script>
</body>
</html>
