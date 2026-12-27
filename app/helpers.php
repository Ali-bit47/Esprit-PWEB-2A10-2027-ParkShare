<?php
/**
 * app/helpers.php
 * Petites fonctions utilitaires partagées par les vues et les contrôleurs.
 */

/** Échappe une valeur avant affichage (protection XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Construit une URL interne : url('user_edit', ['id' => 3]) => index.php?action=user_edit&id=3 */
function url(string $action, array $params = []): string
{
    $query = http_build_query(array_merge(['action' => $action], $params));
    return (defined('SITE_BASE') ? SITE_BASE : '') . 'index.php?' . $query; // SITE_BASE : pages du dossier evenements/public/
}

/** Redirige vers une action puis arrête le script. */
function redirect(string $action, array $params = []): never
{
    header('Location: ' . url($action, $params));
    exit;
}

/** Chemin vers un fichier statique (css, js, images). */
function asset(string $path): string
{
    return (defined('SITE_BASE') ? SITE_BASE : '') . 'app/Views/assets/' . ltrim($path, '/');
}

/**
 * Retourne 'active' si la page courante correspond (utilisé par la navbar et la sidebar).
 * $pages peut être une clé ou une liste de clés.
 */
function isActive(string|array $pages, string $currentPage): string
{
    return in_array($currentPage, (array) $pages, true) ? 'active' : '';
}

// ------------------------------------------------------------
// Messages flash (affichés une seule fois, après une redirection)
// ------------------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Note un e-mail de compte (modèles dans evenements/controllers/MessagesCourriel.php). Ne bloque jamais l'action. */
function courrier_compte(string $type, string $email, string $prenom, array $lignes = [], array $plus = []): void
{
    require_once __DIR__ . '/../evenements/config/database.php';
    require_once __DIR__ . '/../evenements/controllers/Courriers.php';
    if (in_array($type, ['compte-email', 'compte-mot-de-passe', 'compte-verrouille'], true)) {
        $lignes[] = ['Date', date('d/m/Y à H \h i')];
    }
    courrierCompte($type, $email, $prenom, $lignes, $plus);
}

function get_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ------------------------------------------------------------
// Formulaires
// ------------------------------------------------------------
/** Champ caché contenant le jeton CSRF (à placer dans chaque formulaire POST). */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(AuthController::getCsrfToken()) . '">';
}

/** Ancienne valeur d'un champ, réaffichée après une erreur de validation. */
function old(array $old, string $key, string $default = ''): string
{
    return e($old[$key] ?? $default);
}

/** Message d'erreur serveur d'un champ (vide si aucun). */
function field_error(array $errors, string $field): string
{
    if (empty($errors[$field])) {
        return '<small class="field-error" data-for="' . e($field) . '"></small>';
    }
    return '<small class="field-error show" data-for="' . e($field) . '">' . e($errors[$field]) . '</small>';
}

/** Classe CSS ajoutée à un champ invalide. */
function invalid(array $errors, string $field): string
{
    return !empty($errors[$field]) ? 'is-invalid' : '';
}

// ------------------------------------------------------------
// Libellés
// ------------------------------------------------------------
function role_label(string $role): string
{
    return [
        'admin'        => 'Administrateur',
        'technicien'   => 'Technicien',
        'proprietaire' => 'Propriétaire',
        'client'       => 'Automobiliste',
    ][$role] ?? $role;
}

function statut_label(string $statut): string
{
    return $statut === 'bloque' ? 'Bloqué' : 'Actif';
}

function initials(string $prenom, string $nom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

function format_date(?string $date, bool $withTime = false): string
{
    if (empty($date)) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $ts) : '—';
}

/**
 * Nombre de nouveaux signalements (en attente, sans technicien) : badge du menu du Back Office.
 * Une seule requête par page ; 0 si l'utilisateur n'a pas accès ou si les tables ne sont pas importées.
 */
function awaiting_entretiens(): int
{
    static $count = null;
    if ($count === null) {
        $count = 0;
        if (can('interventions.work') || can('entretiens.manage')) {
            try {
                $count = (new EntretienRepository(Database::getConnexion()))->countAwaiting();
            } catch (Throwable) {
            }
        }
    }
    return $count;
}

/** Utilisateur connecté (données de session uniquement, aucune requête SQL). */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id'       => (int) $_SESSION['user_id'],
        'username' => $_SESSION['username'] ?? '',
        'nom'      => $_SESSION['nom'] ?? '',
        'prenom'   => $_SESSION['prenom'] ?? '',
        'role'     => $_SESSION['role'] ?? '',
    ];
}

function can(string $permission): bool
{
    return AuthController::can($permission);
}

// ------------------------------------------------------------
// Icônes SVG intégrées (aucune bibliothèque externe, compatible avec la CSP)
// Utilisation dans une vue : echo icon('trash'); (taille par défaut 16 px)
// ------------------------------------------------------------
function icon(string $name, int $size = 16): string
{
    static $paths = [
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'edit'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'trash'     => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/>',
        'lock'      => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'unlock'    => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.8-1.2"/>',
        'eye'       => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off'   => '<path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'download'  => '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
        'search'    => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'login'     => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'user-plus' => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/>',
        'users'     => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7.5M22 21a7 7 0 0 0-4-6.3"/>',
        'key'       => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="M10.7 12.3 21 2M16 7l3 3"/>',
        'check'     => '<path d="M20 6 9 17l-5-5"/>',
        'x'         => '<path d="M18 6 6 18M6 6l12 12"/>',
        'arrow-left'  => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'arrow-right' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'home'      => '<path d="M3 11l9-8 9 8M5 10v10h14V10"/>',
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
        'parking'   => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 17V7h4a3 3 0 0 1 0 6H9"/>',
        'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'message'   => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/>',
        'box'       => '<path d="M21 8 12 3 3 8v8l9 5 9-5ZM3 8l9 5 9-5M12 13v8"/>',
        'wrench'    => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.8-3.8a6 6 0 0 1-7.9 7.9l-6.9 6.9a2.1 2.1 0 0 1-3-3l6.9-6.9a6 6 0 0 1 7.9-7.9l-3.8 3.8Z"/>',
        'map-pin'   => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'globe'     => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>',
        'zap'       => '<path d="M13 2 3 14h9l-1 8 10-12h-9Z"/>',
        'star'      => '<path d="m12 3 2.8 5.6 6.2.9-4.5 4.4 1 6.1-5.5-2.9-5.5 2.9 1-6.1L3 9.5l6.2-.9Z"/>',
        'reset'     => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5"/>',
        'alert'     => '<path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>',
        'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/>',
        'check-circle' => '<circle cx="12" cy="12" r="9"/><path d="M8 12l3 3 5-6"/>',
        'camera'    => '<path d="M3 8a2 2 0 0 1 2-2h2l2-3h6l2 3h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><circle cx="12" cy="13" r="4"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1Z"/>',
    ];
    $svg = $paths[$name] ?? $paths['info'];
    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $svg . '</svg>';
}

/** Bouton œil pour afficher / masquer un mot de passe (géré par app.js). */
function pw_toggle(string $target): string
{
    return '<button type="button" class="pw-toggle" data-target="' . e($target) . '" aria-label="Afficher le mot de passe">'
         . '<span class="i-show">' . icon('eye') . '</span><span class="i-hide">' . icon('eye-off') . '</span></button>';
}
