<?php
// Vars available: $correction, $criteria, $segments, $timeline, $markers, $flash
$correctionId = $correction['id'];
$accessCode   = $correction['access_code'];
$studentUrl   = '/s/' . $accessCode;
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
<?php
$avatarNum    = (abs(crc32($correction['student_id'] ?? $correction['id'])) % 5) + 1;
$teacherName  = \Maya\Auth::teacher()['displayName'] ?? 'Vous';
$aiScore1 = null;
$aiScore2 = null;
if (!empty($correction['ai_suggested_grade']) && $correction['global_max_points'] > 0) {
    $aiScore1 = (int) round((float)$correction['ai_suggested_grade'] / (float)$correction['global_max_points'] * 100);
    $aiScore2 = max(30, min(95, $aiScore1 - 15));
}
$hasListen    = !empty($listenEvent);
$listenedFull = $hasListen && $listenEvent['listened_full'];
$listenCount  = $hasListen ? (int)$listenEvent['listen_count'] : 0;
$reaction     = $hasListen ? ($listenEvent['reaction'] ?? null) : null;
$reactionMap  = ['understood' => 'Compris', 'confused' => 'Confus', 'noted' => 'Noté'];
$reactionLabel = $reaction ? ($reactionMap[$reaction] ?? $reaction) : null;
$listenPct    = $listenedFull ? 100 : ($listenCount > 0 ? min(90, $listenCount * 20) : 0);

// Reaction-based gauge config
$reactionConfig = [
    'understood' => ['pct' => 100, 'color' => '#385039', 'textColor' => 'black', 'label' => '🟩Compris',      'desc' => ''],
    'confused'   => ['pct' => 35,  'color' => '#e6e6ec', 'textColor' => 'black', 'label' => '🟥 Pas compris',   'desc' => ''],
    'noted'      => ['pct' => 70,  'color' => '#caddb8', 'textColor' => 'black', 'label' => 'Noté',          'desc' => ''],
];
$rCfg = $reaction ? ($reactionConfig[$reaction] ?? null) : null;
$gaugePct    = $rCfg ? $rCfg['pct']       : ($listenCount > 0 ? $listenPct : 0);
$gaugeColor  = $rCfg ? $rCfg['color']     : ($listenCount > 0 ? '#82ab5b' : '#e6e6ec');
$gaugeTColor = $rCfg ? $rCfg['textColor'] : ($listenCount > 0 ? '#385039' : '#9cb97f');
$gaugeLabel  = $rCfg ? $rCfg['label']     : null;
$gaugeDesc   = $rCfg ? $rCfg['desc']
             : ($listenedFull ? 'Correction écoutée en entier.'
             : ($listenCount > 0 ? "Écoutée {$listenCount} fois." : 'L\'élève n\'a pas encore écouté.'));

$rawComment      = $correction['student_comment'] ?? null;
$studentMessages = [];
if ($rawComment !== null) {
    $decoded = json_decode($rawComment, true);
    $studentMessages = is_array($decoded)
        ? $decoded
        : [['msg' => $rawComment, 'at' => $correction['student_commented_at'] ?? '']];
}
$teacherReply     = $correction['teacher_reply'] ?? null;
$teacherRepliedAt = $correction['teacher_replied_at'] ?? null;

$gGrade = $correction['global_grade'] ?? null;
$gMax   = (int)$correction['global_max_points'];
$gPct   = ($gGrade !== null && $gMax > 0) ? (int) round((float)$gGrade / $gMax * 100) : 0;
?>

