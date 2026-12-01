<?php
/**
 * Erreur générale d'un formulaire (ex. « Email ou mot de passe incorrect »), en une ligne discrète.
 * Les erreurs de chaque champ s'affichent sous le champ concerné (field_error), sans encadré récapitulatif.
 * Attend : $errors (tableau champ => message ; '_global' pour une erreur générale)
 */
?>
<?php if (!empty($errors['_global'])): ?>
    <p class="form-message" role="alert"><?= icon('alert') ?> <span><?= e($errors['_global']) ?></span></p>
<?php endif; ?>
