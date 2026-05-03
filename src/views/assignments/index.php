<?php $pageTitle = 'Devoirs — ' . APP_NAME; $bodyClass = 'app-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<?php
$totalCorrections  = array_sum(array_column($assignments, 'correction_count'));
$totalPublished    = array_sum(array_column($assignments, 'published_count'));
?>

<div class="container page-content">

    <!-- ── Page header ──────────────────────────────────────────────────── -->
    <div class="page-header" style="margin-bottom:1.25rem">
        <div>
            <h1 style="font-size:1.5rem;font-weight:900">Mes devoirs</h1>
            <p class="text-muted text-sm" style="margin-top:.15rem">
                <?= count($assignments) ?> devoir(s) · <?= $totalCorrections ?> correction(s) · <?= $totalPublished ?> publiée(s)
            </p>
        </div>
        <a href="/assignments/create" class="btn btn-primary">+ Nouveau devoir</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($assignments)): ?>
        <div class="empty-state card">
            <div class="empty-state-icon">📝</div>
            <p>Aucun devoir actif.</p>
            <a href="/assignments/create" class="btn btn-primary">Créer un devoir</a>
        </div>
    <?php else: ?>

        <!-- ── KPI strip ─────────────────────────────────────────────────── -->
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.5rem" class="assignments-kpi-grid">

            <div class="kpi-card">
                <div class="kpi-card-top">
                    <div class="stat-label">Devoirs actifs</div>
                    <div class="kpi-icon">
                        <img src="/assets/img/devoirs.png" alt="" style="width:20px;height:20px;object-fit:contain;display:block">
                    </div>
                </div>
                <div class="stat-value"><?= count($assignments) ?></div>
                <div class="kpi-sub">en cours</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-card-top">
                    <div class="stat-label">Corrections</div>
                    <div class="kpi-icon">
                        <img src="/assets/img/corrections.png" alt="" style="width:20px;height:20px;object-fit:contain;display:block">
                    </div>
                </div>
                <div class="stat-value"><?= $totalCorrections ?></div>
                <div class="kpi-sub">au total</div>
            </div>

            <div class="kpi-card">
                <div class="kpi-card-top">
                    <div class="stat-label">Publiées</div>
                    <div class="kpi-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                    </div>
                </div>
                <div class="stat-value"><?= $totalPublished ?></div>
                <div class="kpi-sub">
                    <?php if ($totalCorrections > 0): ?>
                        <?= round($totalPublished / $totalCorrections * 100) ?>% des corrections
                    <?php else: ?>
                        aucune correction
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ── Table ─────────────────────────────────────────────────────── -->
        <div class="card">
            <div class="card-header">
                <span class="card-title">📝 Liste des devoirs</span>
                <span class="badge badge-gray"><?= count($assignments) ?></span>
            </div>
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th class="col-hide-mobile">Classe(s)</th>
                            <th>Corrections</th>
                            <th>Publiées</th>
                            <th class="col-hide-mobile">Créé le</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $a):
                            $pct = (int)$a['correction_count'] > 0
                                ? round((int)$a['published_count'] / (int)$a['correction_count'] * 100)
                                : 0;
                        ?>
                            <tr>
                                <td style="font-weight:600">
                                    <a href="/assignments/<?= htmlspecialchars($a['id']) ?>">
                                        <?= htmlspecialchars($a['title']) ?>
                                    </a>
                                </td>
                                <td class="text-muted text-sm col-hide-mobile">
                                    <?= htmlspecialchars($a['group_names'] ?? '—') ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?= (int)$a['correction_count'] > 0 ? 'blue' : 'gray' ?>">
                                        <?= (int)$a['correction_count'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ((int)$a['correction_count'] > 0): ?>
                                        <div style="display:flex;align-items:center;gap:.5rem">
                                            <span class="badge badge-<?= $pct === 100 ? 'green' : ($pct > 0 ? 'yellow' : 'gray') ?>">
                                                <?= (int)$a['published_count'] ?>
                                            </span>
                                            <div style="background:var(--border);border-radius:3px;height:4px;width:40px">
                                                <div style="background:<?= $pct === 100 ? 'var(--success)' : ($pct > 0 ? 'var(--warning)' : 'var(--border)') ?>;height:4px;border-radius:3px;width:<?= $pct ?>%"></div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted text-xs">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted text-sm col-hide-mobile">
                                    <?= htmlspecialchars(substr($a['created_at'], 0, 10)) ?>
                                </td>
                                <td>
                                    <a href="/assignments/<?= htmlspecialchars($a['id']) ?>"
                                       class="btn btn-secondary btn-sm">Ouvrir</a>
                                </td>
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
    .assignments-kpi-grid { grid-template-columns: 1fr 1fr !important; }
}
@media (max-width: 480px) {
    .assignments-kpi-grid { grid-template-columns: 1fr 1fr !important; }
}
</style>

<?php require __DIR__ . '/../layout/foot.php'; ?>
