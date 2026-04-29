<?php
// Vars available: $correction, $criteria, $segments, $timeline, $markers, $flash
$correctionId = $correction['id'];
$accessCode   = $correction['access_code'];
$studentUrl   = APP_URL . '/s/' . $accessCode;
$badges = [
    'draft'      => ['gray',   'Brouillon'],
    'recording'  => ['yellow', 'Enregistrement'],
    'processing' => ['blue',   'Traitement IA'],
    'published'  => ['green',  'Publié'],
    'absent'     => ['gray',   'Absent'],
];
[$bc, $bl] = $badges[$correction['status']] ?? ['gray', $correction['status']];
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

    <div class="page-header">
        <div>
            <h1><?= htmlspecialchars($correction['student_name']) ?></h1>
            <span class="text-muted text-sm">
                <?= htmlspecialchars($correction['assignment_title']) ?>
                · <span class="badge badge-<?= $bc ?>"><?= htmlspecialchars($bl) ?></span>
                · Code : <strong><?= htmlspecialchars($accessCode) ?></strong>
            </span>
        </div>
        <div class="flex gap-2">
            <?php if ($correction['status'] !== 'published'): ?>
                <form method="POST" action="/corrections/<?= htmlspecialchars($correctionId) ?>/publish">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                    <input type="hidden" name="global_grade"   id="pub_global_grade">
                    <input type="hidden" name="global_comment" id="pub_global_comment">
                    <button type="submit" class="btn btn-primary" id="publish-btn">Publier</button>
                </form>
            <?php else: ?>
                <a href="<?= htmlspecialchars($studentUrl) ?>" target="_blank"
                   class="btn btn-secondary btn-sm">Voir page élève ↗</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($flash['msg']) ?>
            <?php if ($correction['status'] === 'published'): ?>
                · <a href="/qr/<?= htmlspecialchars($correctionId) ?>" target="_blank">Voir le QR code</a>
                · <a href="<?= htmlspecialchars($studentUrl) ?>" target="_blank">Page élève</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 340px;gap:1.5rem;align-items:start">

        <!-- Left: audio editor -->
        <div>
            <!-- Recorder -->
            <div class="card" id="recorder-card">
                <div class="card-header">
                    <span class="card-title">🎙 Enregistrement audio</span>
                    <span id="record-status" class="badge badge-gray">Prêt</span>
                </div>
                <div class="card-body">
                    <div id="waveform" style="background:#f3f4f6;border-radius:6px;height:80px;margin-bottom:1rem;overflow:hidden"></div>
                    <div style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap">
                        <button class="btn btn-primary" id="record-btn">● Enregistrer</button>
                        <span id="record-timer" class="text-muted text-sm">00:00</span>
                    </div>
                    <div id="upload-progress" style="display:none;margin-top:.75rem">
                        <div style="background:#e5e7eb;border-radius:4px;height:6px">
                            <div id="upload-progress-bar" style="background:var(--primary);height:6px;border-radius:4px;width:0%;transition:width .3s"></div>
                        </div>
                        <p class="text-muted text-xs" style="margin-top:.3rem" id="upload-progress-text">Envoi en cours…</p>
                    </div>
                    <!-- Existing segments -->
                    <div id="segment-list" style="margin-top:1rem;display:flex;flex-direction:column;gap:.5rem">
                        <?php foreach ($segments as $seg): ?>
                            <div class="segment-row" style="display:flex;gap:.5rem;align-items:center">
                                <audio controls preload="metadata" style="flex:1">
                                    <source src="<?= htmlspecialchars($seg['source_url']) ?>">
                                </audio>
                                <button class="btn btn-danger btn-sm delete-segment-btn"
                                        data-segment-id="<?= htmlspecialchars($seg['id']) ?>">🗑</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="reload-banner" class="alert alert-success" style="display:none;margin-top:1rem">
                        Analyse IA terminée. <a href="javascript:location.reload()">Rafraîchir la page</a> pour voir les résultats.
                    </div>
                </div>
            </div>

            <!-- Transcription & AI analysis -->
            <div class="card" style="margin-top:1.25rem" id="ai-card">
                <div class="card-header">
                    <span class="card-title">🤖 Analyse IA</span>
                    <?php if ($correction['analysis_status'] === 'completed'): ?>
                        <span class="badge badge-green">Terminée</span>
                    <?php elseif ($correction['analysis_status'] === 'processing'): ?>
                        <span class="badge badge-yellow">En cours…</span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if ($correction['transcription']): ?>
                        <h4 style="font-size:.875rem;font-weight:600;margin-bottom:.5rem">Transcription</h4>
                        <p class="text-sm" style="white-space:pre-wrap;max-height:120px;overflow-y:auto;background:#f9fafb;padding:.75rem;border-radius:6px">
                            <?= htmlspecialchars($correction['transcription']) ?>
                        </p>
                    <?php endif; ?>
                    <?php if ($correction['ai_suggested_comment']): ?>
                        <h4 style="font-size:.875rem;font-weight:600;margin-top:1rem;margin-bottom:.5rem">Synthèse IA</h4>
                        <div class="text-sm" style="white-space:pre-wrap;background:#f0fdf4;padding:.75rem;border-radius:6px;border:1px solid #bbf7d0">
                            <?= htmlspecialchars($correction['ai_suggested_comment']) ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!$correction['transcription'] && $correction['analysis_status'] !== 'processing'): ?>
                        <p class="text-muted text-sm">
                            L'analyse IA sera lancée automatiquement après l'envoi de l'enregistrement.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right: evaluation panel -->
        <div>
            <!-- Student feedback (if published) -->
            <?php if ($correction['student_comment']): ?>
                <div class="alert alert-info" style="margin-bottom:1.25rem">
                    <strong>Message de l'élève :</strong><br>
                    <?= htmlspecialchars($correction['student_comment']) ?>
                    <div class="text-xs text-muted" style="margin-top:.3rem">
                        <?= htmlspecialchars(substr($correction['student_commented_at'] ?? '', 0, 10)) ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Grades -->
            <div class="card">
                <div class="card-header"><span class="card-title">Évaluation</span></div>
                <div class="card-body">

                    <!-- Criteria -->
                    <?php foreach ($criteria as $c): ?>
                        <div style="margin-bottom:1rem;padding-bottom:1rem;border-bottom:1px solid var(--border)">
                            <label style="font-size:.875rem;font-weight:600;display:flex;align-items:center;gap:.5rem;margin-bottom:.3rem">
                                <?php if ($c['color']): ?>
                                    <span style="width:10px;height:10px;border-radius:50%;background:<?= htmlspecialchars($c['color']) ?>;flex-shrink:0"></span>
                                <?php endif; ?>
                                <?= htmlspecialchars($c['name']) ?>
                            </label>
                            <?php if ($correction['criteria_evaluation_mode'] === 'competency'): ?>
                                <select name="criterion_grade[<?= htmlspecialchars($c['id']) ?>]"
                                        class="criterion-input" style="width:100%;padding:.35rem .5rem;border:1px solid var(--border);border-radius:6px;font-size:.875rem">
                                    <option value="">— non évalué —</option>
                                    <?php foreach (['not_acquired'=>'Non acquis','in_progress'=>'En cours','acquired'=>'Acquis','exceeds'=>'Dépassé'] as $v => $l): ?>
                                        <option value="<?= $v ?>" <?= ($c['competency_level'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <div style="display:flex;align-items:center;gap:.4rem">
                                    <input type="number" name="criterion_grade[<?= htmlspecialchars($c['id']) ?>]"
                                           class="criterion-input"
                                           min="0" max="<?= (int)$c['max_points'] ?>" step="0.5"
                                           value="<?= $c['grade'] !== null ? htmlspecialchars((string)$c['grade']) : '' ?>"
                                           style="width:70px;padding:.35rem .5rem;border:1px solid var(--border);border-radius:6px;font-size:.875rem">
                                    <span class="text-muted text-xs">/ <?= (int)$c['max_points'] ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if ($c['ai_suggested_grade'] !== null): ?>
                                <p class="text-xs text-muted" style="margin-top:.2rem">
                                    IA suggère : <?= htmlspecialchars((string)$c['ai_suggested_grade']) ?>
                                    <?php if ($c['ai_suggested_comment']): ?>
                                        — <?= htmlspecialchars(substr($c['ai_suggested_comment'], 0, 80)) ?>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <!-- Global grade -->
                    <div style="margin-top:.5rem">
                        <label style="font-size:.875rem;font-weight:700;margin-bottom:.3rem;display:block">Note globale</label>
                        <?php if ($correction['global_evaluation_mode'] === 'competency'): ?>
                            <select id="global_grade_input" style="width:100%;padding:.4rem .6rem;border:1px solid var(--border);border-radius:6px">
                                <option value="">— non évalué —</option>
                                <?php foreach (['not_acquired'=>'Non acquis','in_progress'=>'En cours','acquired'=>'Acquis','exceeds'=>'Dépassé'] as $v => $l): ?>
                                    <option value="<?= $v ?>" <?= ($correction['global_competency_level'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <div style="display:flex;align-items:center;gap:.5rem">
                                <input type="number" id="global_grade_input"
                                       min="0" max="<?= (int)$correction['global_max_points'] ?>" step="0.5"
                                       value="<?= $correction['global_grade'] !== null ? htmlspecialchars((string)$correction['global_grade']) : '' ?>"
                                       style="width:80px;padding:.4rem .6rem;border:1px solid var(--border);border-radius:6px">
                                <span class="text-muted">/ <?= (int)$correction['global_max_points'] ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($correction['ai_suggested_grade'] !== null): ?>
                            <p class="text-xs text-muted" style="margin-top:.3rem">
                                IA suggère : <?= htmlspecialchars((string)$correction['ai_suggested_grade']) ?> / <?= (int)$correction['global_max_points'] ?>
                            </p>
                        <?php endif; ?>
                    </div>

                    <div class="form-group" style="margin-top:1rem">
                        <label style="font-size:.875rem;font-weight:700">Appréciation</label>
                        <textarea id="global_comment_input" rows="3"
                                  style="width:100%;padding:.4rem .6rem;border:1px solid var(--border);border-radius:6px;font-size:.875rem;font-family:inherit"
                                  placeholder="Commentaire global…"><?= htmlspecialchars($correction['global_comment'] ?? '') ?></textarea>
                    </div>

                    <!-- QR code link -->
                    <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border);text-align:center">
                        <a href="/qr/<?= htmlspecialchars($correctionId) ?>" target="_blank"
                           class="btn btn-secondary btn-sm" style="width:100%">🔲 Afficher le QR code</a>
                        <p class="text-xs text-muted" style="margin-top:.4rem">
                            Code : <strong><?= htmlspecialchars($accessCode) ?></strong>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Globals used by recorder.js
const CORRECTION_ID = <?= json_encode($correctionId) ?>;
const CSRF_TOKEN    = <?= json_encode(\Maya\Auth::csrfToken()) ?>;
</script>
<script src="https://unpkg.com/wavesurfer.js@7/dist/wavesurfer.min.js"></script>
<script src="/assets/js/recorder.js"></script>

<script>
// Wire up publish button to grab grade/comment from the form
document.getElementById('publish-btn')?.addEventListener('click', function(e) {
    const grade   = document.getElementById('global_grade_input')?.value ?? '';
    const comment = document.getElementById('global_comment_input')?.value ?? '';
    document.getElementById('pub_global_grade').value   = grade;
    document.getElementById('pub_global_comment').value = comment;
});
</script>

<?php require __DIR__ . '/../layout/foot.php'; ?>
