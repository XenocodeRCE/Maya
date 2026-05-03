<?php
/**
 * Folio edit form.
 * Vars: $folio
 */
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>
<div class="container page-content" style="max-width:720px">

<div class="page-header">
    <h1 class="page-title">Modifier la fiche</h1>
    <a href="/folios/<?= htmlspecialchars($folio['id']) ?>" class="btn btn-ghost btn-sm">← Retour</a>
</div>

<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); ?>
<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin-bottom:1rem">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="post" action="/folios/<?= htmlspecialchars($folio['id']) ?>/edit">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">

            <div class="form-group">
                <label class="form-label" for="title">Titre</label>
                <input type="text" id="title" name="title" class="form-input" required
                       value="<?= htmlspecialchars($_POST['title'] ?? $folio['title']) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="keywords">Mots-clés <span class="text-muted text-xs">(séparés par des virgules)</span></label>
                <?php
                    $currentKeywords = implode(', ', json_decode($folio['keywords'] ?? '[]', true) ?: []);
                ?>
                <input type="text" id="keywords" name="keywords" class="form-input"
                       value="<?= htmlspecialchars($_POST['keywords'] ?? $currentKeywords) ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="content">Contenu <span class="text-muted text-xs">(Markdown)</span></label>
                <textarea id="content" name="content" class="form-input" rows="16"
                          style="font-family:monospace;font-size:.82rem" required><?= htmlspecialchars($_POST['content'] ?? $folio['content']) ?></textarea>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center">
                <form method="post" action="/folios/<?= htmlspecialchars($folio['id']) ?>/delete"
                      onsubmit="return confirm('Supprimer cette fiche définitivement ?')">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                </form>
                <div style="display:flex;gap:.75rem">
                    <a href="/folios/<?= htmlspecialchars($folio['id']) ?>" class="btn btn-ghost">Annuler</a>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>
</div>
<?php require __DIR__ . '/../layout/foot.php'; ?>
