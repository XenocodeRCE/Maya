<?php $pageTitle = 'Nouvelle classe — ' . APP_NAME; $bodyClass = 'app-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">
    <div class="page-header">
        <h1>Nouvelle classe</h1>
        <a href="/groups" class="btn btn-secondary">← Retour</a>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card" style="max-width:540px">
        <div class="card-body">
            <form method="POST" action="/groups" class="form">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">

                <div class="form-group">
                    <label for="name">Nom de la classe <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name" required maxlength="100"
                           placeholder="ex. : Terminale B"
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="school_year">Année scolaire <span class="text-danger">*</span></label>
                        <input type="text" id="school_year" name="school_year" required maxlength="20"
                               placeholder="ex. : 2025-2026"
                               value="<?= htmlspecialchars($_POST['school_year'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="level">Niveau <span class="optional">(facultatif)</span></label>
                        <select id="level" name="level">
                            <option value="">— sélectionner —</option>
                            <?php foreach (['6eme','5eme','4eme','3eme','2nde','1ere','terminale','other'] as $l): ?>
                                <option value="<?= $l ?>" <?= ($_POST['level'] ?? '') === $l ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($l) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="description">Description <span class="optional">(facultatif)</span></label>
                    <textarea id="description" name="description" rows="2" maxlength="500"
                              placeholder="Notes internes…"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>

                <div class="card-footer" style="padding:0;border:0;margin-top:1.25rem">
                    <button type="submit" class="btn btn-primary">Créer la classe</button>
                    <a href="/groups" class="btn btn-ghost">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
