<?php
/**
 * Per-group longitudinal progress view.
 * Vars: $group, $assignmentStats, $studentSummary, $criteriaAverages, $criteriaCompMap,
 *       $gradeDistribution, $selectedAssignment, $selectedAssignmentId,
 *       $classChartLabels, $classChartAvgs, $classChartCounts, $groupKpi
 */
$competencyLabels = [
    'not_acquired' => 'Non acquis',
    'in_progress'  => 'En cours',
    'acquired'     => 'Acquis',
    'exceeds'      => 'Dépassé',
];
$competencyColors = [
    'not_acquired' => '#ef4444',
    'in_progress'  => '#f59e0b',
    'acquired'     => '#10b981',
    'exceeds'      => '#6366f1',
];
$competencyBadge = [
    'not_acquired' => 'badge-red',
    'in_progress'  => 'badge-yellow',
    'acquired'     => 'badge-green',
    'exceeds'      => 'badge-blue',
];
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

    <div class="page-header">
        <div>
            <h1><?= htmlspecialchars($group['name']) ?> — Suivi classe</h1>
            <p class="text-muted text-sm">
                <?= $groupKpi['total_students'] ?> élève(s) · <?= $groupKpi['num_assignments'] ?> évaluation(s) publiée(s)
            </p>
        </div>
        <div class="flex gap-2">
            <a href="/groups/<?= htmlspecialchars($group['id']) ?>" class="btn btn-secondary">← Classe</a>
            <a href="/bulletins/<?= htmlspecialchars($group['id']) ?>" class="btn btn-primary">📄 Bulletins</a>
        </div>
    </div>

    <!-- KPI cards row -->
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.5rem">
        <div class="card" style="text-align:center">
            <div class="card-body" style="padding:1rem">
                <div style="font-size:1.75rem;font-weight:700;color:var(--primary)"><?= $groupKpi['total_corrections'] ?></div>
                <div class="text-sm text-muted">Corrections publiées</div>
            </div>
        </div>
        <div class="card" style="text-align:center">
            <div class="card-body" style="padding:1rem">
                <div style="font-size:1.75rem;font-weight:700;color:<?= $groupKpi['global_avg'] === null ? 'var(--text-muted)' : '#10b981' ?>">
                    <?= $groupKpi['global_avg'] !== null ? $groupKpi['global_avg'] : '—' ?>
                </div>
                <div class="text-sm text-muted">Moyenne générale</div>
            </div>
        </div>
        <div class="card" style="text-align:center">
            <div class="card-body" style="padding:1rem">
                <div style="font-size:1.75rem;font-weight:700;color:#6366f1">
                    <?= $groupKpi['participating'] ?><span style="font-size:1rem;font-weight:400;color:var(--text-muted)"> / <?= $groupKpi['total_students'] ?></span>
                </div>
                <div class="text-sm text-muted">Élèves participants</div>
            </div>
        </div>
        <div class="card" style="text-align:center">
            <div class="card-body" style="padding:1rem">
                <div style="font-size:1.75rem;font-weight:700;color:#f59e0b"><?= $groupKpi['total_listens'] ?></div>
                <div class="text-sm text-muted">Écoutes cumulées</div>
            </div>
        </div>
    </div>

    <?php if (empty($assignmentStats)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📊</div>
            <p class="empty-state-text">Aucune correction publiée dans cette classe.</p>
        </div>
    <?php else: ?>

    <!-- Class progression chart — full width -->
    <div class="card" style="margin-bottom:1.5rem">
        <div class="card-header">
            <span class="card-title">📈 Progression de la classe</span>
            <span class="text-xs text-muted">Moyenne par évaluation · pointez pour voir le nombre de copies</span>
        </div>
        <div class="card-body">
            <canvas id="classChart" height="90"></canvas>
        </div>
    </div>

    <!-- Assignment detail: 2-col grid -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem">

        <!-- Grade distribution -->
        <div class="card">
            <div class="card-header" style="flex-wrap:wrap;gap:.5rem">
                <span class="card-title">Distribution des notes</span>
                <form method="GET" style="display:inline">
                    <select name="assignment" onchange="this.form.submit()"
                            style="padding:.25rem .5rem;border:1px solid var(--border);border-radius:6px;font-size:.875rem;max-width:200px">
                        <?php foreach ($assignmentStats as $as): ?>
                            <option value="<?= htmlspecialchars($as['id']) ?>"
                                    <?= $as['id'] === $selectedAssignmentId ? 'selected' : '' ?>>
                                <?= htmlspecialchars(mb_substr($as['title'], 0, 28)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="card-body">
                <?php if ($selectedAssignment): ?>
                    <?php
                    $scores      = array_filter(array_column($gradeDistribution, 'global_grade'), fn($s) => $s !== null);
                    $avg         = $scores ? round(array_sum($scores) / count($scores), 1) : null;
                    $min         = $scores ? min($scores) : null;
                    $max         = $scores ? max($scores) : null;
                    $maxPts      = (float)($selectedAssignment['global_max_points'] ?: 20);
                    ?>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1rem">
                        <?php if ($avg !== null): ?>
                            <span class="badge badge-blue">Moy. <?= $avg ?></span>
                            <span class="badge badge-green">Max <?= $max ?></span>
                            <span class="badge badge-red">Min <?= $min ?></span>
                        <?php endif; ?>
                        <span class="badge badge-gray"><?= count($scores) ?> copie(s)</span>
                    </div>
                    <?php if (count($scores) > 0): ?>
                        <canvas id="distChart" height="160"></canvas>
                    <?php else: ?>
                        <p class="text-muted text-sm">Aucune note numérique sur cette évaluation.</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Criteria averages — fixed -->
        <div class="card">
            <div class="card-header"><span class="card-title">Moyennes par critère</span></div>
            <div class="card-body">
                <?php if (empty($criteriaAverages)): ?>
                    <p class="text-muted text-sm">Aucune donnée disponible.</p>
                <?php else: ?>
                    <?php foreach ($criteriaAverages as $cr): ?>
                        <div style="margin-bottom:1rem">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.3rem">
                                <span class="text-sm" style="display:flex;align-items:center;gap:.4rem;min-width:0;flex:1;margin-right:.5rem">
                                    <?php if ($cr['color']): ?>
                                        <span style="flex-shrink:0;width:8px;height:8px;border-radius:50%;background:<?= htmlspecialchars($cr['color']) ?>"></span>
                                    <?php endif; ?>
                                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($cr['name']) ?></span>
                                </span>
                                <?php if ($cr['avg_grade'] !== null): ?>
                                    <span class="text-sm font-bold" style="flex-shrink:0">
                                        <?= $cr['avg_grade'] ?><span class="text-muted"> / <?= (int)$cr['max_points'] ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($cr['avg_grade'] !== null && (int)$cr['max_points'] > 0): ?>
                                <!-- Numeric criterion: progress bar -->
                                <div style="background:#f3f4f6;border-radius:4px;height:6px;overflow:hidden">
                                    <div style="background:<?= htmlspecialchars($cr['color'] ?? '#6366f1') ?>;height:6px;width:<?= round((float)$cr['avg_grade'] / (int)$cr['max_points'] * 100) ?>%;transition:width .3s"></div>
                                </div>
                            <?php elseif (!empty($criteriaCompMap[$cr['id']])): ?>
                                <!-- Competency criterion: level distribution -->
                                <?php
                                $dist   = $criteriaCompMap[$cr['id']];
                                $total  = array_sum($dist);
                                $levels = ['not_acquired', 'in_progress', 'acquired', 'exceeds'];
                                ?>
                                <div style="display:flex;gap:.25rem;flex-wrap:wrap;margin-top:.2rem">
                                    <?php foreach ($levels as $lvl): ?>
                                        <?php if (!empty($dist[$lvl])): ?>
                                            <span class="badge <?= $competencyBadge[$lvl] ?>" style="font-size:.72rem;padding:.2rem .45rem">
                                                <?= $competencyLabels[$lvl] ?> · <?= $dist[$lvl] ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                                <!-- Stacked bar -->
                                <div style="display:flex;border-radius:4px;height:6px;overflow:hidden;margin-top:.35rem">
                                    <?php foreach ($levels as $lvl): ?>
                                        <?php if (!empty($dist[$lvl])): ?>
                                            <div style="background:<?= $competencyColors[$lvl] ?>;width:<?= round($dist[$lvl] / $total * 100) ?>%;height:6px"></div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Assignment stats table -->
    <div class="card" style="margin-bottom:1.5rem">
        <div class="card-header"><span class="card-title">📋 Résultats par évaluation</span></div>
        <table class="table">
            <thead>
                <tr>
                    <th>Évaluation</th>
                    <th>Copies</th>
                    <th>Moyenne</th>
                    <th>Min</th>
                    <th>Max</th>
                    <th>Moy. écoutes</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($assignmentStats as $as): ?>
                <tr>
                    <td>
                        <a href="?assignment=<?= htmlspecialchars($as['id']) ?>" class="text-sm"
                           style="color:var(--primary);text-decoration:none">
                            <?= htmlspecialchars($as['title']) ?>
                        </a>
                    </td>
                    <td><?= (int)$as['count'] ?></td>
                    <td>
                        <?php if ($as['avg_grade'] !== null): ?>
                            <strong><?= $as['avg_grade'] ?></strong>
                            <?php if ($as['global_max_points']): ?>
                                <span class="text-muted text-xs"> / <?= (int)$as['global_max_points'] ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted text-sm"><?= $as['min_grade'] ?? '—' ?></td>
                    <td class="text-muted text-sm"><?= $as['max_grade'] ?? '—' ?></td>
                    <td class="text-muted text-sm"><?= $as['avg_listens'] ?? '—' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Student summary table -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">👥 Résumé par élève</span>
            <span class="text-xs text-muted">Trié par moyenne décroissante</span>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Élève</th>
                    <th>Corrections</th>
                    <th>Moyenne</th>
                    <th>Écoutes</th>
                    <th>Messages</th>
                    <th>Dernière correction</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php
            $sorted = $studentSummary;
            usort($sorted, function($a, $b) {
                if ($a['avg_grade'] === null && $b['avg_grade'] === null) return 0;
                if ($a['avg_grade'] === null) return 1;
                if ($b['avg_grade'] === null) return -1;
                return $b['avg_grade'] <=> $a['avg_grade'];
            });
            $classAvgNum = $groupKpi['global_avg'];
            foreach ($sorted as $rank => $s):
                $avg = $s['avg_grade'];
                // Badge color relative to class average
                if ($avg === null) {
                    $avgBadge = 'badge-gray';
                } elseif ($classAvgNum !== null && $avg >= $classAvgNum + 1) {
                    $avgBadge = 'badge-green';
                } elseif ($classAvgNum !== null && $avg < $classAvgNum - 1) {
                    $avgBadge = 'badge-red';
                } else {
                    $avgBadge = 'badge-blue';
                }
            ?>
                <tr>
                    <td class="text-muted text-sm"><?= $rank + 1 ?></td>
                    <td><strong><?= htmlspecialchars($s['display_name']) ?></strong></td>
                    <td><?= (int)$s['total_corrections'] ?></td>
                    <td>
                        <?php if ($avg !== null): ?>
                            <span class="badge <?= $avgBadge ?>"><?= $avg ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$s['total_listens'] > 0): ?>
                            <span class="text-sm">🎧 <?= (int)$s['total_listens'] ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($s['feedback_count'] > 0): ?>
                            <span class="badge badge-yellow"><?= (int)$s['feedback_count'] ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted text-sm">
                        <?= $s['last_correction_date'] ? htmlspecialchars(substr($s['last_correction_date'], 0, 10)) : '—' ?>
                    </td>
                    <td>
                        <a href="/progress/students/<?= htmlspecialchars($s['id']) ?>"
                           class="btn btn-ghost btn-sm">Suivi</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
// Class progression (avg per assignment)
const classLabels = <?= json_encode(array_values($classChartLabels)) ?>;
const classAvgs   = <?= json_encode(array_values($classChartAvgs)) ?>;
const classCounts = <?= json_encode(array_values($classChartCounts)) ?>;

if (document.getElementById('classChart') && classLabels.length) {
    new Chart(document.getElementById('classChart'), {
        type: 'line',
        data: {
            labels: classLabels,
            datasets: [{
                label: 'Moyenne classe',
                data:  classAvgs,
                borderColor: '#10b981',
                backgroundColor: 'rgba(16,185,129,.08)',
                tension: .3,
                fill: true,
                spanGaps: true,
                pointBackgroundColor: '#10b981',
                pointRadius: 4,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        afterLabel: (ctx) => `${classCounts[ctx.dataIndex]} copie(s)`
                    }
                }
            },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                x: { grid: { display: false } }
            }
        }
    });
}

