<?php

function currentUser(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $database = Flight::app()->get('db');
    $user = Utilisateur::findById($database, (int) $_SESSION['user_id']);

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

function requireLogin(): array
{
    $user = currentUser();

    if (!$user) {
        Flight::redirect('/login');
        exit;
    }

    return $user;
}

function requireRole(array $roles): array
{
    $user = requireLogin();

    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo 'Accès interdit.';
        exit;
    }

    return $user;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function validCsrfToken(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && is_string($_POST['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function renderPage(string $viewFile, string $pageTitle, string $layout = 'main', array $data = []): void
{
    $user = currentUser();
    $csrfToken = csrfToken();
    $error = $data['error'] ?? '';
    $latestUsers = $data['latestUsers'] ?? [];
    $clientCount = $data['clientCount'] ?? null;
    $dashboardError = $data['dashboardError'] ?? '';
    $clients = $data['clients'] ?? [];
    $client = $data['client'] ?? null;
    $orders = $data['orders'] ?? [];
    $search = $data['search'] ?? '';
    $filter = $data['filter'] ?? '';
    $sort = $data['sort'] ?? 'nom';
    $direction = $data['direction'] ?? 'asc';
    $sortLinks = $data['sortLinks'] ?? [];
    $totalClients = $data['totalClients'] ?? 0;
    $canManageClients = $data['canManageClients'] ?? false;
    $canEditClient = $data['canEditClient'] ?? false;
    $canDeleteClient = $data['canDeleteClient'] ?? false;
    $isUserClientView = $data['isUserClientView'] ?? false;
    $isOwnClientProfile = $data['isOwnClientProfile'] ?? false;
    $formValues = $data['formValues'] ?? [];
    $clientId = $data['clientId'] ?? null;
    $page = $data['page'] ?? 1;
    $totalPages = $data['totalPages'] ?? 1;
    $previousUrl = $data['previousUrl'] ?? null;
    $nextUrl = $data['nextUrl'] ?? null;
    $successMessage = $_SESSION['flash_message'] ?? '';
    unset($_SESSION['flash_message']);

    ob_start();
    if ($error !== '') {
        echo '<div class="alert alert-danger app-alert" role="alert">' . escape($error) . '</div>';
    }
    require dirname(__DIR__) . '/views/' . $viewFile;
    $content = ob_get_clean();

    require dirname(__DIR__) . '/views/layouts/' . $layout . '.php';
}

function renderNotFoundPage(): void
{
    http_response_code(404);
    Flight::app()->response()->status(404);
    renderPage('errors/404.php', 'Page introuvable');
}
