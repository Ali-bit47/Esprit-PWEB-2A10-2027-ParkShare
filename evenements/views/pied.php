<?php
if ($admin) {
    require dirname(__DIR__, 2) . '/app/Views/partials/footer.php';
    echo '</div>';
} else {
    require dirname(__DIR__, 2) . '/app/Views/includes/footer.php';
}
