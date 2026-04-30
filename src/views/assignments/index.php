<?php $pageTitle = 'Devoirs — ' . APP_NAME; $bodyClass = 'app-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">
    <div class="page-header">
        <h1>Mes devoirs</h1>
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
        <div class="card">
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Titre</th>
                            <th>Classe</th>
                            <th>Corrections</th>
                            <th>Publiées</th>
                            <th>Créé le</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assignments as $a): ?>
                            <tr>
                                <td>
                                    <a href="/assignments/<?= htmlspecialchars($a['id']) ?>">
                                        <?= htmlspecialchars($a['title']) ?>
                                    </a>
                                </td>
                                <td class="text-muted text-sm">
                                    <?= htmlspecialchars($a['group_names'] ?? '—') ?>
                                </td>
                                <td><?= (int)$a['correction_count'] ?></td>
                                <td><?= (int)$a['published_count'] ?></td>
                                <td class="text-muted text-sm">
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

<?php require __DIR__ . '/../layout/foot.php'; ?>
