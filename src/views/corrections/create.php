<?php $pageTitle ??= 'Nouvelle correction — ' . APP_NAME; $bodyClass ??= 'app-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>
<?php require __DIR__ . '/../layout/navbar.php'; ?>

<div class="container page-content">
    <div class="page-header">
        <h1>Nouvelle correction</h1>
        <a href="/assignments" class="btn btn-secondary">← Retour</a>
    </div>

    <div class="card" style="max-width:500px">
        <div class="card-body">
            <form method="POST" action="/corrections" class="form">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">

                <div class="form-group">
                    <label for="assignment_id">Devoir <span class="text-danger">*</span></label>
                    <select id="assignment_id" name="assignment_id" required>
                        <option value="">— sélectionner —</option>
                        <?php foreach ($assignments as $a): ?>
                            <option value="<?= htmlspecialchars($a['id']) ?>"
                                <?= (($assignment['id'] ?? '') === $a['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($a['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="student_id">Élève <span class="text-danger">*</span></label>
                    <select id="student_id" name="student_id" required>
                        <option value="">— sélectionner —</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?= htmlspecialchars($s['id']) ?>"
                                <?= (($_GET['student_id'] ?? '') === $s['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s['display_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="card-footer" style="padding:0;border:0;margin-top:1.25rem">
                    <button type="submit" class="btn btn-primary">Créer et ouvrir l'éditeur</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
