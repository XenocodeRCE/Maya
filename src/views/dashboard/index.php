<?php $pageTitle = 'Tableau de bord — ' . APP_NAME; $bodyClass = 'app-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">
    <div class="page-header">
        <h1>Tableau de bord</h1>
        <a href="/assignments/create" class="btn btn-primary">+ Nouveau devoir</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'] === 'success' ? 'success' : 'error') ?>">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <!-- Stats overview -->
    <div class="grid-3 mb-4">
        <div class="stat-card">
            <div class="stat-label">Classes actives</div>
            <div class="stat-value"><?= $stats['groups'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Élèves</div>
            <div class="stat-value"><?= $stats['students'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Devoirs actifs</div>
            <div class="stat-value"><?= $stats['assignments'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Corrections publiées</div>
            <div class="stat-value"><?= $stats['corrections_published'] ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Réponses élèves non lues</div>
            <div class="stat-value <?= $stats['pending_feedback'] > 0 ? 'text-warning' : '' ?>">
                <?= $stats['pending_feedback'] ?>
            </div>
        </div>
    </div>

    <!-- Recent corrections -->
    <div class="card">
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
                                <th>Mis à jour</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentCorrections as $c): ?>
                                <tr>
                                    <td><?= htmlspecialchars($c['student_name']) ?></td>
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
                                    <td class="text-muted text-sm">
                                        <?= htmlspecialchars(substr($c['updated_at'], 0, 10)) ?>
                                    </td>
                                    <td>
                                        <a href="/corrections/<?= htmlspecialchars($c['id']) ?>"
                                           class="btn btn-secondary btn-sm">Ouvrir</a>
                                        <a href="/progress/students/<?= htmlspecialchars($c['student_id']) ?>"
                                           class="btn btn-ghost btn-sm">📊</a>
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

<?php require __DIR__ . '/../layout/foot.php'; ?>