// Grade distribution (bar)
<?php
$distScores = array_filter($gradeDistribution, fn($r) => $r['global_grade'] !== null);
$distData   = array_values(array_map(fn($r) => (float)$r['global_grade'], $distScores));
$distLabels = array_values(array_map(fn($r) => htmlspecialchars($r['student_name']), $distScores));
$maxPts     = (float)(($selectedAssignment['global_max_points'] ?? 0) ?: 20);
?>
const distData   = <?= json_encode($distData) ?>;
const distLabels = <?= json_encode($distLabels) ?>;
const maxPts     = <?= $maxPts ?>;

if (document.getElementById('distChart') && distData.length) {
    new Chart(document.getElementById('distChart'), {
        type: 'bar',
        data: {
            labels: distLabels,
            datasets: [{
                label: 'Note',
                data:  distData,
                backgroundColor: distData.map(v => {
                    const pct = maxPts > 0 ? v / maxPts : 0;
                    if (pct >= .8) return '#10b981';
                    if (pct >= .5) return '#6366f1';
                    return '#ef4444';
                }),
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, max: maxPts || undefined, grid: { color: '#f3f4f6' } },
                x: { ticks: { maxRotation: 45, font: { size: 11 } }, grid: { display: false } }
            }
        }
    });
}
</script>

<?php require __DIR__ . '/../layout/foot.php'; ?>
