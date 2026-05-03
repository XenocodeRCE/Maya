<?php
$pageTitle = htmlspecialchars($assignment['title']) . ' — ' . APP_NAME;
$bodyClass = 'app-page';

$badgesMap = [
    'draft'      => ['gray',   'Brouillon'],
    'recording'  => ['yellow', 'Enregistrement'],
    'processing' => ['blue',   'Traitement IA'],
    'published'  => ['green',  'Publié'],
    'absent'     => ['gray',   'Absent'],
];
$competencyLabels = [
    'not_acquired' => 'Non acquis',
    'in_progress'  => 'En cours',
    'acquired'     => 'Acquis',
    'exceeds'      => 'Dépassé',
];

// KPI computations
$totalCorrections    = count($corrections);
$publishedCount      = count(array_filter($corrections, fn($c) => $c['status'] === 'published'));
$pendingFeedback     = count(array_filter($corrections, fn($c) => $c['student_comment'] && !$c['teacher_read_comment']));
$missingCount        = count($studentsWithoutCorrection ?? []);
$completionPct       = $totalCorrections > 0 ? round($publishedCount / $totalCorrections * 100) : 0;
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

    <!-- ── Hero header ──────────────────────────────────────────────────── -->
    <div class="card" style="margin-bottom:1.5rem;overflow:hidden">
        <div style="background:var(--primary);padding:1.5rem 1.75rem;position:relative;overflow:hidden">
            <div style="position:absolute;inset:0;background-image:url('https://www.transparenttextures.com/patterns/cartographer.png');opacity:.15;pointer-events:none"></div>
            <div style="display:flex;align-items:center;gap:1.25rem;position:relative;flex-wrap:wrap">
                <div style="flex:1;min-width:160px">
                    <h1 style="font-size:1.35rem;font-weight:900;color:#fff;margin:0 0 .3rem;line-height:1.2">
                        <?= htmlspecialchars($assignment['title']) ?>
                    </h1>
                    <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap">
                        <?php if (!empty($assignmentGroups)): foreach ($assignmentGroups as $ag): ?>
                            <a href="/groups/<?= htmlspecialchars($ag['id']) ?>"
                               style="background:rgba(255,255,255,.18);color:#fff;padding:.15rem .65rem;border-radius:99px;font-size:.78rem;font-weight:600;text-decoration:none;border:1px solid rgba(255,255,255,.25)">
                                <?= htmlspecialchars($ag['name']) ?>
                            </a>
                        <?php endforeach; endif; ?>
                        <span style="color:rgba(255,255,255,.65);font-size:.82rem">
                            <?= $totalCorrections ?> correction<?= $totalCorrections !== 1 ? 's' : '' ?>
                        </span>
                    </div>
                </div>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap;flex-shrink:0">
                    <?php if (!empty($corrections)): ?>
                        <a href="/assignments/<?= htmlspecialchars($assignment['id']) ?>/qr-print"
                           target="_blank" class="btn btn-sm"
                           style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.3)">
                            🖨 QR codes
                        </a>
                    <?php endif; ?>
                    <a href="/assignments/<?= htmlspecialchars($assignment['id']) ?>/edit"
                       class="btn btn-sm"
                       style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.3)">
                        ✏️ Modifier
                    </a>
                    <a href="/assignments" class="btn btn-sm"
                       style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.3)">
                        ← Devoirs
                    </a>
                    <form method="POST" action="/assignments/<?= htmlspecialchars($assignment['id']) ?>/archive"
                          onsubmit="return confirm('Archiver ce devoir ?')">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn btn-sm"
                                style="background:rgba(255,255,255,.08);color:rgba(255,255,255,.65);border-color:rgba(255,255,255,.2)">
                            Archiver
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <!-- ── KPI row ───────────────────────────────────────────────────────── -->
    <?php if ($totalCorrections > 0): ?>
    <div class="assignments-show-kpi" style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.5rem">

        <!-- Corrections -->
        <div class="kpi-card">
            <div class="kpi-card-top">
                <div class="stat-label">Corrections</div>
                <div class="kpi-icon">
                    <img src="/assets/img/corrections.png" alt="" style="width:20px;height:20px;object-fit:contain;display:block">
                </div>
            </div>
            <div class="stat-value"><?= $totalCorrections ?></div>
            <div class="kpi-sub">enregistrées</div>
        </div>

        <!-- Publiées -->
        <div class="kpi-card">
            <div class="kpi-card-top">
                <div class="stat-label">Publiées</div>
                <div class="kpi-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"/>
                    </svg>
                </div>
            </div>
            <div class="stat-value"><?= $publishedCount ?></div>
            <div class="kpi-sub">
                <div style="background:var(--border);border-radius:3px;height:4px;margin-top:.35rem;max-width:60px">
                    <div style="background:<?= $completionPct === 100 ? 'var(--success)' : ($completionPct > 0 ? 'var(--warning)' : 'var(--border)') ?>;height:4px;border-radius:3px;width:<?= $completionPct ?>%"></div>
                </div>
                <span style="margin-top:.2rem;display:block"><?= $completionPct ?>% complété</span>
            </div>
        </div>

        <!-- Réponses élèves -->
        <div class="kpi-card <?= $pendingFeedback > 0 ? 'kpi-card-alert' : '' ?>">
            <div class="kpi-card-top">
                <div class="stat-label">Réponses élèves</div>
                <div class="kpi-icon kpi-icon-chat">
                    <?php if ($pendingFeedback > 0): ?><span class="kpi-dot"></span><?php endif; ?>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                </div>
            </div>
            <div class="stat-value <?= $pendingFeedback > 0 ? '' : '' ?>" style="<?= $pendingFeedback > 0 ? 'color:var(--warning)' : '' ?>"><?= $pendingFeedback ?></div>
            <div class="kpi-sub"><?= $pendingFeedback > 0 ? 'non lue(s)' : 'aucune en attente' ?></div>
        </div>

        <!-- Sans correction -->
        <div class="kpi-card <?= $missingCount > 0 ? 'kpi-card-alert' : '' ?>">
            <div class="kpi-card-top">
                <div class="stat-label">Sans correction</div>
                <div class="kpi-icon" style="<?= $missingCount > 0 ? 'background:var(--warning-light)' : '' ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="<?= $missingCount > 0 ? 'var(--warning)' : 'var(--primary)' ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                    </svg>
                </div>
            </div>
            <div class="stat-value" style="<?= $missingCount > 0 ? 'color:var(--warning)' : '' ?>"><?= $missingCount ?></div>
            <div class="kpi-sub"><?= $missingCount > 0 ? 'élève(s) restant(s)' : 'tous corrigés' ?></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Criteria badges ──────────────────────────────────────────────── -->
    <?php if (!empty($criteria)): ?>
        <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-bottom:1.25rem">
            <?php foreach ($criteria as $c): ?>
                <span class="badge badge-blue"
                      style="<?= $c['color'] ? 'background:' . htmlspecialchars($c['color']) . '22;color:' . htmlspecialchars($c['color']) . ';border:1px solid ' . htmlspecialchars($c['color']) . '44' : '' ?>">
                    <?= htmlspecialchars($c['name']) ?> / <?= htmlspecialchars((string)$c['max_points']) ?>
                </span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- ── Content: corrections + missing students ──────────────────────── -->
    <div class="layout-sidebar">

        <!-- Corrections list -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">📋 Corrections</span>
                <div style="display:flex;align-items:center;gap:.5rem">
                    <span class="badge badge-gray"><?= $totalCorrections ?></span>
                    <?php if (!empty($studentsWithoutCorrection)): ?>
                        <a href="/corrections/create?assignment_id=<?= htmlspecialchars($assignment['id']) ?>"
                           class="btn btn-primary btn-sm">+ Correction</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($corrections)): ?>
                <div class="empty-state" style="padding:2rem">
                    <div class="empty-state-icon">📝</div>
                    <p class="text-muted">Aucune correction pour ce devoir.</p>
                    <a href="/corrections/create?assignment_id=<?= htmlspecialchars($assignment['id']) ?>"
                       class="btn btn-primary" style="margin-top:.75rem">Commencer une correction</a>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Élève</th>
                                <th>Statut</th>
                                <th>Note</th>
                                <th class="col-hide-mobile">Réponse</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($corrections as $c):
                                [$bc, $bl] = $badgesMap[$c['status']] ?? ['gray', $c['status']];
                            ?>
                                <tr>
                                    <td style="font-weight:600"><?= htmlspecialchars($c['student_name']) ?></td>
                                    <td>
                                        <span class="badge badge-<?= $bc ?>"><?= htmlspecialchars($bl) ?></span>
                                    </td>
                                    <td class="text-sm">
                                        <?php
                                        if ($assignment['global_evaluation_mode'] === 'competency'):
                                            echo $c['global_competency_level']
                                                ? '<span class="badge badge-blue">' . htmlspecialchars($competencyLabels[$c['global_competency_level']] ?? $c['global_competency_level']) . '</span>'
                                                : '<span class="text-muted">—</span>';
                                        elseif ($c['global_grade'] !== null):
                                            $gPct = $assignment['global_max_points'] > 0
                                                ? round((float)$c['global_grade'] / (float)$assignment['global_max_points'] * 100) : null;
                                            $gClr = $gPct === null ? 'var(--text)' : ($gPct >= 70 ? 'var(--success)' : ($gPct >= 50 ? 'var(--warning)' : 'var(--danger)'));
                                            echo '<span style="font-weight:700;color:' . $gClr . '">' . htmlspecialchars((string)$c['global_grade']) . '</span>'
                                               . '<span class="text-muted text-xs"> / ' . htmlspecialchars((string)$assignment['global_max_points']) . '</span>';
                                        else:
                                            echo '<span class="text-muted">—</span>';
                                        endif;
                                        ?>
                                    </td>
                                    <td class="col-hide-mobile">
                                        <?php if ($c['student_comment'] && !$c['teacher_read_comment']): ?>
                                            <span class="badge badge-yellow">Nouveau ✉</span>
                                        <?php elseif ($c['student_comment']): ?>
                                            <span class="badge badge-gray">Lu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="/corrections/<?= htmlspecialchars($c['id']) ?>"
                                           class="btn btn-secondary btn-sm">Ouvrir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Students without correction -->
        <?php if (!empty($studentsWithoutCorrection)): ?>
            <div class="card">
                <div class="card-header">
                    <span class="card-title">👤 Sans correction</span>
                    <span class="badge badge-yellow"><?= count($studentsWithoutCorrection) ?></span>
                </div>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Élève</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($studentsWithoutCorrection as $s): ?>
                                <tr>
                                    <td style="font-weight:600"><?= htmlspecialchars($s['display_name']) ?></td>
                                    <td>
                                        <a href="/corrections/create?assignment_id=<?= htmlspecialchars($assignment['id']) ?>&student_id=<?= htmlspecialchars($s['id']) ?>"
                                           class="btn btn-primary btn-sm">+ Correction</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<style>
@media (max-width: 768px) {
    .assignments-show-kpi { grid-template-columns: 1fr 1fr !important; }
}
@media (max-width: 480px) {
    .assignments-show-kpi { grid-template-columns: 1fr 1fr !important; }
}
</style>

<?php require __DIR__ . '/../layout/foot.php'; ?>
