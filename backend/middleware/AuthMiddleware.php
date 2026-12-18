<?php
declare(strict_types=1);

function require_admin(): void
{
    if (empty($_SESSION['admin']['id']) || ($_SESSION['admin']['role'] ?? '') !== 'admin') {
        flash('error', 'Silakan masuk sebagai administrator.');
        redirect('/portal-kua-cigeulis/admin/login.php');
    }
}

function authenticated_admin(): ?array
{
    return isset($_SESSION['admin']) && is_array($_SESSION['admin']) ? $_SESSION['admin'] : null;
}
