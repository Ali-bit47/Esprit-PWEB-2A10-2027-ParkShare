<?php
/** @var EvenementModel[] $events */
?>
<div class="top">
    <div>
        <div class="crumb"><a href="<?= url('admin') ?>">Tableau de bord</a> / Événements</div>
        <h1>Gestion des événements</h1>
        <p><?= count($events) ?> événement(s)</p>
    </div>
    <div class="top-actions">
        <a class="btn" href="<?= url('admin_reservations_evenements') ?>">Réservations</a>
        <a class="btn btn-primary" href="<?= url('evenement_create') ?>"><?= icon('plus') ?> Créer un événement</a>
    </div>
</div>

<div class="p">
    <?php if (!$events): ?>
        <div class="empty">Aucun événement créé.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Événement</th><th>Date</th><th>Lieu</th><th>Places</th><th>Statut</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td><b><?= e($event->getTitre()) ?></b></td>
                        <td><?= e(format_date($event->getDateDebut(), true)) ?></td>
                        <td><?= e($event->getLieu()) ?></td>
                        <td><?= $event->getPlacesReservees() ?> / <?= $event->getCapacite() ?></td>
                        <td><span class="st <?= $event->getStatut() === 'publie' ? 's3' : ($event->getStatut() === 'annule' ? 's1' : 's2') ?>"><?= ['publie' => 'Publié', 'brouillon' => 'Brouillon', 'annule' => 'Annulé'][$event->getStatut()] ?></span></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-sm" href="<?= url('evenement_edit', ['id' => $event->getId()]) ?>"><?= icon('edit') ?> Modifier</a>
                                <form class="js-confirm" method="POST" action="<?= url('evenement_delete') ?>" data-confirm="Supprimer cet événement ?" data-confirm-label="Supprimer" data-danger="1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $event->getId() ?>">
                                    <button class="btn btn-sm" type="submit"><?= icon('trash') ?> Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
