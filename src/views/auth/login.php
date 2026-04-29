<?php $pageTitle = 'Connexion — ' . APP_NAME; $bodyClass = 'auth-page'; ?>
<?php require __DIR__ . '/../layout/head.php'; ?>

<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title">🎙 <?= htmlspecialchars(APP_NAME) ?></h1>
        <p class="auth-subtitle">Espace enseignant</p>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="/login" class="form">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars(\Maya\Auth::csrfToken()) ?>">

            <div class="form-group">
                <label for="email">Adresse e-mail</label>
                <input type="email" id="email" name="email"
                       required autofocus maxlength="255"
                       placeholder="vous@exemple.fr"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password"
                       required maxlength="255">
            </div>

            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>

        <p class="auth-footer">Pas encore de compte ? <a href="/register">Créer un compte</a></p>
    </div>
</div>

<?php require __DIR__ . '/../layout/foot.php'; ?>
