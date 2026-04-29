<?php $pageTitle = 'Créer un compte — ' . APP_NAME; $bodyClass = 'auth-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>

<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title">🎙 <?= htmlspecialchars(APP_NAME) ?></h1>
        <p class="auth-subtitle">Créez votre compte enseignant</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="/register" class="form">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">

            <div class="form-group">
                <label for="display_name">Nom affiché</label>
                <input type="text" id="display_name" name="display_name"
                       required minlength="2" maxlength="100"
                       placeholder="ex. : M. Dupont"
                       value="<?= htmlspecialchars($_POST['display_name'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email"
                       required maxlength="255"
                       placeholder="vous@exemple.fr"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="subject">Matière <span class="optional">(facultatif)</span></label>
                <input type="text" id="subject" name="subject"
                       maxlength="100"
                       placeholder="ex. : Philosophie"
                       value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="password">Mot de passe <span class="optional">(8 caractères min.)</span></label>
                <input type="password" id="password" name="password"
                       required minlength="8" maxlength="255">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
        </form>

        <p class="auth-footer">Déjà un compte ? <a href="/login">Se connecter</a></p>
    </div>
</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
