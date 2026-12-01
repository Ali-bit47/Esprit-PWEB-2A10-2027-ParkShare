<?php
/**
 * pages/front/login.php — formulaire de connexion.
 * Attend : $errors, $old
 * Aucun attribut HTML5 de validation (required, type="email"...) : contrôles en JS (forms.js) et en PHP.
 */
?>
<div class="auth">
    <?php require __DIR__ . '/../shared/_auth_side.php'; ?>

    <div class="auth-main">
        <div class="auth-card narrow">
            <h1>Connexion</h1>
            <p class="lead">Heureux de vous revoir sur ParkShare.</p>

            <?php require __DIR__ . '/../shared/_errors.php'; ?>

            <form id="form-login" method="POST" action="<?= url('login') ?>">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="email">Adresse email</label>
                    <input class="input <?= invalid($errors, 'email') ?>" type="text" id="email" name="email" value="<?= old($old, 'email') ?>" autocomplete="email" placeholder="nom@domaine.tn">
                    <?= field_error($errors, 'email') ?>
                </div>

                <div class="field">
                    <label for="password">Mot de passe</label>
                    <div class="pw-wrap">
                        <input class="input <?= invalid($errors, 'password') ?>" type="password" id="password" name="password" autocomplete="current-password">
                        <?= pw_toggle('password') ?>
                    </div>
                    <?= field_error($errors, 'password') ?>
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?= icon('login') ?> Se connecter</button>
            </form>

            <div class="switch-link">Pas encore de compte ? <a href="<?= url('register') ?>">Créer un compte</a></div>

        </div>
    </div>
</div>
