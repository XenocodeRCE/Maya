<?php
/**
 * Per-student longitudinal progress view.
 * Vars: $studentInfo, $progressions, $chartLabels, $chartGrades, $chartMaxPts, $criteriaDatasets
 */
$competencyLabels = ['not_acquired' => 'Non acquis', 'in_progress' => 'En cours', 'acquired' => 'Acquis', 'exceeds' => 'Dépassé'];
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

    <div class="page-header">
        <div>
            <h1><?= htmlspecialchars($studentInfo['display_name']) ?></h1>
            <p class="text-muted text-sm">
                <?php if ($studentInfo['groups']): ?>
                    <?= implode(', ', array_map(fn($g) => '<a href="/groups/' . htmlspecialchars($g['id']) . '">' . htmlspecialchars($g['name']) . '</a>', $studentInfo['groups'])) ?>
                    ·
                <?php endif; ?>
                <?= (int)$studentInfo['published_corrections'] ?> correction(s) publiée(s)
            </p>
        </div>
        <a href="/dashboard" class="btn btn-secondary">← Tableau de bord</a>
    </div>

    <?php if (empty($progressions)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">📊</div>
            <p class="empty-state-text">Aucune correction publiée pour cet élève.</p>
        </div>
    <?php else: ?>

    <!-- Stats row -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:1rem;margin-bottom:1.5rem">
        <?php
        $validGrades = array_filter(array_column($progressions, 'global_grade'), fn($g) => $g !== null);
        $avgGrade = $validGrades ? round(array_sum($validGrades) / count($validGrades), 1) : null;
        $lastCorr = end($progressions);
        $firstCorr = reset($progressions);
        ?>
        <div class="stat-card">
            <div class="stat-value"><?= count($progressions) ?></div>
            <div class="stat-label">Corrections</div>
        </div>
        <?php if ($avgGrade !== null): ?>
        <div class="stat-card">
            <div class="stat-value"><?= $avgGrade ?></div>
            <div class="stat-label">Moyenne générale</div>
        </div>
        <?php endif; ?>
        <?php if ($lastCorr && $lastCorr['global_grade'] !== null): ?>
        <div class="stat-card">
            <div class="stat-value"><?= htmlspecialchars((string)$lastCorr['global_grade']) ?></div>
            <div class="stat-label">Dernière note</div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Global progression chart -->
    <div class="card" style="margin-bottom:1.5rem">
        <div class="card-header"><span class="card-title">📈 Progression globale</span></div>
        <div class="card-body">
            <canvas id="globalChart" height="120"></canvas>
        </div>
    </div>

    <!-- Per-criterion chart -->
    <?php if (!empty($criteriaDatasets)): ?>
    <div class="card" style="margin-bottom:1.5rem">
        <div class="card-header"><span class="card-title">🎯 Progression par critère</span></div>
        <div class="card-body">
            <canvas id="criteriaChart" height="120"></canvas>
        </div>
    </div>
    <?php endif; ?>

    <!-- Corrections table -->
    <div class="card">
        <div class="card-header"><span class="card-title">📋 Détail des corrections</span></div>
        <table class="table">
            <thead>
                <tr>
                    <th>Évaluation</th>
                    <th>Date</th>
                    <th>Note globale</th>
                    <th>Critères</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach (array_reverse($progressions) as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['assignment_title']) ?></td>
                    <td class="text-muted text-sm"><?= htmlspecialchars(substr($c['published_at'], 0, 10)) ?></td>
                    <td>
                        <?php if ($c['global_evaluation_mode'] === 'competency'): ?>
                            <?php if ($c['global_competency_level']): ?>
                                <span class="badge badge-blue"><?= htmlspecialchars($competencyLabels[$c['global_competency_level']] ?? $c['global_competency_level']) ?></span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        <?php elseif ($c['global_grade'] !== null): ?>
                            <strong><?= htmlspecialchars((string)$c['global_grade']) ?></strong>
                            <span class="text-muted">/ <?= (int)$c['global_max_points'] ?></span>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php foreach ($c['criteria'] as $cr): ?>
                            <?php if ($cr['grade'] !== null): ?>
                                <span class="badge badge-gray" title="<?= htmlspecialchars($cr['name']) ?>">
                                    <?= htmlspecialchars(mb_substr($cr['name'], 0, 12)) ?> : <?= htmlspecialchars((string)$cr['grade']) ?>
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </td>
                    <td><a href="/corrections/<?= htmlspecialchars($c['id']) ?>" class="btn btn-ghost btn-sm">Voir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
const labels = <?= json_encode(array_values($chartLabels)) ?>;
const grades = <?= json_encode(array_values($chartGrades)) ?>;
const isCompetency = grades.some(v => v !== null && Number.isInteger(v) && v <= 3 && <?= json_encode(array_column($progressions, 'global_evaluation_mode')) ?>.includes('competency'));
const competencyLabels = ['Non acquis', 'En cours', 'Acquis', 'Dépassé'];

// Global chart
if (document.getElementById('globalChart') && labels.length) {
    new Chart(document.getElementById('globalChart'), {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Note globale',
                data: grades,
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99,102,241,.08)',
                tension: .3,
                fill: true,
                spanGaps: true,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { color: '#f3f4f6' },
                    ...(isCompetency ? {
                        min: 0, max: 3,
                        ticks: { callback: v => competencyLabels[v] ?? v, stepSize: 1 }
                    } : {})
                },
                x: { grid: { display: false } }
            }
        }
    });
}

// Criteria chart
const criteriaDatasets = <?= json_encode($criteriaDatasets) ?>;
if (document.getElementById('criteriaChart') && criteriaDatasets.length) {
    new Chart(document.getElementById('criteriaChart'), {
        type: 'line',
        data: {
            labels,
            datasets: criteriaDatasets.map(ds => ({
                label:           ds.label,
                data:            ds.data,
                borderColor:     ds.color || '#6366f1',
                backgroundColor: 'transparent',
                tension:         .3,
                spanGaps:        true,
                pointRadius:     4,
            }))
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' } },
                x: { grid: { display: false } }
            }
        }
    });
}
</script>

<?php require __DIR__ . '/../layout/foot.php'; ?>
