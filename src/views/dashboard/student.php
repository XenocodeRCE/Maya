<?php
/**
 * Per-student longitudinal progress view.
 * Vars: $studentInfo, $progressions, $chartLabels, $chartGrades, $chartMaxPts, $criteriaDatasets
 */
$competencyLabels = [
    'not_acquired' => 'Non acquis',
    'in_progress'  => 'En cours',
    'acquired'     => 'Acquis',
    'exceeds'      => 'Dépassé',
];

// ── Computed stats ────────────────────────────────────────────────────────────
$avatarNum   = (abs(crc32($studentInfo['id'])) % 5) + 1;
$validGrades = array_values(array_filter(array_column($progressions, 'global_grade'), fn($g) => $g !== null));
$avgGrade    = $validGrades ? round(array_sum($validGrades) / count($validGrades), 1) : null;
$lastCorr    = !empty($progressions) ? end($progressions)   : null;
$firstCorr   = !empty($progressions) ? reset($progressions) : null;
$gMax        = $lastCorr ? (int)$lastCorr['global_max_points'] : 20;

// Trend: compare last grade vs previous
$trend = null; $trendLabel = '—'; $diff = null;
if (count($validGrades) >= 2) {
    $vg   = $validGrades;
    $last = end($vg);
    $prev = prev($vg);
    $diff = round($last - $prev, 1);
    if ($last > $prev)     { $trend = 'up';   $trendLabel = '↑'; }
    elseif ($last < $prev) { $trend = 'down'; $trendLabel = '↓'; }
    else                   { $trend = 'flat'; $trendLabel = '→'; }
}

