<?php
/**
 * pages/back/users/_results.php — tableau des utilisateurs + pagination.
 * Inclus par index.php au premier affichage, et renvoyé seul par la recherche dynamique.
 * Attend : $users (UserModel[]), $filters, $total, $page, $pages
 */
$query = array_filter($filters, fn($v) => $v !== '' && $v !== 'recent');
$meId = (int) $_SESSION['user_id'];
?>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr><th>Utilisateur</th><th>Contact</th><th>Rôle</th><th>Statut</th><th>Activité</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$users): ?>
            <tr><td colspan="6" class="empty"><?= icon('search', 20) ?><br>Aucun utilisateur ne correspond à « <?= e($filters['q']) ?> ».</td></tr>
        <?php endif; ?>
        <?php foreach ($users as $u): /** @var UserModel $u */ ?>
            <?php $name = $u->getPrenom() . ' ' . $u->getNom(); $actif = $u->getStatut() === 'actif'; ?>
            <tr>
                <td>
                    <a class="who-cell" href="<?= url('user_show', ['id' => $u->getId()]) ?>">
                        <span class="avatar"><?= e(initials($u->getPrenom(), $u->getNom())) ?></span>
                        <span><b><?= e($name) ?></b><small>@<?= e($u->getUsername()) ?></small></span>
                    </a>
                </td>
                <td><?= e($u->getEmail()) ?><br><small class="muted"><?= e($u->getTelephone()) ?></small></td>
                <td><span class="badge badge-<?= e($u->getRole()) ?>"><?= e(role_label($u->getRole())) ?></span></td>
                <td><span class="badge badge-<?= e($u->getStatut()) ?>"><?= e(statut_label($u->getStatut())) ?></span></td>
                <td class="nowrap"><?= e(format_date($u->getCreatedAt())) ?><br><small class="muted">Vu : <?= e(format_date($u->getLastLogin())) ?></small></td>
                <td>
                    <div class="actions">
                        <a class="btn btn-icon" href="<?= url('user_show', ['id' => $u->getId()]) ?>" title="Voir la fiche" aria-label="Voir la fiche de <?= e($name) ?>"><?= icon('eye') ?></a>
                        <?php if (can('users.edit')): ?>
                            <a class="btn btn-icon" href="<?= url('user_edit', ['id' => $u->getId()]) ?>" title="Modifier" aria-label="Modifier <?= e($name) ?>"><?= icon('edit') ?></a>
                        <?php endif; ?>
                        <?php if ($u->getId() !== $meId && can('users.block')): ?>
                            <form class="inline js-confirm" method="POST" action="<?= url('user_toggle') ?>"
                                  data-confirm="<?= $actif ? 'Bloquer' : 'Débloquer' ?> le compte de <?= e($name) ?> ?"
                                  data-confirm-label="<?= $actif ? 'Bloquer' : 'Débloquer' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $u->getId() ?>">
                                <button type="submit" class="btn btn-icon" title="<?= $actif ? 'Bloquer' : 'Débloquer' ?>" aria-label="<?= $actif ? 'Bloquer' : 'Débloquer' ?> <?= e($name) ?>"><?= icon($actif ? 'lock' : 'unlock') ?></button>
                            </form>
                        <?php endif; ?>
                        <?php if ($u->getId() !== $meId && can('users.delete')): ?>
                            <form class="inline js-confirm" method="POST" action="<?= url('user_delete') ?>"
                                  data-confirm="Supprimer définitivement le compte de <?= e($name) ?> ?" data-confirm-label="Supprimer" data-danger="1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $u->getId() ?>">
                                <button type="submit" class="btn btn-icon btn-danger" title="Supprimer" aria-label="Supprimer <?= e($name) ?>"><?= icon('trash') ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="pagination">
    <span><?= $total ?> résultat(s) · page <?= $page ?> / <?= $pages ?></span>
    <?php if ($pages > 1): ?>
        <nav aria-label="Pagination">
            <?php if ($page > 1): ?><a class="js-live-link" href="<?= url('users', array_merge($query, ['page' => $page - 1])) ?>" aria-label="Page précédente"><?= icon('arrow-left', 14) ?></a><?php endif; ?>
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <?php if ($i === $page): ?><span class="cur"><?= $i ?></span>
                <?php else: ?><a class="js-live-link" href="<?= url('users', array_merge($query, ['page' => $i])) ?>"><?= $i ?></a><?php endif; ?>
            <?php endfor; ?>
            <?php if ($page < $pages): ?><a class="js-live-link" href="<?= url('users', array_merge($query, ['page' => $page + 1])) ?>" aria-label="Page suivante"><?= icon('arrow-right', 14) ?></a><?php endif; ?>
        </nav>
    <?php endif; ?>
</div>
