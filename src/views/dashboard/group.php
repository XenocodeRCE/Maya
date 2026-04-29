<?php
/**
 * Per-group longitudinal progress view.
 * Vars: $group, $assignmentStats, $studentSummary, $criteriaAverages,
 *       $gradeDistribution, $selectedAssignment, $selectedAssignmentId,
 *       $classChartLabels, $classChartAvgs, $classChartCounts
 */
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

    <div class="page-header">
        <div>
            <h1><?= htmlspecialchars($group['name']) ?> — Suivi classe</h1>
            <p class="text-muted text-sm">
                <?= count($studentSummary) ?> élève(s) · <?= count($assignmentStats) ?> évaluation(s)
            </p>
        </div>
        <div class="flex gap-2">
            <a href="/groups/<?= htmlspecialchars($group['id']) ?>" class="btn btn-secondary">← Classe</a>
            <a href="/bulletins/<?= htmlspecialchars($group['id']) ?>" class="btn btn-primary">📄 Bulletins</a>
        </div>
    </div>

    <?php if (empty($assignmentStats)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📊</div>
            <p class="empty-state-text">Aucune correction publiée dans cette classe.</p>
        </div>
    <?php else: ?>

    <!-- Class progression chart -->
    <div class="card" style="margin-bottom:1.5rem">
        <div class="card-header"><span class="card-title">📈 Progression de la classe</span></div>
        <div class="card-body">
            <canvas id="classChart" height="100"></canvas>
        </div>
    </div>

    <!-- Assignment selector + detail -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem">

        <!-- Grade distribution for selected assignment -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">Distribution des notes</span>
                <form method="GET" style="display:inline">
                    <select name="assignment" onchange="this.form.submit()"
                            style="padding:.25rem .5rem;border:1px solid var(--border);border-radius:6px;font-size:.875rem">
                        <?php foreach ($assignmentStats as $as): ?>
                            <option value="<?= htmlspecialchars($as['id']) ?>"
                                    <?= $as['id'] === $selectedAssignmentId ? 'selected' : '' ?>>
                                <?= htmlspecialchars(mb_substr($as['title'], 0, 30)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
            <div class="card-body">
                <?php if ($selectedAssignment): ?>
                    <div style="display:flex;gap:1rem;margin-bottom:1rem">
                        <?php
                        $scores = array_column($gradeDistribution, 'global_grade');
                        $validScores = array_filter($scores, fn($s) => $s !== null);
                        $avg = $validScores ? round(array_sum($validScores)/count($validScores), 1) : null;
                        ?>
                        <?php if ($avg !== null): ?><span class="badge badge-blue">Moy. <?= $avg ?></span><?php endif; ?>
                        <span class="badge badge-gray"><?= count($validScores) ?> notes</span>
                    </div>
                    <canvas id="distChart" height="160"></canvas>
                <?php endif; ?>
            </div>
        </div>

        <!-- Per-criterion averages -->
        <div class="card">
            <div class="card-header"><span class="card-title">Moyennes par critère</span></div>
            <div class="card-body">
                <?php if (empty($criteriaAverages)): ?>
                    <p class="text-muted text-sm">Aucune donnée disponible.</p>
                <?php else: ?>
                    <?php foreach ($criteriaAverages as $cr): ?>
                        <div style="margin-bottom:.75rem">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.25rem">
                                <span class="text-sm" style="display:flex;align-items:center;gap:.4rem">
                                    <?php if ($cr['color']): ?>
                                        <span style="width:8px;height:8px;border-radius:50%;background:<?= htmlspecialchars($cr['color']) ?>"></span>
                                    <?php endif; ?>
                                    <?= htmlspecialchars(mb_substr($cr['name'], 0, 22)) ?>
                                </span>
                                <span class="text-sm font-bold"><?= $cr['avg_grade'] ?> / <?= (int)$cr['max_points'] ?></span>
                            </div>
                            <div style="background:#f3f4f6;border-radius:4px;height:6px;overflow:hidden">
                                <div style="background:<?= htmlspecialchars($cr['color'] ?? '#6366f1') ?>;height:6px;width:<?= $cr['max_points'] > 0 ? round($cr['avg_grade'] / $cr['max_points'] * 100) : 0 ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Student summary table -->
    <div class="card">
        <div class="card-header">
            <span class="card-title">👥 Résumé par élève</span>
        </div>
        <table class="table">
            <thead>
                <tr>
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
            <?php foreach ($studentSummary as $s): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($s['display_name']) ?></strong></td>
                    <td><?= (int)$s['total_corrections'] ?></td>
                    <td>
                        <?php if ($s['avg_grade'] !== null): ?>
                            <?= htmlspecialchars((string)$s['avg_grade']) ?>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)($s['total_listens'] ?? 0) ?></td>
                    <td>
                        <?php if ($s['feedback_count'] > 0): ?>
                            <span class="badge badge-blue"><?= (int)$s['feedback_count'] ?></span>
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
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false },
                       tooltip: { callbacks: { afterLabel: (ctx) => `n = ${classCounts[ctx.dataIndex]}` } } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                x: { grid: { display: false } }
            }
        }
    });
}

// Grade distribution (bar)
const distData = <?= json_encode(array_values(array_map(fn($r) => (float)$r['global_grade'], $gradeDistribution))) ?>;
const distLabels = <?= json_encode(array_values(array_map(fn($r) => htmlspecialchars($r['student_name']), $gradeDistribution))) ?>;

if (document.getElementById('distChart') && distData.length) {
    new Chart(document.getElementById('distChart'), {
        type: 'bar',
        data: {
            labels: distLabels,
            datasets: [{
                label: 'Note',
                data:  distData,
                backgroundColor: '#6366f1',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                x: { ticks: { maxRotation: 45, font: { size: 11 } }, grid: { display: false } }
            }
        }
    });
}
</script>

<?php require __DIR__ . '/../layout/foot.php'; ?>
