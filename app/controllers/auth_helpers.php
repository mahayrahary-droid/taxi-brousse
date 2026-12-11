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

function appLanguage(): string
{
    return $GLOBALS['app_language'] ?? 'fr';
}

function tr(string $key, array $replacements = []): string
{
    static $dictionaries = [
        'fr' => [
            'nav.menu' => 'Menu',
            'nav.home' => 'Accueil',
            'nav.dashboard' => 'Tableau de bord',
            'nav.profile' => 'Mon profil',
            'nav.preferences' => 'Préférences',
            'nav.managers' => 'Gestionnaires',
            'nav.users' => 'Utilisateurs',
            'nav.journal' => 'Journal',
            'nav.trash' => 'Corbeille',
            'nav.clients' => 'Clients',
            'nav.trips' => 'Voyages',
            'nav.categories' => 'Catégories',
            'nav.orders' => 'Réservations',
            'nav.my_orders' => 'Mes réservations',
            'nav.logout' => 'Se déconnecter',
            'topbar.secure' => 'Espace sécurisé',
            'footer.manager' => 'TaxiBrousse Manager',
            'footer.coop' => 'Gestion coopérative',
            'footer.madagascar' => 'Madagascar',
            'dashboard.eyebrow' => 'Votre espace',
            'dashboard.greeting' => 'Bonjour, {name}',
            'dashboard.subtitle_manager' => 'Voici le suivi de la coopérative.',
            'dashboard.subtitle_admin' => 'Voici la vue globale de la coopérative.',
            'dashboard.alerts_title' => 'Alertes',
            'dashboard.alerts_note' => 'Signaux calculés depuis la base de données.',
            'dashboard.no_alerts' => 'Aucune alerte : stocks et échéances sont sous contrôle.',
            'dashboard.alert_stock_title' => 'Stock bas',
            'dashboard.alert_stock_text' => '{count} voyage(s) ont moins de 25 % de places restantes.',
            'dashboard.alert_stock_link' => 'Voir les voyages concernés',
            'dashboard.alert_late_title' => 'Commandes en retard',
            'dashboard.alert_late_text' => '{count} commande(s) impayée(s) ont dépassé leur échéance.',
            'dashboard.alert_late_link' => 'Voir les commandes en retard',
            'dashboard.notifications_off' => 'Les notifications sont désactivées.',
            'dashboard.notifications_off_link' => 'Gérer mes préférences',
            'dashboard.stats_title' => 'Indicateurs de la coopérative',
            'dashboard.stats_note' => 'Les montants sont calculés depuis les lignes des commandes; aucun paiement n’est enregistré.',
            'dashboard.clients' => 'Clients enregistrés',
            'dashboard.clients_note' => 'Fiches clients',
            'dashboard.orders_today' => 'Commandes aujourd’hui',
            'dashboard.orders_today_link' => 'Consulter les commandes',
            'dashboard.pending' => 'En attente',
            'dashboard.pending_link' => 'Voir les commandes en attente',
            'dashboard.confirmed_value' => 'Valeur des commandes confirmées',
            'dashboard.confirmed_note' => 'Montant commandé, pas un montant encaissé',
            'dashboard.chart_title' => 'Commandes des sept derniers jours',
            'dashboard.chart_note' => 'Nombre de commandes créées chaque jour.',
            'dashboard.no_order_days' => 'Aucune commande au cours des sept derniers jours.',
            'dashboard.accounts_title' => 'Comptes récents',
            'dashboard.accounts_note' => 'Les dix derniers comptes créés.',
            'dashboard.accounts_link' => 'Gestion des comptes',
            'dashboard.role_administrateur' => 'Administrateur',
            'dashboard.role_gestionnaire' => 'Gestionnaire',
            'dashboard.role_utilisateur' => 'Utilisateur',
            'prefs.eyebrow' => 'Paramètres',
            'prefs.title' => 'Préférences',
            'prefs.subtitle' => 'Ces préférences sont enregistrées sur le serveur et retrouvées à chaque connexion, même depuis un autre navigateur.',
            'prefs.language' => 'Langue de l’interface',
            'prefs.language_help' => 'Les libellés principaux (navigation et tableau de bord) utilisent cette langue.',
            'prefs.notifications' => 'Afficher les alertes du tableau de bord',
            'prefs.notifications_help' => 'Désactivez cette option pour masquer les alertes de stock bas et de retard.',
            'prefs.save' => 'Enregistrer les préférences',
            'prefs.saved' => 'Votre préférence de langue et de notifications est enregistrée.',
        ],
        'mg' => [
            'nav.menu' => 'Menio',
            'nav.home' => 'Fandraisana',
            'nav.dashboard' => 'Tabilao fanaraha-maso',
            'nav.profile' => 'Ny momba ahy',
            'nav.preferences' => 'Safidy',
            'nav.managers' => 'Mpitantana',
            'nav.users' => 'Mpampiasa',
            'nav.journal' => 'Diary',
            'nav.trash' => 'Fako',
            'nav.clients' => 'Mpanjifa',
            'nav.trips' => 'Dia',
            'nav.categories' => 'Sokajy',
            'nav.orders' => 'Fandefasana',
            'nav.my_orders' => 'Ny fandefasako',
            'nav.logout' => 'Hiala',
            'topbar.secure' => 'Toerana voafaritra',
            'footer.manager' => 'TaxiBrousse Manager',
            'footer.coop' => 'Fitantanana kaoperativa',
            'footer.madagascar' => 'Madagasikara',
            'dashboard.eyebrow' => 'Ny sehatrao',
            'dashboard.greeting' => 'Salama, {name}',
            'dashboard.subtitle_manager' => 'Ity ny fanaraha-maso ny kaoperativa.',
            'dashboard.subtitle_admin' => 'Ity ny topi-maso ankapobeny ny kaoperativa.',
            'dashboard.alerts_title' => 'Fampitandremana',
            'dashboard.alerts_note' => 'Kajy avy ao amin’ny tahiry.',
            'dashboard.no_alerts' => 'Tsy misy fampitandremana : tsara ny tahiry sy ny fetra.',
            'dashboard.alert_stock_title' => 'Tahiry ambany',
            'dashboard.alert_stock_text' => '{count} dia manana latsaky ny 25 % seza sisa.',
            'dashboard.alert_stock_link' => 'Hijery ireo dia voakasik’izany',
            'dashboard.alert_late_title' => 'Fandefasana tara',
            'dashboard.alert_late_text' => '{count} fandefasana tsy voaloa no nihoatra ny fetra.',
            'dashboard.alert_late_link' => 'Hijery ny fandefasana tara',
            'dashboard.notifications_off' => 'Ny fampandrenesana dia vonoina.',
            'dashboard.notifications_off_link' => 'Hikirakira ny safidiko',
            'dashboard.stats_title' => 'Fepetra fanondroana ny kaoperativa',
            'dashboard.stats_note' => 'Ny vola dia kajy avy amin’ny andalana fandefasana; tsy misy fandoavana voarakitra.',
            'dashboard.clients' => 'Mpanjifa voasoratra',
            'dashboard.clients_note' => 'Karatra mpanjifa',
            'dashboard.orders_today' => 'Fandefasana anio',
            'dashboard.orders_today_link' => 'Hijery ny fandefasana',
            'dashboard.pending' => 'Miandry',
            'dashboard.pending_link' => 'Hijery ny fandefasana miandry',
            'dashboard.confirmed_value' => 'Lanjan’ny fandefasana voamarina',
            'dashboard.confirmed_note' => 'Vola nangatahana, tsy vola voaray',
            'dashboard.chart_title' => 'Fandefasana tao anatin’ny fito andro',
            'dashboard.chart_note' => 'Isan’ny fandefasana noforonina isan’andro.',
            'dashboard.no_order_days' => 'Tsy misy fandefasana tao anatin’ny fito andro.',
            'dashboard.accounts_title' => 'Kaonty vao haingana',
            'dashboard.accounts_note' => 'Ny folo kaonty farany noforonina.',
            'dashboard.accounts_link' => 'Fitantanana kaonty',
            'dashboard.role_administrateur' => 'Mpitantana ambony',
            'dashboard.role_gestionnaire' => 'Mpitantana',
            'dashboard.role_utilisateur' => 'Mpampiasa',
            'prefs.eyebrow' => 'Fikirana',
            'prefs.title' => 'Safidy',
            'prefs.subtitle' => 'Ireo safidy ireo dia voatahiry ao amin’ny lohamilina ary hita amin’ny fidirana manaraka, na amin’ny mpitety hafa aza.',
            'prefs.language' => 'Fitenin’ny sehatra',
            'prefs.language_help' => 'Ny teny lehibe (fitetezana sy tabilao) dia mampiasa io fiteny io.',
            'prefs.notifications' => 'Asehoy ny fampitandremana ao amin’ny tabilao',
            'prefs.notifications_help' => 'Vonoina ity safidy ity raha te-hanafina ny fampitandremana tahiry sy tara.',
            'prefs.save' => 'Tehirizo ny safidy',
            'prefs.saved' => 'Voatahiry ny safidy fiteny sy fampandrenesana.',
        ],
    ];

    $language = appLanguage();
    $text = $dictionaries[$language][$key]
        ?? $dictionaries['fr'][$key]
        ?? $key;

    return $replacements
        ? strtr($text, $replacements)
        : $text;
}

