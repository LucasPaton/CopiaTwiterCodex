<?php
/**
 * Partial: Header — Common HTML <head> section
 * Include at the top of every page.
 * Set $pageTitle and $pageScripts before including.
 */
require_once __DIR__ . '/../../includes/Auth.php';
Auth::init();

$csrfToken = Auth::generateCsrfToken();
$currentUser = Auth::isLoggedIn() ? Auth::getCurrentUser() : null;
?>
<!DOCTYPE html>
<html lang="pt-br" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="CodeConnect — Rede social para desenvolvedores. Compartilhe código, conecte-se e evolua.">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <title><?= htmlspecialchars($pageTitle ?? 'CodeConnect') ?></title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/responsive.css">

    <!-- Favicon -->
    <link rel="icon" href="assets/img/icone_codeconnect.png" type="image/png">
</head>
<body>
<?php if ($currentUser): ?>
<?php
$myAvatar = $currentUser['avatar'] ?? 'default_avatar.png';
$myAvatarSrc = file_exists(__DIR__ . '/../../uploads/' . $myAvatar) ? 'uploads/' . $myAvatar : 'assets/img/default_avatar.png';
?>
<script>
    const CURRENT_USER_ID = <?= $currentUser['id'] ?>;
    const CURRENT_USER_HANDLE = "<?= htmlspecialchars($currentUser['usuario']) ?>";
    const CURRENT_USER_AVATAR = "<?= $myAvatarSrc ?>";
</script>
<?php endif; ?>
