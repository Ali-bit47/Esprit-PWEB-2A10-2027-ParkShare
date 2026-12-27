    <section class="panneau evenement-image image-champ" aria-labelledby="titre-image">
      <h2 id="titre-image">Image de l’événement <span>Facultatif</span></h2>
      <p>Ajoutez une image pour illustrer votre événement.</p>
      <div class="image-grille">
        <div class="image-apercu">
          <span class="image-etiquette">Aperçu</span>
          <button type="button" id="retirer-image-proposition" class="secondaire" aria-label="<?= $id ? 'Revenir à l’image actuelle' : 'Retirer l’image' ?>" hidden>×</button>
          <img id="image-apercu" alt="Aperçu de l’image de l’événement"
               <?php if ($id): ?>src="<?= e(photoEvenement($event)) ?>"<?php else: ?>hidden<?php endif ?>>
          <span id="image-vide" class="image-vide" <?= $id ? 'hidden' : '' ?>>Aucune image sélectionnée</span>
        </div>
        <div class="image-depot" id="image-depot">
          <label for="image-fichier" class="bouton secondaire"><?= $id ? 'Remplacer l’image' : 'Téléverser une image' ?></label>
          <button type="button" id="lien-image-proposition" class="secondaire" aria-controls="zone-image-url" aria-expanded="false">Ajouter un lien</button>
          <input id="image-fichier" class="image-input" type="file" name="image_fichier" accept="image/jpeg,image/png,image/webp">
          <small id="image-nom" aria-live="polite"></small>
          <?php if (!$id): ?>
            <button type="button" id="autre-photo" class="secondaire" hidden>Autre photo</button>
            <small id="etat-photo-auto" role="status">Sans image de votre part, une photo est choisie d’après le titre.</small>
          <?php endif ?>
        </div>
      </div>
      <div id="zone-image-url">
      <label for="image-url">Lien direct de l’image</label>
      <input id="image-url" type="url" name="image_url" placeholder="https://exemple.com/photo.jpg" value="<?= e($saisie['image_url'] ?? '') ?>">
      </div>
      <small>JPG, PNG ou WebP · 5 Mo maximum</small>
      <p id="image-erreur" role="status" class="image-erreur" hidden></p>
    </section>
