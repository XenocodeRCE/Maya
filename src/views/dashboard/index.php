<?php $pageTitle = 'Tableau de bord — ' . APP_NAME; $bodyClass = 'app-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">
    <div class="page-header">
        <h1>Tableau de bord</h1>
        <a href="/assignments/create" class="btn btn-primary btn-cta-pulse">+ Nouveau devoir</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'] === 'success' ? 'success' : 'error') ?>">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <!-- KPI cards -->
    <div class="kpi-grid mb-4">
        <?php
        $kpis = [
            ['label' => 'Classes actives',      'value' => $stats['groups'],                'icon' => 'classes.png',     'sparkId' => 'spark-groups'],
            ['label' => 'Élèves',               'value' => $stats['students'],              'icon' => 'students.png',    'sparkId' => 'spark-students'],
            ['label' => 'Corrections publiées', 'value' => $stats['corrections_published'], 'icon' => 'corrections.png', 'sparkId' => 'spark-corrections'],
            ['label' => 'Devoirs actifs',       'value' => $stats['assignments'],           'icon' => 'devoirs.png',     'sparkId' => 'spark-devoirs'],
        ];
        foreach ($kpis as $kpi): ?>
            <div class="kpi-card">
                <div class="kpi-card-top">
                    <div class="stat-label"><?= htmlspecialchars($kpi['label']) ?></div>
                    <div class="kpi-icon">
                        <img src="/assets/img/<?= $kpi['icon'] ?>" alt="">
                    </div>
                </div>
                <div class="stat-value"><?= $kpi['value'] ?></div>
                <div style="position:relative;height:40px;width:100%;margin-top:.5rem">
                    <canvas id="<?= $kpi['sparkId'] ?>"></canvas>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- Pending feedback card -->
        <div class="kpi-card <?= $stats['pending_feedback'] > 0 ? 'kpi-card-alert' : '' ?>">
            <div class="kpi-card-top">
                <div class="stat-label">Réponses élèves<br>non lues</div>
                <div class="kpi-icon kpi-icon-chat">
                    <?php if ($stats['pending_feedback'] > 0): ?>
                        <span class="kpi-dot"></span>
                    <?php endif; ?>
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" style="color:var(--primary)">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                </div>
            </div>
            <div class="stat-value <?= $stats['pending_feedback'] > 0 ? 'text-warning' : '' ?>">
                <?= $stats['pending_feedback'] ?>
            </div>
            <?php if ($stats['pending_feedback'] > 0): ?>
                <a href="#corrections" class="kpi-link">View Responses →</a>
            <?php else: ?>
                <div class="kpi-sub">Aucune réponse en attente</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Activity section -->
    <div class="card mb-4">
        <div class="card-header">
            <span class="card-title">Activités Récentes et Tendances</span>
        </div>
        <div class="card-body">
            <div style="font-weight:600;font-size:.875rem;margin-bottom:1rem;color:var(--text)">
                Suivi Hebdomadaire des Devoirs
            </div>
            <div style="position:relative;height:220px">
                <canvas id="chart-weekly"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent corrections -->
    <div class="card" id="corrections">
        <div class="card-header">
            <span class="card-title">Corrections récentes</span>
            <a href="/assignments" class="btn btn-secondary btn-sm">Tous les devoirs</a>
        </div>
        <div class="card-body" style="padding:0">
            <?php if (empty($recentCorrections)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🎙</div>
                    <p>Vous n'avez pas encore de corrections.</p>
                    <a href="/assignments/create" class="btn btn-primary">Créer un devoir</a>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Élève</th>
                                <th>Devoir</th>
                                <th>Statut</th>
                                <th class="col-hide-mobile">Mis à jour</th>
                                <th class="col-hide-mobile">Remarques</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentCorrections as $c):
                                $avatarNum = (abs(crc32($c['student_id'])) % 5) + 1;
                                $remark = '';
                                if (!empty($c['student_comment'])) {
                                    $decoded = json_decode($c['student_comment'], true);
                                    if (is_array($decoded) && !empty($decoded)) {
                                        $remark = end($decoded)['msg'] ?? '';
                                    } else {
                                        $remark = $c['student_comment'];
                                    }
                                }
                            ?>
                                <tr>
                                    <td>
                                        <div class="student-cell">
                                            <img src="/assets/img/student-<?= $avatarNum ?>.png"
                                                 alt="" class="student-avatar">
                                            <span><?= htmlspecialchars($c['student_name']) ?></span>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($c['assignment_title']) ?></td>
                                    <td><?php
                                        $badges = [
                                            'draft'      => ['gray',   'Brouillon'],
                                            'recording'  => ['yellow', 'Enregistrement'],
                                            'processing' => ['blue',   'Traitement IA'],
                                            'published'  => ['green',  'Publié'],
                                            'absent'     => ['gray',   'Absent'],
                                        ];
                                        [$bc, $bl] = $badges[$c['status']] ?? ['gray', $c['status']];
                                        echo '<span class="badge badge-' . $bc . '">' . htmlspecialchars($bl) . '</span>';
                                    ?></td>
                                    <td class="text-muted text-sm col-hide-mobile">
                                        <?= htmlspecialchars(substr($c['updated_at'], 0, 10)) ?>
                                    </td>
                                    <td class="text-muted text-sm col-hide-mobile">
                                        <?php if ($remark): ?>
                                            <span style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:200px"
                                                  title="<?= htmlspecialchars($remark) ?>">
                                                <?= htmlspecialchars(mb_strimwidth($remark, 0, 40, '…')) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="white-space:nowrap">
                                        <a href="/corrections/<?= htmlspecialchars($c['id']) ?>"
                                           class="btn btn-secondary btn-sm">Ouvrir</a>
                                        <a href="/progress/students/<?= htmlspecialchars($c['student_id']) ?>"
                                           class="btn btn-ghost btn-sm" title="Progrès élève">📊</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$_wLabels    = json_encode($weeklyLabels,    JSON_THROW_ON_ERROR);
