<?php $pageTitle = 'Classes — ' . APP_NAME; $bodyClass = 'app-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">
    <div class="page-header">
        <h1>Mes classes</h1>
        <a href="/groups/create" class="btn btn-primary">+ Nouvelle classe</a>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($flash['msg']) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($groups)): ?>
        <div class="empty-state card">
            <div class="empty-state-icon">🏫</div>
            <p>Vous n'avez pas encore de classes.</p>
            <a href="/groups/create" class="btn btn-primary">Créer une classe</a>
        </div>
    <?php else: ?>
        <div class="grid-2">
            <?php foreach ($groups as $g): ?>
                <div class="card">
                    <div class="card-header">
                        <div>
                            <a href="/groups/<?= htmlspecialchars($g['id']) ?>" class="card-title">
                                <?= htmlspecialchars($g['name']) ?>
                            </a>
                            <?php if ($g['level']): ?>
                                <span class="badge badge-blue" style="margin-left:.4rem">
                                    <?= htmlspecialchars($g['level']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <span class="text-muted text-sm"><?= htmlspecialchars($g['school_year']) ?></span>
                    </div>
                    <div class="card-body" style="display:flex;gap:1.5rem">
                        <div>
                            <div class="stat-label">Élèves</div>
                            <div class="font-bold"><?= (int)$g['student_count'] ?></div>
                        </div>
                        <div>
                            <div class="stat-label">Devoirs</div>
                            <div class="font-bold"><?= (int)$g['assignment_count'] ?></div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <a href="/groups/<?= htmlspecialchars($g['id']) ?>" class="btn btn-secondary btn-sm">Ouvrir</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
