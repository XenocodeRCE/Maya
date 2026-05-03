<?php
/**
 * Folio index — teacher lists global + personal folios.
 * Vars: $folios, $flash
 */
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">

<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); ?>
<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin-bottom:1rem">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
<?php endif; ?>

<div class="page-header">
    <h1 class="page-title">📚 Fiches de remédiation</h1>
    <a href="/folios/create" class="btn btn-primary btn-sm">+ Nouvelle fiche</a>
</div>

<?php
$globalFolios   = array_filter($folios, fn($f) => $f['teacher_id'] === null);
$personalFolios = array_filter($folios, fn($f) => $f['teacher_id'] !== null);
?>

<!-- Global folios -->
<h2 style="font-size:1rem;font-weight:700;margin:1.5rem 0 .75rem">Fiches globales (philosophie)</h2>
<div class="card">
    <table class="data-table">
        <thead>
            <tr>
                <th style="width:48px">Code</th>
                <th>Titre</th>
                <th style="width:80px"></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($globalFolios as $f): ?>
            <tr>
                <td><span class="badge badge-purple"><?= htmlspecialchars($f['code'] ?? '—') ?></span></td>
                <td><?= htmlspecialchars($f['title']) ?></td>
                <td><a href="/folios/<?= htmlspecialchars($f['id']) ?>" class="btn btn-ghost btn-sm">Voir</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Personal folios -->
<?php if (!empty($personalFolios)): ?>
<h2 style="font-size:1rem;font-weight:700;margin:1.5rem 0 .75rem">Mes fiches personnelles</h2>
<div class="card">
    <table class="data-table">
        <thead>
            <tr>
                <th>Titre</th>
                <th style="width:130px"></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($personalFolios as $f): ?>
            <tr>
                <td><?= htmlspecialchars($f['title']) ?></td>
                <td style="display:flex;gap:.4rem">
                    <a href="/folios/<?= htmlspecialchars($f['id']) ?>" class="btn btn-ghost btn-sm">Voir</a>
                    <a href="/folios/<?= htmlspecialchars($f['id']) ?>/edit" class="btn btn-secondary btn-sm">Modifier</a>
                    <form method="post" action="/folios/<?= htmlspecialchars($f['id']) ?>/delete"
                          onsubmit="return confirm('Supprimer cette fiche ?')">
                        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                        <button class="btn btn-danger btn-sm">Suppr.</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<p class="text-muted text-sm" style="margin-top:1rem">Aucune fiche personnelle. <a href="/folios/create">Créez-en une</a>.</p>
<?php endif; ?>

</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