function renderPage(string $viewFile, string $pageTitle, string $layout = 'main', array $data = []): void
{
    $user = currentUser();
    $csrfToken = csrfToken();
    $preferences = $data['preferences'] ?? ($user
        ? Preference::get(Flight::app()->get('db'), (int) $user['id'])
        : Preference::defaults());
    $language = $preferences['langue'];
    $GLOBALS['app_language'] = $language;
    $dashboardAlerts = $data['dashboardAlerts'] ?? [];
    $formToken = $data['formToken'] ?? '';
    $stockFilter = $data['stockFilter'] ?? '';
    $error = $data['error'] ?? '';
    $latestUsers = $data['latestUsers'] ?? [];
    $clientCount = $data['clientCount'] ?? null;
    $dashboardError = $data['dashboardError'] ?? '';
    $dashboardMetrics = $data['dashboardMetrics'] ?? [];
    $clients = $data['clients'] ?? [];
    $categories = $data['categories'] ?? [];
    $category = $data['category'] ?? null;
    $categoryProducts = $data['categoryProducts'] ?? [];
    $products = $data['products'] ?? [];
    $product = $data['product'] ?? null;
    $client = $data['client'] ?? null;
    $orders = $data['orders'] ?? [];
    $order = $data['order'] ?? null;
    $orderLines = $data['orderLines'] ?? [];
    $payment = $data['payment'] ?? null;
    $receipt = $data['receipt'] ?? null;
    $paymentStatus = $data['paymentStatus'] ?? '';
    $isPaymentLate = $data['isPaymentLate'] ?? false;
    $orderStatuses = $data['orderStatuses'] ?? [];
    $orderLineCount = $data['orderLineCount'] ?? 0;
    $trashedClients = $data['trashedClients'] ?? [];
    $trashedProducts = $data['trashedProducts'] ?? [];
    $auditEntries = $data['auditEntries'] ?? [];
    $auditTotal = $data['auditTotal'] ?? 0;
    $auditActions = $data['auditActions'] ?? [];
    $auditActors = $data['auditActors'] ?? [];
    $auditActionFilter = $data['auditActionFilter'] ?? '';
    $auditActorFilter = $data['auditActorFilter'] ?? '';
    $auditDateFilter = $data['auditDateFilter'] ?? '';
    $statusHistory = $data['statusHistory'] ?? [];
    $availableSeatsByProduct = $data['availableSeatsByProduct'] ?? [];
    $search = $data['search'] ?? '';
    $filter = $data['filter'] ?? '';
    $sort = $data['sort'] ?? 'nom';
    $direction = $data['direction'] ?? 'asc';
    $sortLinks = $data['sortLinks'] ?? [];
    $totalClients = $data['totalClients'] ?? 0;
    $total = $data['total'] ?? 0;
    $canManageClients = $data['canManageClients'] ?? false;
    $canEditClient = $data['canEditClient'] ?? false;
    $canDeleteClient = $data['canDeleteClient'] ?? false;
    $isUserClientView = $data['isUserClientView'] ?? false;
    $isOwnClientProfile = $data['isOwnClientProfile'] ?? false;
    $formValues = $data['formValues'] ?? [];
    $clientId = $data['clientId'] ?? null;
    $categoryId = $data['categoryId'] ?? null;
    $productId = $data['productId'] ?? null;
    $orderId = $data['orderId'] ?? null;
    $dateFrom = $data['dateFrom'] ?? '';
    $dateTo = $data['dateTo'] ?? '';
    $selectedCategoryId = $data['selectedCategoryId'] ?? null;
    $productStatus = $data['productStatus'] ?? '';
    $canManageCatalog = $data['canManageCatalog'] ?? false;
    $canManageOrders = $data['canManageOrders'] ?? false;
    $canEditOrder = $data['canEditOrder'] ?? false;
    $canRecordPayment = $data['canRecordPayment'] ?? false;
    $canCancelOrder = $data['canCancelOrder'] ?? false;
    $paymentFilter = $data['paymentFilter'] ?? '';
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

function passwordResetLink(string $token): string
{
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $scheme = $secure ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host . '/reinitialiser-mot-de-passe/' . rawurlencode($token);
}

function sendPasswordResetLink(string $email, string $link): void
{
    $path = dirname(__DIR__, 2) . '/storage/mails.log';
    $directory = dirname($path);
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }

    $entry = sprintf(
        "[%s] Destinataire : %s\nLien de réinitialisation : %s\n\n",
        DateMetier::nowForDatabase(),
        $email,
        $link
    );
    file_put_contents($path, $entry, FILE_APPEND | LOCK_EX);
}
