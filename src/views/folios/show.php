<?php
/**
 * Folio detail page — accessible to teachers and students.
 * Vars: $folio
 */
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php if (isset($_SESSION['teacher_id'])): ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>
<?php endif; ?>

<div class="container page-content" style="max-width:760px">

<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); ?>
<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin-bottom:1rem">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
<?php endif; ?>

<div class="page-header" style="margin-bottom:1.5rem">
    <div>
        <?php if (isset($_SESSION['teacher_id'])): ?>
            <a href="/folios" class="btn btn-ghost btn-sm" style="margin-bottom:.5rem">← Toutes les fiches</a>
        <?php endif; ?>
        <h1 class="page-title"><?= htmlspecialchars($folio['title']) ?></h1>
        <?php if ($folio['code']): ?>
            <span class="badge badge-purple" style="font-size:.75rem">Fiche <?= htmlspecialchars($folio['code']) ?></span>
        <?php endif; ?>
    </div>
    <?php if (isset($_SESSION['teacher_id']) && $folio['teacher_id'] !== null): ?>
        <a href="/folios/<?= htmlspecialchars($folio['id']) ?>/edit" class="btn btn-secondary btn-sm">Modifier</a>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body folio-content" style="line-height:1.7">
        <?= \Maya\Services\MarkdownService::toHtml($folio['content']) ?>
    </div>
</div>

</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