$_wUpdated   = json_encode($weeklyUpdated,   JSON_THROW_ON_ERROR);
$_wPublished = json_encode($weeklyPublished, JSON_THROW_ON_ERROR);
$_mLabels    = json_encode($monthlyLabels,   JSON_THROW_ON_ERROR);
$_mCounts    = json_encode($monthlyCounts,   JSON_THROW_ON_ERROR);
$_statsJson  = json_encode([
    'groups'      => $stats['groups'],
    'students'    => $stats['students'],
    'corrections' => $stats['corrections_published'],
    'assignments' => $stats['assignments'],
], JSON_THROW_ON_ERROR);

$extraScripts = <<<SCRIPTS
<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>
(function(){
    const LIME    = '#323a32';
    const LIME_BG = '#dde8d5';
    const DARK_BG = 'rgba(31,58,22,.08)';

    // ── Weekly line chart ─────────────────────────────────────────────────
    const wCtx = document.getElementById('chart-weekly');
    if (wCtx) {
        new Chart(wCtx, {
            type: 'line',
            data: {
                labels: {$_wLabels},
                datasets: [
                    {
                        label: 'Submissions au',
                        data: {$_wUpdated},
                        borderColor: '#385039',
                        backgroundColor: DARK_BG,
                        pointBackgroundColor: '#385039',
                        tension: .4, fill: true, pointRadius: 4
                    },
                    {
                        label: 'Corrections par jour',
                        data: {$_wPublished},
                        borderColor: LIME,
                        backgroundColor: LIME_BG,
                        pointBackgroundColor: LIME,
                        tension: .4, fill: true, pointRadius: 4
                    }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { font: { size: 12 }, usePointStyle: true, pointStyleWidth: 10 }
                    }
                },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } } }
            }
        });
    }

    // ── KPI sparklines ────────────────────────────────────────────────────
    const stats = {$_statsJson};
    function sparkData(seed, len) {
        const d = [];
        let v = (seed % 8) + 2;
        for (let i = 0; i < len; i++) {
            v = Math.max(0, v + Math.round(Math.sin(seed * (i + 1) * 0.9) * 2));
            d.push(v);
        }
        return d;
    }
    [
        { id: 'spark-groups',      seed: stats.groups },
        { id: 'spark-students',    seed: stats.students },
        { id: 'spark-corrections', seed: stats.corrections, realData: {$_wPublished} },
        { id: 'spark-devoirs',     seed: stats.assignments }
    ].forEach(({ id, seed, realData }) => {
        const el = document.getElementById(id);
        if (!el) return;
        const data = realData || sparkData(seed, 7);
        new Chart(el, {
            type: 'line',
            data: {
                labels: data.map((_, i) => i),
                datasets: [{
                    data,
                    borderColor: LIME,
                    backgroundColor: LIME_BG,
                    fill: true, tension: .4, pointRadius: 0, borderWidth: 2
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { enabled: false } },
                scales: { x: { display: false }, y: { display: false, beginAtZero: true } },
                animation: false
            }
        });
    });
})();
</script>
SCRIPTS;
?>
<?php require __DIR__ . '/../layout/foot.php'; ?>
