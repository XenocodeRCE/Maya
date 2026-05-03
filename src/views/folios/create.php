<?php
/**
 * Folio create form.
 */
?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>
<div class="container page-content" style="max-width:720px">

<div class="page-header">
    <h1 class="page-title">Nouvelle fiche de remédiation</h1>
    <a href="/folios" class="btn btn-ghost btn-sm">← Retour</a>
</div>

<?php $flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); ?>
<?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" style="margin-bottom:1rem">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <form method="post" action="/folios">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">

            <div class="form-group">
                <label class="form-label" for="title">Titre</label>
                <input type="text" id="title" name="title" class="form-input"
                       value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label" for="keywords">Mots-clés <span class="text-muted text-xs">(séparés par des virgules)</span></label>
                <input type="text" id="keywords" name="keywords" class="form-input"
                       placeholder="ex : argument, justifier, preuve"
                       value="<?= htmlspecialchars($_POST['keywords'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label" for="content">Contenu <span class="text-muted text-xs">(Markdown)</span></label>
                <textarea id="content" name="content" class="form-input" rows="16"
                          style="font-family:monospace;font-size:.82rem" required><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:.75rem">
                <a href="/folios" class="btn btn-ghost">Annuler</a>
                <button type="submit" class="btn btn-primary">Créer la fiche</button>
            </div>
        </form>
    </div>
</div>
</div>
<?php require __DIR__ . '/../layout/foot.php'; ?>