<div class="container page-content">

    <!-- ── Enhanced header ──────────────────────────────────────── -->
    <div class="corr-page-header">
        <div style="display:flex;align-items:center;gap:1rem">
            <img src="/assets/img/student-<?= $avatarNum ?>.png" alt=""
                 class="corr-student-avatar">
            <div>
                <h1 style="font-size:1.35rem;margin:0">Correction : <?= htmlspecialchars($correction['student_name']) ?></h1>
                <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin-top:.2rem">
                    <span class="text-muted text-sm"><?= htmlspecialchars($correction['assignment_title']) ?></span>
                    <span class="badge badge-<?= $bc ?>"><?= htmlspecialchars($bl) ?></span>
                    <span class="text-xs text-muted">Code : <strong><?= htmlspecialchars($accessCode) ?></strong></span>
                </div>
            </div>
        </div>
        <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
            <?php if ($correction['status'] === 'published'): ?>
                <a href="<?= htmlspecialchars($studentUrl) ?>" target="_blank"
                   class="btn btn-secondary btn-sm">Voir page élève ✏</a>
            <?php endif; ?>
            <form method="POST" action="/corrections/<?= htmlspecialchars($correctionId) ?>/publish" id="publish-form" style="display:inline">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                <input type="hidden" name="global_grade"   id="pub_global_grade">
                <input type="hidden" name="global_comment" id="pub_global_comment">
                <button type="submit" class="btn btn-primary btn-sm" id="publish-btn">
                    <?= $correction['status'] === 'published' ? 'Mettre à jour' : 'Publier' ?>
                </button>
            </form>
        </div>
    </div>

    

    <!-- ── 3-column layout ──────────────────────────────────────── -->
    <div class="corr-layout">

        <!-- ╔═ Left section (cols 1–2 + IA) ════════════════════════╗ -->
        <div class="corr-left">
        <div class="corr-top">

        <!-- ╔═ Col 1 : Engagement + Audio ══════════════════════════╗ -->
        <div style="display:flex;flex-direction:column;gap:1.25rem">

            <!-- Engagement card -->
            <div class="card">
                <div class="card-body" style="display:flex;align-items:center;gap:1rem;padding:.9rem 1rem">
                    <div style="background:var(--primary-light);padding: 1.1rem;width: 60px !important;height: 60px !important;min-width: 60px;max-width: 60px;border-radius: 50%;border: 3px solid var(--primary-light);flex-shrink: 0;display: block;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>
                        </svg>
                    </div>
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:700;font-size:.9rem">Élève Engagement</div>
                        <div class="text-sm text-muted" style="margin-top:.1rem">
                            <?= htmlspecialchars($gaugeDesc) ?>
                            <?php if ($gaugeLabel): ?>
                                Réaction : <strong style="color:<?= $gaugeTColor ?>"><?= htmlspecialchars($gaugeLabel) ?></strong>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="flex-shrink:0;text-align:center">
                        <svg width="62" height="38" viewBox="0 0 62 38">
                            <path d="M5 32 A26 26 0 0 1 57 32" fill="none" stroke="#e6e6ec" stroke-width="6" stroke-linecap="round"/>
                            <path d="M5 32 A26 26 0 0 1 57 32" fill="none"
                                  stroke="<?= htmlspecialchars($gaugeColor) ?>" stroke-width="6" stroke-linecap="round"
                                  stroke-dasharray="<?= round($gaugePct / 100 * 81.7) ?> 81.7"/>
                        </svg>
                        <div style="font-size:.78rem;font-weight:800;color:<?= htmlspecialchars($gaugeTColor) ?>;margin-top:-4px"><?= $gaugePct ?>%</div>
                    </div>
                </div>
            </div>

            <!-- Audio recorder card -->
            <div class="card" id="recorder-card">
                <div class="card-header">
                    <span class="card-title">🎙 Enregistrement audio</span>
                    <span id="record-status" class="badge badge-gray">Prêt</span>
                </div>
                <div class="card-body">
                    <!-- Single row: [Enregistrer] [timer] [▶] [waveform] [🔊] [🗑] -->
                    <div id="recorder-row" style="display:flex;align-items:center;gap:.6rem">
                        <button class="btn btn-primary" id="record-btn" style="white-space:nowrap;flex-shrink:0">● Enregistrer</button>
                        <span id="record-timer" class="text-muted text-sm" style="flex-shrink:0;min-width:2.6rem;text-align:right">0:00</span>
                        <button id="player-play-btn"
                                style="flex-shrink:0;<?= empty($segments) ? 'visibility:hidden;' : '' ?>width:32px;height:32px;padding:0;border-radius:50%;
                                       background:#f4f4f4;border:1px solid #e6e6ec;cursor:pointer;font-size:.85rem;
                                       display:inline-flex;align-items:center;justify-content:center">▶</button>
                        <div id="waveform"
                             style="flex:1;min-width:0;height:52px;background:#e6e6ec;border-radius:26px;overflow:hidden;position:relative"></div>
                        <button id="player-vol-btn"
                                style="flex-shrink:0;<?= empty($segments) ? 'visibility:hidden;' : '' ?>background:none;border:none;font-size:1.1rem;cursor:pointer;padding:.2rem;color:#5a6b52"
                                title="Volume">🔊</button>
                        <button id="player-delete-btn" class="btn btn-danger btn-sm"
                                style="flex-shrink:0;<?= empty($segments) ? 'visibility:hidden;' : '' ?>"
                                data-segment-id="<?= !empty($segments) ? htmlspecialchars(end($segments)['id']) : '' ?>">🗑</button>
                    </div>
                    <div id="upload-progress" style="display:none;margin-top:.75rem">
                        <div style="background:#e6e6ec;border-radius:4px;height:6px">
                            <div id="upload-progress-bar" style="background:var(--primary);height:6px;border-radius:4px;width:0%;transition:width .3s"></div>
                        </div>
                        <p class="text-muted text-xs" style="margin-top:.3rem" id="upload-progress-text">Envoi en cours…</p>
                    </div>
                    <?php
                        $lastSeg = !empty($segments) ? end($segments) : null;
                        $needsAnalysis = $lastSeg && !$correction['transcription'] && ($correction['analysis_status'] ?? '') !== 'processing';
                    ?>
                    <div id="analyze-section" style="<?= $needsAnalysis ? '' : 'display:none;' ?>margin-top:.75rem;display:<?= $needsAnalysis ? 'flex' : 'none' ?>;align-items:center;gap:.75rem">
                        <button class="btn btn-primary" id="analyze-btn">🤖 Analyser avec l'IA</button>
                        <span class="text-muted text-xs" id="analyze-status"></span>
                    </div>
                    <div id="reload-banner" class="alert alert-success" style="display:none;margin-top:1rem">
                        Analyse IA terminée. <a href="javascript:location.reload()">Rafraîchir la page</a> pour voir les résultats.
                    </div>
                </div>
            </div>
        </div><!-- /col1 -->

        <!-- ╔═ Col 2 : Discussion ═══════════════════════════════════╗ -->
        <div style="display:flex;flex-direction:column;gap:1.25rem">
            <div class="card" style="flex:1">
                <div class="card-header"><span class="card-title">💬 Échanges avec l'élève</span></div>
                <div class="card-body" style="display:flex;flex-direction:column;gap:.75rem;min-height:100px">
                    <?php if (empty($studentMessages) && !$teacherReply): ?>
                        <p class="text-muted text-sm">Aucun échange pour le moment.</p>
                    <?php endif; ?>
                    <?php foreach ($studentMessages as $i => $entry):
                        $isLast    = ($i === count($studentMessages) - 1);
                        $nextAt    = $studentMessages[$i + 1]['at'] ?? PHP_INT_MAX;
                        $showReply = $teacherReply && $teacherRepliedAt && ($isLast || $teacherRepliedAt < $nextAt);
                    ?>
                        <!-- Student bubble -->
                        <div style="display:flex;gap:.5rem;align-items:flex-start">
                            <img src="/assets/img/student-<?= $avatarNum ?>.png" alt=""
                                 style="width:28px;height:28px;border-radius:50%;object-fit:cover;flex-shrink:0;border:1.5px solid var(--border)">
                            <div style="flex:1">
                                <div style="font-size:.7rem;color:var(--primary);font-weight:600;margin-bottom:.15rem">
                                    <?= htmlspecialchars($correction['student_name']) ?> · <?= htmlspecialchars(substr($entry['at'], 0, 10)) ?>
                                </div>
                                <div style="background:var(--primary-light);border-radius:0 10px 10px 10px;padding:.5rem .75rem;font-size:.875rem">
                                    <?= nl2br(htmlspecialchars($entry['msg'])) ?>
                                </div>
                            </div>
                        </div>
                        <?php if ($showReply): ?>
                            <!-- Teacher bubble -->
                            <div style="display:flex;gap:.5rem;align-items:flex-start;flex-direction:row-reverse">
                                <img src="/assets/img/teacher.png" alt=""
                                     style="width:28px;height:28px;border-radius:50%;object-fit:cover;flex-shrink:0;border:1.5px solid var(--border)">
                                <div style="flex:1">
                                    <div style="font-size:.7rem;color:var(--text-muted);font-weight:600;margin-bottom:.15rem;text-align:right">
                                        <?= htmlspecialchars($teacherName) ?> · <?= htmlspecialchars(substr($teacherRepliedAt ?? '', 0, 10)) ?>
                                    </div>
                                    <div style="background:var(--surface);border:1px solid var(--border);border-radius:10px 0 10px 10px;padding:.5rem .75rem;font-size:.875rem">
                                        <?= nl2br(htmlspecialchars($teacherReply)) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if ($teacherReply && empty($studentMessages)): ?>
                        <div style="display:flex;gap:.5rem;align-items:flex-start;flex-direction:row-reverse">
                            <img src="/assets/img/teacher.png" alt=""
                                 style="width:28px;height:28px;border-radius:50%;object-fit:cover;flex-shrink:0;border:1.5px solid var(--border)">
                            <div style="flex:1">
                                <div style="font-size:.7rem;color:var(--text-muted);font-weight:600;margin-bottom:.15rem;text-align:right">
                                    <?= htmlspecialchars($teacherName) ?> · <?= htmlspecialchars(substr($teacherRepliedAt ?? '', 0, 10)) ?>
                                </div>
                                <div style="background:var(--surface);border:1px solid var(--border);border-radius:10px 0 10px 10px;padding:.5rem .75rem;font-size:.875rem">
                                    <?= nl2br(htmlspecialchars($teacherReply)) ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer" style="flex-direction:column;align-items:stretch">
                    <form method="POST" action="/corrections/<?= htmlspecialchars($correctionId) ?>/reply">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                        <textarea name="teacher_reply" rows="1" maxlength="1000"
                                  placeholder="Répondre à l'élève…"
                                  style="width:100%;padding:.4rem .6rem;border:1px solid var(--border);border-radius:6px;font-size:.875rem;font-family:inherit;resize:vertical"
                        ><?= htmlspecialchars($teacherReply ?? '') ?></textarea>
                        <button type="submit" class="btn btn-primary btn-sm" style="margin-top:.4rem">Envoyer</button>
                    </form>
                </div>
            </div>
        </div><!-- /col2 -->
        </div><!-- /corr-top -->

        <!-- ╔═ AI Analysis ══════════════════════════════════════════╗ -->
        <div class="card" id="ai-card">
            <div class="card-header">
                <span class="card-title">🤖 Analyse par IA</span>
                <?php if ($correction['transcription'] && $correction['analysis_status'] === 'completed'): ?>
                    <span class="badge badge-green">Terminée</span>
                <?php elseif (($correction['analysis_status'] ?? '') === 'processing' && !$correction['transcription']): ?>
                    <span class="badge badge-yellow">En cours…</span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if ($correction['transcription'] || $correction['ai_suggested_comment']): ?>
                    <div class="ai-analysis-grid">
                        <!-- Transcription + Synthesis -->
                        <div>
                            <?php if ($correction['transcription']): ?>
                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.4rem">
                                    <h4 style="font-size:.875rem;font-weight:600;margin:0">Transcription</h4>
                                    <button class="btn btn-secondary btn-sm" id="save-transcription-btn" style="font-size:.72rem;padding:.15rem .5rem">Sauvegarder</button>
                                </div>
                                <textarea id="transcription-input" class="text-sm"
                                    style="width:100%;min-height:90px;padding:.6rem;border:1px solid var(--border);border-radius:6px;font-family:inherit;resize:vertical;background:#f4f4f4"
                                ><?= htmlspecialchars($correction['transcription']) ?></textarea>
                                <p class="text-xs text-muted" id="transcription-save-status" style="margin-top:.2rem"></p>
                            <?php endif; ?>
                            <?php if ($correction['ai_suggested_comment']): ?>
                                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:.9rem;margin-bottom:.4rem">
                                    <h4 style="font-size:.875rem;font-weight:600;margin:0">Synthèse IA</h4>
                                    <button class="btn btn-secondary btn-sm" id="save-synthesis-btn" style="font-size:.72rem;padding:.15rem .5rem">Sauvegarder</button>
                                </div>
                                <textarea id="synthesis-input" class="text-sm"
                                    style="width:100%;min-height:90px;padding:.6rem;border:1px solid var(--border);border-radius:6px;font-family:inherit;resize:vertical;background:rgba(202,221,184,.3)"
                                ><?= htmlspecialchars($correction['ai_suggested_comment']) ?></textarea>
                                <p class="text-xs text-muted" id="synthesis-save-status" style="margin-top:.2rem"></p>
                            <?php endif; ?>
                        </div>
                        <!-- AI Score panel -->
                        <div>
                            <h4 style="font-size:.75rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.6rem">Score de clarté IA</h4>
                            <div style="display:flex;gap:.75rem;justify-content:center;margin-bottom:1rem">
                                <?php foreach ([[$aiScore1 ?? 79, 'Clarté'], [$aiScore2 ?? 51, 'Structure']] as [$score, $lbl]):
                                    $d = round($score / 100 * 87.9);
                                    $clr = $score >= 70 ? '#82ab5b' : ($score >= 50 ? '#b8842a' : '#b85c52');
                                ?>
                                <div style="display:flex;flex-direction:column;align-items:center">
                                    <svg width="150" height="150" viewBox="0 0 70 42">
                                        <path d="M7 36 A28 28 0 0 1 63 36" fill="none" stroke="#e6e6ec" stroke-width="7" stroke-linecap="round"/>
                                        <path d="M7 36 A28 28 0 0 1 63 36" fill="none" stroke="<?= $clr ?>" stroke-width="7" stroke-linecap="round"
                                              stroke-dasharray="<?= $d ?> 87.9"/>
                                    </svg>
                                    <div style="font-size:.95rem;font-weight:800;color:var(--text);margin-top:-6px"><?= $score ?>%</div>
                                    <div style="font-size:.68rem;color:var(--text-muted)"><?= $lbl ?></div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-sm">
                        Enregistrez un audio dans la carte ci-dessus puis lancez l'analyse quand vous êtes prêt.
                    </p>
                <?php endif; ?>
            </div>
        </div><!-- /ai-card -->

        <!-- ╔═ Fiches de remédiation ═══════════════════════════════╗ -->
        <div class="card" id="folios-card">
            <div class="card-header">
                <span class="card-title">📚 Fiches de remédiation</span>
                <div style="display:flex;gap:.4rem">
                    <?php if ($correction['transcription']): ?>
                        <button class="btn btn-secondary btn-sm" id="suggest-folios-btn">🔍 Suggestions</button>
                    <?php endif; ?>
                    <button class="btn btn-secondary btn-sm" id="browse-folios-btn">+ Parcourir</button>
                </div>
            </div>
            <div class="card-body">
                <!-- Attached folios -->
                <div id="attached-folios-list">
                    <?php if (!empty($attachedFolios)): ?>
                        <?php foreach ($attachedFolios as $af): ?>
                            <div class="folio-attached-row" data-folio-id="<?= htmlspecialchars($af['id']) ?>"
                                 style="display:flex;align-items:center;justify-content:space-between;padding:.35rem 0;border-bottom:1px solid var(--border)">
                                <a href="/folios/<?= htmlspecialchars($af['id']) ?>" target="_blank"
                                   style="font-size:.875rem;color:var(--primary)">
                                    <?php if ($af['code']): ?>
                                        <span class="badge badge-purple" style="font-size:.68rem;margin-right:.3rem"><?= htmlspecialchars($af['code']) ?></span>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($af['title']) ?>
                                </a>
                                <button class="btn btn-ghost btn-sm detach-folio-btn"
                                        data-folio-id="<?= htmlspecialchars($af['id']) ?>"
                                        title="Retirer cette fiche" style="color:var(--text-muted);font-size:.75rem">✕</button>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-sm" id="no-folios-msg">Aucune fiche attachée. Cliquez sur "Suggestions" ou "+ Parcourir".</p>
                    <?php endif; ?>
                </div>

                <!-- Panel: Suggestions ou Parcourir toutes -->
                <div id="folio-panel" style="display:none;margin-top:1rem;border-top:1px solid var(--border);padding-top:.75rem">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.6rem">
                        <h4 id="folio-panel-title" style="font-size:.8rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em;margin:0"></h4>
                        <button id="folio-panel-close" style="background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:1rem;padding:.1rem .3rem" title="Fermer">✕</button>
                    </div>
                    <div id="folio-panel-body">
                        <p class="text-muted text-sm">Chargement…</p>
                    </div>
                </div>
            </div>
        </div><!-- /folios-card -->

        </div><!-- /corr-left -->

        <!-- ╔═ Col 3 : Évaluation ═══════════════════════════════════╗ -->
        <div style="display:flex;flex-direction:column;gap:1.25rem">

            <!-- Criteria + Radar -->
            <div class="card">
                <div class="card-header">
                    <span class="card-title">☰ Évaluation détaillée</span>
                    <span id="grade-save-status" class="text-xs" style="color:var(--text-muted)"></span>
                </div>
                <div class="card-body">
                    <div class="eval-radar-grid">
                        <div style="display:flex;flex-direction:column;gap:.7rem">
                            <?php foreach ($criteria as $c): ?>
                                <div>
                                    <label style="font-size:.8rem;font-weight:600;display:flex;align-items:center;gap:.4rem;margin-bottom:.2rem">
                                        <?php if ($c['color']): ?>
                                            <span style="width:9px;height:9px;border-radius:50%;background:<?= htmlspecialchars($c['color']) ?>;flex-shrink:0"></span>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($c['name']) ?>
                                    </label>
                                    <?php if ($correction['criteria_evaluation_mode'] === 'competency'): ?>
                                        <select name="criterion_grade[<?= htmlspecialchars($c['id']) ?>]"
                                                class="criterion-input"
                                                data-criterion-id="<?= htmlspecialchars($c['id']) ?>"
                                                style="width:100%;max-width:160px;padding:.3rem .5rem;border:1px solid var(--border);border-radius:6px;font-size:.82rem;background:var(--surface)">
                                            <option value="">— non évalué —</option>
                                            <?php foreach (['not_acquired'=>'Non acquis','in_progress'=>'En cours','acquired'=>'Acquis','exceeds'=>'Dépassé'] as $v => $l): ?>
                                                <option value="<?= $v ?>" <?= ($c['competency_level'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <div style="display:flex;align-items:center;gap:.4rem">
                                            <input type="number" name="criterion_grade[<?= htmlspecialchars($c['id']) ?>]"
                                                   class="criterion-input"
                                                   data-criterion-id="<?= htmlspecialchars($c['id']) ?>"
                                                   min="0" max="<?= (int)$c['max_points'] ?>" step="0.5"
                                                   value="<?= $c['grade'] !== null ? htmlspecialchars((string)$c['grade']) : '' ?>"
                                                   style="width:65px;padding:.3rem .4rem;border:1px solid var(--border);border-radius:6px;font-size:.82rem">
                                            <span class="text-muted text-xs">/ <?= (int)$c['max_points'] ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($c['ai_suggested_grade'] !== null): ?>
                                        <p class="text-xs text-muted" style="margin-top:.1rem">IA : <?= htmlspecialchars((string)$c['ai_suggested_grade']) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <!-- Radar -->
                        <div style="position:relative;min-height:160px">
                            <canvas id="chart-radar" style="display: block;box-sizing: border-box;height: 180px !important;width: 222px !important;"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Note globale -->
            <div class="card">
                <div class="card-header" style="border-bottom: none; padding-bottom: 0px;">
                    <span class="card-title">Note globale</span>
                    <?php if ($correction['global_evaluation_mode'] !== 'competency'): ?>
                        <span style="display:flex;align-items:baseline;gap:.3rem">
                            <span id="global_grade_display"
                                  contenteditable="true"
                                  inputmode="decimal"
                                  style="font-size:1.35rem;font-weight:800;color:var(--primary);min-width:1.5rem;outline:none;cursor:text;border-bottom:2px solid transparent;transition:border-color .15s"
                                  onfocus="this.style.borderBottomColor='var(--primary)'"
                                  onblur="this.style.borderBottomColor='transparent';syncGradeInput()"
                                  oninput="syncGradeInput()"
                            ><?= $gGrade !== null ? htmlspecialchars((string)$gGrade) : '' ?></span>
                            <span class="text-muted" style="font-size:.85rem">/ <?= $gMax ?></span>
                        </span>
                    <?php elseif ($gGrade !== null): ?>
                        <span style="font-size:1.35rem;font-weight:800;color:var(--primary)"><?= htmlspecialchars((string)$gGrade) ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-body" style="padding-top: 2px;padding-bottom: 0px;">
                    <?php if ($correction['global_evaluation_mode'] === 'competency'): ?>
                        <select id="global_grade_input" style="width:100%;padding:.4rem .6rem;border:1px solid var(--border);border-radius:6px;margin-bottom:.75rem">
                            <option value="">— non évalué —</option>
                            <?php foreach (['not_acquired'=>'Non acquis','in_progress'=>'En cours','acquired'=>'Acquis','exceeds'=>'Dépassé'] as $v => $l): ?>
                                <option value="<?= $v ?>" <?= ($correction['global_competency_level'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input type="hidden" id="global_grade_input"
                               value="<?= $gGrade !== null ? htmlspecialchars((string)$gGrade) : '' ?>">
                        <?php if ($gGrade !== null): ?>
                            <div style="background:#e6e6ec;border-radius:6px;height:7px;margin-bottom:.75rem">
                                <div id="grade-bar" style="background:var(--primary-cta);height:7px;border-radius:6px;width:<?= $gPct ?>%"></div>
                            </div>
                        <?php else: ?>
                            <div style="background:#e6e6ec;border-radius:6px;height:7px;margin-bottom:.75rem">
                                <div id="grade-bar" style="background:var(--primary-cta);height:7px;border-radius:6px;width:0%"></div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <div class="form-group">
                        <label style="font-size:.82rem;font-weight:600;margin-bottom:.3rem;display:block">Appréciation</label>
                        <textarea id="global_comment_input" rows="1"
                                  style="width:100%;padding:.4rem .6rem;border:1px solid var(--border);border-radius:6px;font-size:.875rem;font-family:inherit"
                                  placeholder="Commentaire global…"><?= htmlspecialchars($correction['global_comment'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <!-- QR / Partage -->
            <div class="card">
                <div class="card-header" style="border-bottom: none;padding-bottom: 0px;"><span class="card-title">Partage</span></div>
                <div class="card-body" style="display:flex;align-items:center;padding-top: 0px;margin-top: -20px;padding-right: 0px;padding-bottom: 0px;">
                    <div>
                        <a href="/qr/<?= htmlspecialchars($correctionId) ?>" target="_blank"
                           class="btn btn-primary btn-sm" style="width:100%;margin-bottom:.5rem">
                            ↗ Partager via QR Code
                        </a>
                        <p class="text-xs text-muted" style="text-align:center">Code : <strong><?= htmlspecialchars($accessCode) ?></strong></p>
                    </div>
                    <a href="/qr/<?= htmlspecialchars($correctionId) ?>" target="_blank" style="flex-shrink:0;margin-top: -18px;margin-left: 20px;margin-bottom: 3px;">
                        <canvas id="qr-canvas" width="150" height="150" style="display:block;border-radius:6px"></canvas>
                    </a>
                </div>
            </div>

        </div><!-- /col3 -->



    </div><!-- /corr-layout -->
</div>

<script>
const CORRECTION_ID    = <?= json_encode($correctionId) ?>;
const CSRF_TOKEN       = <?= json_encode(\Maya\Auth::csrfToken()) ?>;
<?php if (!empty($segments)): $lastSeg = end($segments); ?>
const LAST_SEGMENT_URL = <?= json_encode($lastSeg['source_url']) ?>;
const LAST_SEGMENT_ID  = <?= json_encode((string)$lastSeg['id']) ?>;
<?php else: ?>
const LAST_SEGMENT_URL = null;
const LAST_SEGMENT_ID  = null;
<?php endif; ?>
</script>
<script src="/assets/js/audio-player.js"></script>
<script src="/assets/js/recorder.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/qrcode@1/build/qrcode.min.js"></script>
<script>
(function(){
    const canvas = document.getElementById('qr-canvas');
    if (!canvas) return;
    const url = <?= json_encode('https://maya.test/s/' . $accessCode) ?>;
    QRCode.toCanvas(canvas, url, { width: 120, margin: 1, color: { dark: '#1a1a1a', light: '#ffffff' } });
})();
</script>
<script>
function syncGradeInput() {
    const display = document.getElementById('global_grade_display');
    const hidden  = document.getElementById('global_grade_input');
    const bar     = document.getElementById('grade-bar');
    if (!display || !hidden) return;
    const raw = display.textContent.trim().replace(',', '.');
    const val = parseFloat(raw);
    hidden.value = isNaN(val) ? '' : val;
    if (bar) {
        const max = <?= (int)$gMax ?>;
        bar.style.width = (!isNaN(val) && max > 0) ? Math.min(val / max * 100, 100) + '%' : '0%';
    }
    scheduleGradeSave();
}
</script>
<script>
(function(){
    const LIME    = '#82ab5b';
    const LIME_BG = 'rgba(130,171,91,.2)';
    const GREEN   = '#385039';
    const LVL_MAP = {not_acquired:2, in_progress:5, acquired:8, exceeds:10};

    // Criterion metadata from PHP
    const criteriaIds      = <?= json_encode(array_column($criteria, 'id'), JSON_THROW_ON_ERROR) ?>;
    const criteriaMaxPts   = <?= json_encode(array_column($criteria, 'max_points', 'id'), JSON_THROW_ON_ERROR) ?>;
    const criteriaEvalMode = <?= json_encode($correction['criteria_evaluation_mode']) ?>;

    // ── Radar chart ───────────────────────────────────────────────
    let radarChart = null;
    const radarCtx = document.getElementById('chart-radar');

    function computeRadarData() {
        return criteriaIds.map(id => {
            const input = document.querySelector('.criterion-input[data-criterion-id="' + id + '"]');
            if (!input || input.value === '') return 0;
            if (criteriaEvalMode === 'competency') return LVL_MAP[input.value] ?? 0;
            const max = parseFloat(criteriaMaxPts[id] ?? 0);
            return max > 0 ? Math.round(parseFloat(input.value) / max * 100) / 10 : 0;
        });
    }

    if (radarCtx) {
        radarChart = new Chart(radarCtx, {
            type: 'radar',
            data: {
                labels: <?= json_encode(array_column($criteria, 'name'), JSON_THROW_ON_ERROR) ?>,
                datasets: [{ data: computeRadarData(), backgroundColor: LIME_BG, borderColor: LIME, pointBackgroundColor: GREEN, pointRadius: 3, borderWidth: 2 }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { r: { beginAtZero: true, max: 10, ticks: { display: false }, grid: { color: 'rgba(0,0,0,.08)' }, pointLabels: { font: { size: 9 } } } }
            }
        });
    }

    // ── Auto-save criterion grades (debounce 900ms) ───────────────
    const gradeStatus = document.getElementById('grade-save-status');
    let saveTimer = null;

    window.scheduleGradeSave = function() {
        clearTimeout(saveTimer);
        if (gradeStatus) { gradeStatus.textContent = '…'; gradeStatus.style.color = 'var(--text-muted)'; }
        if (radarChart) { radarChart.data.datasets[0].data = computeRadarData(); radarChart.update('none'); }
        saveTimer = setTimeout(flushGradeSave, 900);
    };

    async function flushGradeSave() {
        const body = new URLSearchParams({ _csrf: CSRF_TOKEN });
        document.querySelectorAll('.criterion-input').forEach(input => {
            body.append('criterion_grade[' + input.dataset.criterionId + ']', input.value);
        });
        const grade   = document.getElementById('global_grade_input')?.value   ?? '';
        const comment = document.getElementById('global_comment_input')?.value ?? '';
        body.append('global_grade', grade);
        body.append('global_comment', comment);
        try {
            const r    = await fetch('/api/corrections/' + CORRECTION_ID + '/grades', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            });
            const data = await r.json();
            if (gradeStatus) {
                gradeStatus.textContent = data.ok ? '✓ Sauvegardé' : '⚠ Erreur';
                gradeStatus.style.color = data.ok ? '#82ab5b' : 'red';
                if (data.ok) setTimeout(() => { if (gradeStatus) gradeStatus.textContent = ''; }, 2000);
            }
        } catch {
            if (gradeStatus) { gradeStatus.textContent = '⚠ Réseau'; gradeStatus.style.color = 'red'; }
        }
    }

    document.querySelectorAll('.criterion-input').forEach(input => {
        input.addEventListener('change', scheduleGradeSave);
        input.addEventListener('input',  scheduleGradeSave);
    });
    document.getElementById('global_grade_input')?.addEventListener('change', scheduleGradeSave);
    document.getElementById('global_comment_input')?.addEventListener('input', scheduleGradeSave);

    // ── Publish button (still collects grades + triggers save) ────
    document.getElementById('publish-btn')?.addEventListener('click', function() {
        clearTimeout(saveTimer);
        const form    = this.closest('form');
        const grade   = document.getElementById('global_grade_input')?.value ?? '';
        const comment = document.getElementById('global_comment_input')?.value ?? '';
        document.getElementById('pub_global_grade').value   = grade;
        document.getElementById('pub_global_comment').value = comment;
        form.querySelectorAll('.crit-hidden').forEach(el => el.remove());
        document.querySelectorAll('.criterion-input').forEach(input => {
            const h = document.createElement('input');
            h.type  = 'hidden';
            h.name  = 'criterion_grade[' + input.dataset.criterionId + ']';
            h.value = input.value;
            h.classList.add('crit-hidden');
            form.appendChild(h);
        });
    });

    // ── Save transcription / synthesis ───────────────────────────
    async function saveField(fieldName, value, btnEl, statusEl) {
        btnEl.disabled = true; btnEl.textContent = 'Sauvegarde…';
        try {
            const resp = await fetch('/api/corrections/' + CORRECTION_ID + '/transcription', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ _csrf: CSRF_TOKEN, [fieldName]: value }).toString()
            });
            statusEl.textContent = resp.ok ? '✓ Sauvegardé' : 'Erreur.';
            if (resp.ok) setTimeout(() => statusEl.textContent = '', 2000);
        } catch { statusEl.textContent = 'Erreur réseau.'; }
        finally { btnEl.disabled = false; btnEl.textContent = 'Sauvegarder'; }
    }
    document.getElementById('save-transcription-btn')?.addEventListener('click', function() {
        saveField('transcription', document.getElementById('transcription-input').value, this, document.getElementById('transcription-save-status'));
    });
    document.getElementById('save-synthesis-btn')?.addEventListener('click', function() {
        saveField('synthesis', document.getElementById('synthesis-input').value, this, document.getElementById('synthesis-save-status'));
    });

    // ── Folios ────────────────────────────────────────────────────
    const attachedList = document.getElementById('attached-folios-list');
    const folioPanel   = document.getElementById('folio-panel');
    const panelTitle   = document.getElementById('folio-panel-title');
    const panelBody    = document.getElementById('folio-panel-body');
    const panelClose   = document.getElementById('folio-panel-close');
    const suggestBtn   = document.getElementById('suggest-folios-btn');
    const browseBtn    = document.getElementById('browse-folios-btn');

    function esc(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // Current set of attached folio IDs (synced on each render)
    let attachedIds = new Set(
        [...document.querySelectorAll('.folio-attached-row')].map(el => el.dataset.folioId)
    );

    function renderAttachedFolios(folios) {
        attachedIds = new Set(folios.map(f => f.id));
        if (!folios.length) {
            attachedList.innerHTML = '<p class="text-muted text-sm" id="no-folios-msg">Aucune fiche attachée. Cliquez sur "Suggestions" ou "+ Parcourir".</p>';
        } else {
            attachedList.innerHTML = folios.map(f => `
                <div class="folio-attached-row" data-folio-id="${f.id}"
                     style="display:flex;align-items:center;justify-content:space-between;padding:.35rem 0;border-bottom:1px solid var(--border)">
                    <a href="/folios/${f.id}" target="_blank" style="font-size:.875rem;color:var(--primary)">
                        ${f.code ? `<span class="badge badge-purple" style="font-size:.68rem;margin-right:.3rem">${esc(f.code)}</span>` : ''}
                        ${esc(f.title)}
                    </a>
                    <button class="btn btn-ghost btn-sm detach-folio-btn" data-folio-id="${f.id}"
                            title="Retirer cette fiche" style="color:var(--text-muted);font-size:.75rem">✕</button>
                </div>
            `).join('');
        }
        attachedList.querySelectorAll('.detach-folio-btn').forEach(b => b.addEventListener('click', detachFolio));
        // Refresh attach buttons inside open panel
        panelBody.querySelectorAll('.folio-attach-btn').forEach(btn => {
            const fid = btn.dataset.folioId;
            const isNow = attachedIds.has(fid);
            btn.textContent = isNow ? '✓ Attachée' : '+ Attacher';
            btn.disabled    = isNow;
            btn.style.opacity = isNow ? '.5' : '1';
        });
    }

    async function detachFolio(e) {
        const folioId = e.currentTarget.dataset.folioId;
        e.currentTarget.disabled = true;
        try {
            const r    = await fetch('/api/corrections/' + CORRECTION_ID + '/folios/detach', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ _csrf: CSRF_TOKEN, folio_id: folioId })
            });
            const data = await r.json();
            if (data.ok) renderAttachedFolios(data.folios);
        } catch (err) { console.error('detach error', err); e.currentTarget.disabled = false; }
    }
    document.querySelectorAll('.detach-folio-btn').forEach(b => b.addEventListener('click', detachFolio));

    async function attachFolio(folioId, btn) {
        btn.disabled = true; btn.textContent = '…';
        try {
            const r    = await fetch('/api/corrections/' + CORRECTION_ID + '/folios/attach', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ _csrf: CSRF_TOKEN, folio_id: folioId })
            });
            const data = await r.json();
            if (data.ok) renderAttachedFolios(data.folios);
            else { btn.disabled = false; btn.textContent = '+ Attacher'; }
        } catch { btn.disabled = false; btn.textContent = '+ Attacher'; }
    }

    function renderFolioRows(folios, extraCol) {
        // extraCol: function(f) → HTML string for the right column
        if (!folios.length) {
            panelBody.innerHTML = '<p class="text-muted text-sm">Aucune fiche trouvée.</p>';
            return;
        }
        panelBody.innerHTML = folios.map(f => {
            const isAttached = attachedIds.has(f.id);
            return `<div style="display:flex;align-items:center;justify-content:space-between;padding:.35rem 0;border-bottom:1px solid var(--border)" data-folio-id="${f.id}">
                <div>
                    <a href="/folios/${f.id}" target="_blank" style="font-size:.875rem;color:var(--primary)">
                        ${f.code ? `<span class="badge badge-purple" style="font-size:.68rem;margin-right:.3rem">${esc(f.code)}</span>` : ''}
                        ${esc(f.title)}
                    </a>
                    ${extraCol ? extraCol(f) : ''}
                </div>
                <button class="btn btn-primary btn-sm folio-attach-btn" data-folio-id="${f.id}"
                        ${isAttached ? 'disabled style="opacity:.5"' : ''}>
                    ${isAttached ? '✓ Attachée' : '+ Attacher'}
                </button>
            </div>`;
        }).join('');
        panelBody.querySelectorAll('.folio-attach-btn:not([disabled])').forEach(btn => {
            btn.addEventListener('click', () => attachFolio(btn.dataset.folioId, btn));
        });
    }

    // Close panel
    panelClose?.addEventListener('click', () => { folioPanel.style.display = 'none'; });

    // ── Suggest button ────────────────────────────────────────────
    suggestBtn?.addEventListener('click', async function() {
        folioPanel.style.display = 'block';
        panelTitle.textContent   = 'Suggestions basées sur la transcription';
        panelBody.innerHTML      = '<p class="text-muted text-sm">Analyse en cours…</p>';
        suggestBtn.disabled = true;
        try {
            const r    = await fetch('/api/corrections/' + CORRECTION_ID + '/folios/suggest', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ _csrf: CSRF_TOKEN })
            });
            if (!r.ok) throw new Error('HTTP ' + r.status);
            const data = await r.json();
            const suggestions = data.suggestions ?? [];
            if (!suggestions.length) {
                panelBody.innerHTML = '<p class="text-muted text-sm">Aucune fiche ne correspond aux mots-clés détectés dans la transcription. Utilisez "+ Parcourir" pour choisir manuellement.</p>';
            } else {
                renderFolioRows(suggestions, f => `<span class="text-muted text-xs" style="margin-left:.4rem">${f.hits} mot${f.hits>1?'s':''} détecté${f.hits>1?'s':''}</span>`);
            }
        } catch(err) {
            panelBody.innerHTML = '<p class="text-muted text-sm" style="color:red">Erreur lors de la suggestion (' + esc(err.message) + '). <a href="javascript:void(0)" id="retry-suggest">Réessayer</a></p>';
            document.getElementById('retry-suggest')?.addEventListener('click', () => suggestBtn.click());
        } finally { suggestBtn.disabled = false; }
    });

    // ── Browse all folios button ──────────────────────────────────
    browseBtn?.addEventListener('click', async function() {
        folioPanel.style.display = 'block';
        panelTitle.textContent   = 'Toutes les fiches disponibles';
        panelBody.innerHTML      = '<p class="text-muted text-sm">Chargement…</p>';
        browseBtn.disabled = true;
        try {
            const r    = await fetch('/api/corrections/' + CORRECTION_ID + '/folios/all', {
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN }
            });
            if (!r.ok) throw new Error('HTTP ' + r.status);
            const data = await r.json();
            renderFolioRows(data.folios ?? [], null);
        } catch(err) {
            panelBody.innerHTML = '<p class="text-muted text-sm" style="color:red">Erreur (' + esc(err.message) + ')</p>';
        } finally { browseBtn.disabled = false; }
    });

})();
</script>

<?php require __DIR__ . '/../layout/foot.php'; ?>