$trendColor  = match($trend) { 'up' => 'var(--success)', 'down' => 'var(--danger)', default => 'var(--text-muted)' };
$trendIconBg = match($trend) { 'up' => 'var(--success-light)', 'down' => 'var(--danger-light)', default => 'var(--primary-light)' };
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

    <!-- ── Hero header ──────────────────────────────────────────────────── -->
    <div class="card" style="margin-bottom:1.5rem;overflow:hidden">
        <div style="background:var(--primary);padding:1.5rem 1.75rem;position:relative;overflow:hidden">
            <div style="position:absolute;inset:0;background-image:url('https://www.transparenttextures.com/patterns/cartographer.png');opacity:.15;pointer-events:none"></div>
            <div style="display:flex;align-items:center;gap:1.25rem;position:relative;flex-wrap:wrap">
                <img src="/assets/img/student-<?= $avatarNum ?>.png" alt=""
                     style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,.3);flex-shrink:0">
                <div style="flex:1;min-width:160px">
                    <h1 style="font-size:1.45rem;font-weight:900;color:#fff;margin:0 0 .3rem">
                        <?= htmlspecialchars($studentInfo['display_name']) ?>
                    </h1>
                    <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap">
                        <?php if ($studentInfo['groups']): foreach ($studentInfo['groups'] as $g): ?>
                            <a href="/groups/<?= htmlspecialchars($g['id']) ?>"
                               style="background:rgba(255,255,255,.18);color:#fff;padding:.15rem .65rem;border-radius:99px;font-size:.78rem;font-weight:600;text-decoration:none;border:1px solid rgba(255,255,255,.25)">
                                <?= htmlspecialchars($g['name']) ?>
                            </a>
                        <?php endforeach; endif; ?>
                        <span style="color:rgba(255,255,255,.65);font-size:.82rem">
                            <?= (int)$studentInfo['published_corrections'] ?> correction(s) publiée(s)
                        </span>
                    </div>
                </div>
                <a href="/dashboard" class="btn btn-sm"
                   style="background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.3);flex-shrink:0;white-space:nowrap">
                    ← Tableau de bord
                </a>
            </div>
        </div>
    </div>

    <?php if (empty($progressions)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📊</div>
            <p>Aucune correction publiée pour cet élève.</p>
            <a href="/dashboard" class="btn btn-secondary">Retour au tableau de bord</a>
        </div>
    <?php else: ?>

    <!-- ── KPI row ───────────────────────────────────────────────────────── -->
    <div class="student-kpi-grid" style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.5rem">

        <!-- Corrections count -->
        <div class="kpi-card">
            <div class="kpi-card-top">
                <div class="stat-label">Corrections</div>
                <div class="kpi-icon">
                    <img src="/assets/img/corrections.png" alt="" style="width:20px;height:20px;object-fit:contain;display:block">
                </div>
            </div>
            <div class="stat-value"><?= count($progressions) ?></div>
            <div class="kpi-sub">évaluations publiées</div>
        </div>

        <!-- Moyenne -->
        <div class="kpi-card">
            <div class="kpi-card-top">
                <div class="stat-label">Moyenne</div>
                <div class="kpi-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
                    </svg>
                </div>
            </div>
            <?php if ($avgGrade !== null): ?>
                <div class="stat-value"><?= $avgGrade ?><span style="font-size:.9rem;font-weight:400;color:var(--text-muted)"> / <?= $gMax ?></span></div>
            <?php else: ?>
                <div class="stat-value" style="font-size:1.5rem;color:var(--text-muted)">—</div>
            <?php endif; ?>
            <div class="kpi-sub">sur l'ensemble des devoirs</div>
        </div>

        <!-- Dernière note -->
        <div class="kpi-card">
            <div class="kpi-card-top">
                <div class="stat-label">Dernière note</div>
                <div class="kpi-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                </div>
            </div>
            <?php if ($lastCorr && $lastCorr['global_grade'] !== null): ?>
                <div class="stat-value"><?= htmlspecialchars((string)$lastCorr['global_grade']) ?><span style="font-size:.9rem;font-weight:400;color:var(--text-muted)"> / <?= $gMax ?></span></div>
                <div class="kpi-sub" title="<?= htmlspecialchars($lastCorr['assignment_title']) ?>"><?= htmlspecialchars(mb_substr($lastCorr['assignment_title'], 0, 26)) ?></div>
            <?php elseif ($lastCorr && $lastCorr['global_competency_level']): ?>
                <div style="margin:.35rem 0"><span class="badge badge-blue"><?= htmlspecialchars($competencyLabels[$lastCorr['global_competency_level']] ?? $lastCorr['global_competency_level']) ?></span></div>
                <div class="kpi-sub"><?= htmlspecialchars(mb_substr($lastCorr['assignment_title'], 0, 26)) ?></div>
            <?php else: ?>
                <div class="stat-value" style="font-size:1.5rem;color:var(--text-muted)">—</div>
            <?php endif; ?>
        </div>

        <!-- Tendance -->
        <div class="kpi-card <?= $trend === 'down' ? 'kpi-card-alert' : '' ?>">
            <div class="kpi-card-top">
                <div class="stat-label">Tendance</div>
                <div class="kpi-icon" style="background:<?= $trendIconBg ?>">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="<?= $trendColor ?>" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <?php if ($trend === 'up'): ?>
                            <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>
                        <?php elseif ($trend === 'down'): ?>
                            <polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/><polyline points="17 18 23 18 23 12"/>
                        <?php else: ?>
                            <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                        <?php endif; ?>
                    </svg>
                </div>
            </div>
            <div class="stat-value" style="color:<?= $trendColor ?>;font-size:2.2rem;line-height:1"><?= $trendLabel ?></div>
            <?php if ($diff !== null): ?>
                <div class="kpi-sub"><?= ($diff > 0 ? '+' : '') . $diff ?> pts vs correction précédente</div>
            <?php else: ?>
                <div class="kpi-sub">pas encore assez de données</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Charts ────────────────────────────────────────────────────────── -->

    <?php if ($isMixed): ?>
    <!-- Mixed mode: two separate chart rows -->
    <div style="display:grid;grid-template-columns:<?= !empty($criteriaDatasets) ? '3fr 2fr' : '1fr' ?>;gap:1.25rem;margin-bottom:1rem;min-width:0" class="student-charts-grid">
        <!-- Numeric progression -->
        <div class="card" style="min-width:0;overflow:hidden">
            <div class="card-header">
                <span class="card-title">📈 Notes chiffrées</span>
                <?php if ($avgGrade !== null): ?><span class="badge badge-green">Moy. <?= $avgGrade ?> / <?= $gMax ?></span><?php endif; ?>
            </div>
            <div class="card-body" style="padding-top:.75rem;min-width:0">
                <div style="position:relative;height:180px;width:100%;min-width:0"><canvas id="globalChart"></canvas></div>
            </div>
        </div>
        <?php if (!empty($criteriaDatasets)): ?>
        <div class="card" style="min-width:0;overflow:hidden">
            <div class="card-header"><span class="card-title">🎯 Critères (notes)</span></div>
            <div class="card-body" style="padding-top:.75rem;min-width:0">
                <div style="position:relative;height:180px;width:100%;min-width:0"><canvas id="criteriaChart"></canvas></div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <div style="display:grid;grid-template-columns:<?= !empty($criteriaDatasetsCom) ? '3fr 2fr' : '1fr' ?>;gap:1.25rem;margin-bottom:1.5rem;min-width:0" class="student-charts-grid">
        <!-- Competency progression -->
        <div class="card" style="min-width:0;overflow:hidden">
            <div class="card-header"><span class="card-title">🏅 Évaluations par compétences</span></div>
            <div class="card-body" style="padding-top:.75rem;min-width:0">
                <div style="position:relative;height:180px;width:100%;min-width:0"><canvas id="compChart"></canvas></div>
            </div>
        </div>
        <?php if (!empty($criteriaDatasetsCom)): ?>
        <div class="card" style="min-width:0;overflow:hidden">
            <div class="card-header"><span class="card-title">🎯 Critères (compétences)</span></div>
            <div class="card-body" style="padding-top:.75rem;min-width:0">
                <div style="position:relative;height:180px;width:100%;min-width:0"><canvas id="criteriaChartCom"></canvas></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php else: ?>
    <!-- Single mode: original layout -->
    <div class="student-charts-grid" style="display:grid;grid-template-columns:<?= !empty($criteriaDatasets) ? '3fr 2fr' : '1fr' ?>;gap:1.25rem;margin-bottom:1.5rem;min-width:0">
        <div class="card" style="min-width:0;overflow:hidden">
            <div class="card-header">
                <span class="card-title"><?= $hasCompetency && !$hasNumeric ? '🏅 Évaluations par compétences' : '📈 Progression globale' ?></span>
                <?php if ($avgGrade !== null): ?><span class="badge badge-green">Moy. <?= $avgGrade ?> / <?= $gMax ?></span><?php endif; ?>
            </div>
            <div class="card-body" style="padding-top:.75rem;min-width:0">
                <div style="position:relative;height:200px;width:100%;min-width:0"><canvas id="globalChart"></canvas></div>
            </div>
        </div>
        <?php if (!empty($criteriaDatasets)): ?>
        <div class="card" style="min-width:0;overflow:hidden">
            <div class="card-header"><span class="card-title">🎯 Par critère</span></div>
            <div class="card-body" style="padding-top:.75rem;min-width:0">
                <div style="position:relative;height:200px;width:100%;min-width:0"><canvas id="criteriaChart"></canvas></div>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ── Corrections table ─────────────────────────────────────────────── -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">📋 Détail des corrections</span>
            <span class="badge badge-gray"><?= count($progressions) ?></span>
        </div>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Évaluation</th>
                        <th class="col-hide-mobile">Date</th>
                        <th>Note</th>
                        <th class="col-hide-mobile">Critères</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (array_reverse($progressions) as $corr):
                    $grade  = $corr['global_grade'];
                    $maxPts = (int)$corr['global_max_points'];
                    $pct    = ($grade !== null && $maxPts > 0) ? round((float)$grade / $maxPts * 100) : null;
                    $barClr = $pct === null ? null : ($pct >= 70 ? 'var(--success)' : ($pct >= 50 ? 'var(--warning)' : 'var(--danger)'));
                ?>
                    <tr>
                        <td style="font-weight:600"><?= htmlspecialchars($corr['assignment_title']) ?></td>
                        <td class="text-muted text-sm col-hide-mobile"><?= htmlspecialchars(substr($corr['published_at'], 0, 10)) ?></td>
                        <td style="min-width:100px">
                            <?php if ($corr['global_evaluation_mode'] === 'competency'): ?>
                                <?php if ($corr['global_competency_level']): ?>
                                    <span class="badge badge-blue"><?= htmlspecialchars($competencyLabels[$corr['global_competency_level']] ?? $corr['global_competency_level']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted text-sm">—</span>
                                <?php endif; ?>
                            <?php elseif ($grade !== null): ?>
                                <div style="display:flex;align-items:center;gap:.4rem">
                                    <span style="font-weight:700;color:<?= $barClr ?>"><?= htmlspecialchars((string)$grade) ?></span>
                                    <span class="text-muted text-xs">/ <?= $maxPts ?></span>
                                </div>
                                <div style="background:var(--border);border-radius:3px;height:4px;margin-top:.2rem;max-width:72px">
                                    <div style="background:<?= $barClr ?>;height:4px;border-radius:3px;width:<?= $pct ?>%"></div>
                                </div>
                            <?php else: ?>
                                <span class="text-muted text-sm">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-hide-mobile">
                            <div style="display:flex;flex-wrap:wrap;gap:.3rem">
                            <?php foreach ($corr['criteria'] as $cr):
                                if ($cr['grade'] !== null):
                                    $cp  = ($cr['max_points'] > 0) ? round((float)$cr['grade'] / (float)$cr['max_points'] * 100) : null;
                                    $cbg = $cp === null ? 'var(--border)' : ($cp >= 70 ? 'var(--success-light)' : ($cp >= 50 ? 'var(--warning-light)' : 'var(--danger-light)'));
                                    $ctc = $cp === null ? 'var(--text-muted)' : ($cp >= 70 ? 'var(--success-dark)' : ($cp >= 50 ? 'var(--warning-dark)' : 'var(--danger)'));
                            ?>
                                <span title="<?= htmlspecialchars($cr['name']) ?>"
                                      style="padding:.1rem .45rem;border-radius:6px;font-size:.72rem;font-weight:600;background:<?= $cbg ?>;color:<?= $ctc ?>">
                                    <?= htmlspecialchars(mb_substr($cr['name'], 0, 10)) ?> <?= htmlspecialchars((string)$cr['grade']) ?>
                                </span>
                            <?php elseif ($cr['competency_level']): ?>
                                <span class="badge badge-gray" title="<?= htmlspecialchars($cr['name']) ?>" style="font-size:.7rem">
                                    <?= htmlspecialchars(mb_substr($cr['name'], 0, 9)) ?> · <?= htmlspecialchars($competencyLabels[$cr['competency_level']] ?? $cr['competency_level']) ?>
                                </span>
                            <?php endif; endforeach; ?>
                            </div>
                        </td>
                        <td><a href="/corrections/<?= htmlspecialchars($corr['id']) ?>" class="btn btn-secondary btn-sm">Ouvrir</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php endif; ?>
</div>

<style>
@media (max-width: 768px) {
    .student-kpi-grid    { grid-template-columns: 1fr 1fr !important; }
    .student-charts-grid { grid-template-columns: 1fr !important; }
}
@media (max-width: 480px) {
    .student-kpi-grid { grid-template-columns: 1fr 1fr !important; }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
(function(){
    const PRIMARY   = '#385039';
    const CTA       = '#82ab5b';
    const CTA_LIGHT = '#9cb97f';
    const BORDER    = '#e6e6ec';
    const MUTED     = '#5a6b52';
    const palette   = [PRIMARY, CTA, CTA_LIGHT, '#4a85a8', '#b8842a', '#b85c52', '#caddb8'];

    const labels           = <?= json_encode(array_values($chartLabels)) ?>;
    const grades           = <?= json_encode(array_values($chartGrades)) ?>;
    const gradesComp       = <?= json_encode(array_values($chartGradesComp)) ?>;
    const maxPts           = <?= json_encode(array_values($chartMaxPts)) ?>;
    const isMixed          = <?= json_encode($isMixed) ?>;
    const hasCompetency    = <?= json_encode($hasCompetency) ?>;
    const compLabels       = ['Non acquis', 'En cours', 'Acquis', 'Dépassé'];

    const tooltipDefaults = {
        backgroundColor: '#fff', titleColor: PRIMARY,
        bodyColor: '#1c2719', borderColor: BORDER, borderWidth: 1, padding: 10,
    };

    function lineDataset(data, isComp) {
        return {
            label: isComp ? 'Compétence' : 'Note globale',
            data,
            borderColor: PRIMARY,
            backgroundColor: (ctx) => {
                const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 200);
                g.addColorStop(0, 'rgba(130,171,91,.30)');
                g.addColorStop(1, 'rgba(130,171,91,.02)');
                return g;
            },
            tension: .35, fill: true, spanGaps: true,
            pointBackgroundColor: CTA, pointBorderColor: '#fff',
            pointBorderWidth: 2, pointRadius: 5, pointHoverRadius: 7, borderWidth: 2.5,
        };
    }

    function numericYScale() {
        return { beginAtZero: true, grid: { color: BORDER }, ticks: { color: MUTED, font: { size: 11 } } };
    }
    function compYScale() {
        return { min: 0, max: 3, beginAtZero: true, grid: { color: BORDER },
            ticks: { color: MUTED, font: { size: 11 }, stepSize: 1, callback: v => compLabels[v] ?? v } };
    }
    function xScale() {
        return { grid: { display: false }, ticks: { color: MUTED, font: { size: 11 }, maxRotation: 30 } };
    }

    // ── Global chart (numeric OR pure-competency) ─────────────────────────
    const isGlobalComp = hasCompetency && !isMixed; // pure competency mode
    const globalCtx = document.getElementById('globalChart');
    if (globalCtx && labels.length) {
        new Chart(globalCtx, {
            type: 'line',
            data: { labels, datasets: [lineDataset(grades, isGlobalComp)] },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { ...tooltipDefaults, callbacks: {
                        label: (ctx) => {
                            if (isGlobalComp) return ' ' + (compLabels[ctx.parsed.y] ?? ctx.parsed.y);
                            const mp = maxPts[ctx.dataIndex];
                            return mp ? ` ${ctx.parsed.y} / ${mp}` : ` ${ctx.parsed.y}`;
                        }
                    }}
                },
                scales: { y: isGlobalComp ? compYScale() : numericYScale(), x: xScale() }
            }
        });
    }

    // ── Global competency chart (mixed mode only) ─────────────────────────
    const compCtx = document.getElementById('compChart');
    if (compCtx && labels.length) {
        new Chart(compCtx, {
            type: 'line',
            data: { labels, datasets: [lineDataset(gradesComp, true)] },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { ...tooltipDefaults, callbacks: {
                        label: (ctx) => ' ' + (compLabels[ctx.parsed.y] ?? ctx.parsed.y)
                    }}
                },
                scales: { y: compYScale(), x: xScale() }
            }
        });
    }

    // ── Per-criterion chart (numeric) ─────────────────────────────────────
    function renderCriteriaChart(canvasId, datasets, isComp) {
        const ctx = document.getElementById(canvasId);
        if (!ctx || !datasets.length) return;
        new Chart(ctx, {
            type: 'line',
            data: {
                labels,
                datasets: datasets.map((ds, i) => ({
                    label: ds.label, data: ds.data,
                    borderColor: ds.color || palette[i % palette.length],
                    backgroundColor: 'transparent', tension: .35, spanGaps: true,
                    pointBackgroundColor: ds.color || palette[i % palette.length],
                    pointBorderColor: '#fff', pointBorderWidth: 1.5,
                    pointRadius: 4, pointHoverRadius: 6, borderWidth: 2,
                }))
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: {
                        font: { size: 11 }, usePointStyle: true, pointStyleWidth: 8, color: MUTED, boxHeight: 8
                    }},
                    tooltip: { ...tooltipDefaults,
                        ...(isComp ? { callbacks: { label: (ctx) => ' ' + (compLabels[ctx.parsed.y] ?? ctx.parsed.y) } } : {})
                    }
                },
                scales: { y: isComp ? compYScale() : numericYScale(), x: xScale() }
            }
        });
    }

    renderCriteriaChart('criteriaChart',    <?= json_encode($criteriaDatasets) ?>,    hasCompetency && !isMixed);
    renderCriteriaChart('criteriaChartCom', <?= json_encode($criteriaDatasetsCom ?? []) ?>, true);
})();
</script>

<?php require __DIR__ . '/../layout/foot.php'; ?>
