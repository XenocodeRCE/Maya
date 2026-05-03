<?php $pageTitle = 'Classes — ' . APP_NAME; $bodyClass = 'app-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<?php
$totalStudents    = array_sum(array_column($groups, 'student_count'));
$totalAssignments = array_sum(array_column($groups, 'assignment_count'));
?>

<div class="container page-content">

    <!-- ── Page header ──────────────────────────────────────────────────── -->
    <div class="page-header" style="margin-bottom:1.25rem">
        <div>
            <h1 style="font-size:1.5rem;font-weight:900">Mes classes</h1>
            <p class="text-muted text-sm" style="margin-top:.15rem">
                <?= count($groups) ?> classe(s) · <?= $totalStudents ?> élève(s) · <?= $totalAssignments ?> devoir(s)
            </p>
        </div>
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

                <div class="card" style="overflow:hidden;transition:box-shadow .2s,transform .15s"
                     onmouseenter="this.style.cssText+='box-shadow:var(--shadow-md);transform:translateY(-2px)'"
                     onmouseleave="this.style.boxShadow='';this.style.transform=''">

                    <!-- Green hero strip -->
                    <div style="background:var(--primary);padding:1rem 1.25rem;position:relative;overflow:hidden">
                        <div style="position:absolute;inset:0;background-image:url('https://www.transparenttextures.com/patterns/cartographer.png');opacity:.14;pointer-events:none"></div>
                        <div style="position:relative;display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem">
                            <div style="min-width:0">
                                <a href="/groups/<?= htmlspecialchars($g['id']) ?>"
                                   style="font-size:1.05rem;font-weight:800;color:#fff;display:block;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                    <?= htmlspecialchars($g['name']) ?>
                                </a>
                                <span style="color:rgba(255,255,255,.65);font-size:.8rem"><?= htmlspecialchars($g['school_year']) ?></span>
                            </div>
                            <?php if ($g['level']): ?>
                                <span style="background:rgba(255,255,255,.18);color:#fff;padding:.15rem .6rem;border-radius:99px;font-size:.75rem;font-weight:600;border:1px solid rgba(255,255,255,.25);flex-shrink:0;white-space:nowrap">
                                    <?= htmlspecialchars($g['level']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Mini stats -->
                    <div class="card-body" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;padding:.9rem 1.25rem">
                        <div>
                            <div class="stat-label">Élèves</div>
                            <div style="font-size:1.6rem;font-weight:800;color:var(--text);line-height:1.1"><?= (int)$g['student_count'] ?></div>
                        </div>
                        <div>
                            <div class="stat-label">Devoirs</div>
                            <div style="font-size:1.6rem;font-weight:800;color:var(--text);line-height:1.1"><?= (int)$g['assignment_count'] ?></div>
                        </div>
                    </div>

                    <div class="card-footer" style="gap:.5rem">
                        <a href="/groups/<?= htmlspecialchars($g['id']) ?>" class="btn btn-primary btn-sm">Ouvrir</a>
                        <a href="/progress/groups/<?= htmlspecialchars($g['id']) ?>" class="btn btn-secondary btn-sm">📊 Suivi</a>
                        <a href="/bulletins/<?= htmlspecialchars($g['id']) ?>" class="btn btn-secondary btn-sm">📄 Bulletins</a>
                    </div>
                </div>

            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
