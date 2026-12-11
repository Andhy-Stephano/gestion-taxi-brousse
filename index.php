<?php
// index.php : point d'entree de l'application.

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/app/Database.php';
require __DIR__ . '/app/CustomerHelpers.php';
require __DIR__ . '/app/ProductHelpers.php';
require __DIR__ . '/app/AuthHelpers.php';
require __DIR__ . '/app/Flash.php';
require __DIR__ . '/app/Logger.php';
require __DIR__ . '/app/Mailer.php';
require __DIR__ . '/app/TokenService.php';
require __DIR__ . '/app/EmailVerificationGuard.php';
require __DIR__ . '/app/OrderStatusService.php';
require __DIR__ . '/app/AuditLog.php';

session_start();

// Page d'accueil
Flight::route('GET /', function () {
    Flight::render('home.php', ['title' => 'Accueil']);
});

// Page voyages (liste) - lecture pour les utilisateurs connectés
Flight::route('GET /voyages', function () {
    require_role(['user', 'manager', 'admin']); // vérification du droit (lecture)
    $pdo = Database::getConnection();
    $stmt = $pdo->query("SELECT p.id, c.name AS line_name, p.departure_time, p.price_ariary, p.seats_total
                         FROM product p
                         JOIN category c ON c.id = p.category_id
                         WHERE p.deleted_at IS NULL
                         ORDER BY p.departure_time ASC");
    $products = $stmt->fetchAll();

    Flight::render('voyages.php', [
        'title' => 'Voyages',
        'products' => $products
    ]);
});

// =============================
// Midera - Niveau 2 Etape 1 : création/modification voyage (écriture manager/admin)
// =============================

// Formulaire de création d'un voyage (GET) - réservé manager/admin
Flight::route('GET /voyages/nouveau', function () {
    require_role(['manager', 'admin']); // droit écriture : manager/admin seulement

    $pdo = Database::getConnection();
    $categories = $pdo->query("SELECT id, name FROM category WHERE deleted_at IS NULL ORDER BY name ASC")->fetchAll();

    Flight::render('voyages_form.php', [
        'title' => 'Nouveau voyage',
        'action' => '/voyages',
        'product' => ['category_id' => '', 'departure_time' => '', 'price_ariary' => '', 'seats_total' => ''],
        'categories' => $categories,
        'errors' => [],
        'formToken' => create_form_token()
    ]);
});

// Traitement création d'un voyage (POST)
Flight::route('POST /voyages', function () {
    require_role(['manager', 'admin']); // on vérifie aussi côté POST (sécurité)

    $pdo = Database::getConnection();
    $categories = $pdo->query("SELECT id, name FROM category WHERE deleted_at IS NULL ORDER BY name ASC")->fetchAll();

    $product = [
        'category_id' => trim((string)($_POST['category_id'] ?? '')),
        'departure_time' => trim((string)($_POST['departure_time'] ?? '')),
        'price_ariary' => trim((string)($_POST['price_ariary'] ?? '')),
        'seats_total' => trim((string)($_POST['seats_total'] ?? ''))
    ];

    $token = $_POST['form_token'] ?? '';
    $errors = [];

    if (!check_form_token($token)) {
        $errors[] = "Le formulaire a déjà été envoyé ou la session a expiré. Merci de réessayer.";
    }

    $errors = array_merge($errors, validate_product_input($product));

    // Vérifier que la ligne (category) existe.
    if (empty($errors)) {
        $check = $pdo->prepare("SELECT id FROM category WHERE id = :id AND deleted_at IS NULL");
        $check->execute([':id' => (int)$product['category_id']]);
        if (!$check->fetch()) {
            $errors[] = "La ligne choisie n'existe pas.";
        }
    }

    if (!empty($errors)) {
        Flight::render('voyages_form.php', [
            'title' => 'Nouveau voyage',
            'action' => '/voyages',
            'product' => $product,
            'categories' => $categories,
            'errors' => $errors,
            'formToken' => create_form_token()
        ]);
        return;
    }

    $stmt = $pdo->prepare("INSERT INTO product (category_id, departure_time, price_ariary, seats_total)
                           VALUES (:category_id, :departure_time, :price_ariary, :seats_total)");
    $stmt->execute([
        ':category_id' => (int)$product['category_id'],
        ':departure_time' => normalize_departure_time($product['departure_time']),
        ':price_ariary' => (int)$product['price_ariary'],
        ':seats_total' => (int)$product['seats_total']
    ]);

    Flight::redirect('/voyages');
});

// Formulaire de modification d'un voyage (GET)
Flight::route('GET /voyages/@id:[0-9]+/modifier', function ($id) {
    require_role(['manager', 'admin']); // écriture réservée

    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id, category_id, departure_time, price_ariary, seats_total
                           FROM product
                           WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();

    if (!$product) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Voyage introuvable']);
        return;
    }

    // Conversion pour input datetime-local (YYYY-MM-DDTHH:MM)
    $product['departure_time'] = date('Y-m-d\TH:i', strtotime($product['departure_time']));

    $categories = $pdo->query("SELECT id, name FROM category WHERE deleted_at IS NULL ORDER BY name ASC")->fetchAll();

    Flight::render('voyages_form.php', [
        'title' => 'Modifier le voyage',
        'action' => '/voyages/' . $product['id'] . '/modifier',
        'product' => $product,
        'categories' => $categories,
        'errors' => [],
        'formToken' => create_form_token()
    ]);
});

// Traitement modification d'un voyage (POST)
Flight::route('POST /voyages/@id:[0-9]+/modifier', function ($id) {
    require_role(['manager', 'admin']); // vérification côté POST aussi

    $pdo = Database::getConnection();

    $check = $pdo->prepare("SELECT id FROM product WHERE id = :id AND deleted_at IS NULL");
    $check->execute([':id' => $id]);
    if (!$check->fetch()) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Voyage introuvable']);
        return;
    }

    $product = [
        'id' => (int)$id,
        'category_id' => trim((string)($_POST['category_id'] ?? '')),
        'departure_time' => trim((string)($_POST['departure_time'] ?? '')),
        'price_ariary' => trim((string)($_POST['price_ariary'] ?? '')),
        'seats_total' => trim((string)($_POST['seats_total'] ?? ''))
    ];

    $token = $_POST['form_token'] ?? '';
    $errors = [];

    if (!check_form_token($token)) {
        $errors[] = "Le formulaire a déjà été envoyé ou la session a expiré. Merci de réessayer.";
    }

    $errors = array_merge($errors, validate_product_input($product));

    $categories = $pdo->query("SELECT id, name FROM category WHERE deleted_at IS NULL ORDER BY name ASC")->fetchAll();

    if (empty($errors)) {
        $checkCat = $pdo->prepare("SELECT id FROM category WHERE id = :id AND deleted_at IS NULL");
        $checkCat->execute([':id' => (int)$product['category_id']]);
        if (!$checkCat->fetch()) {
            $errors[] = "La ligne choisie n'existe pas.";
        }
    }

    if (!empty($errors)) {
        Flight::render('voyages_form.php', [
            'title' => 'Modifier le voyage',
            'action' => '/voyages/' . $id . '/modifier',
            'product' => $product,
            'categories' => $categories,
            'errors' => $errors,
            'formToken' => create_form_token()
        ]);
        return;
    }

    $stmt = $pdo->prepare("UPDATE product
                           SET category_id = :category_id,
                               departure_time = :departure_time,
                               price_ariary = :price_ariary,
                               seats_total = :seats_total
                           WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([
        ':category_id' => (int)$product['category_id'],
        ':departure_time' => normalize_departure_time($product['departure_time']),
        ':price_ariary' => (int)$product['price_ariary'],
        ':seats_total' => (int)$product['seats_total'],
        ':id' => $id
    ]);

    Flight::redirect('/voyages');
});

// Liste des passagers avec pagination (GET /passagers?page=1)
Flight::route('GET /passagers', function () {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();

    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    if ($page < 1) {
        $page = 1;
    }

    $perPage = 5;
    $offset = ($page - 1) * $perPage;

    $countStmt = $pdo->query("SELECT COUNT(*) AS total FROM customer WHERE deleted_at IS NULL");
    $total = (int) $countStmt->fetch()['total'];
    $totalPages = max(1, (int) ceil($total / $perPage));

    $stmt = $pdo->prepare("SELECT id, first_name, last_name, phone, email
                           FROM customer
                           WHERE deleted_at IS NULL
                           ORDER BY id DESC
                           LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $customers = $stmt->fetchAll();

    Flight::render('customers_list.php', [
        'title' => 'Passagers',
        'customers' => $customers,
        'page' => $page,
        'totalPages' => $totalPages
    ]);
});

// Detail d'un passager (GET /passagers/@id)
Flight::route('GET /passagers/@id:[0-9]+', function ($id) {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare("SELECT id, first_name, last_name, phone, email, created_at
                           FROM customer
                           WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $id]);
    $customer = $stmt->fetch();

    if (!$customer) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Passager introuvable']);
        return;
    }

    $sql = "SELECT o.id AS order_id, o.order_date, o.status,
                   p.departure_time, p.price_ariary,
                   c.name AS line_name,
                   ol.seats_reserved
            FROM orders o
            JOIN order_line ol ON ol.order_id = o.id
            JOIN product p ON p.id = ol.product_id
            JOIN category c ON c.id = p.category_id
            WHERE o.customer_id = :id AND o.deleted_at IS NULL
            ORDER BY o.order_date DESC";
    $stmt2 = $pdo->prepare($sql);
    $stmt2->execute([':id' => $id]);
    $reservations = $stmt2->fetchAll();

    Flight::render('customers_show.php', [
        'title' => 'Fiche passager',
        'customer' => $customer,
        'reservations' => $reservations
    ]);
});

// Formulaire d'inscription (GET)
Flight::route('GET /inscription', function () {
    Flight::render('register.php', ['title' => 'Inscription', 'errors' => [], 'old' => []]);
});

// Traitement inscription (POST)
Flight::route('POST /inscription', function () {
    $pdo = Database::getConnection();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $errors = [];

    if ($name === '') {
        $errors[] = "Le nom est obligatoire.";
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caracteres.";
    }

    if (empty($errors)) {
        $check = $pdo->prepare("SELECT id FROM user WHERE email = :email");
        $check->execute([':email' => $email]);
        if ($check->fetch()) {
            $errors[] = "Cet email est deja utilise.";
        }
    }

    if (!empty($errors)) {
        Flight::render('register.php', [
            'title' => 'Inscription',
            'errors' => $errors,
            'old' => ['name' => $name, 'email' => $email]
        ]);
        return;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO user (name, email, password_hash, role)
                           VALUES (:name, :email, :password_hash, 'user')");
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':password_hash' => $hash
    ]);

    // Étape 2 (Midera) : créer un jeton de vérification et envoyer le lien.
    $newUserId = (int) $pdo->lastInsertId();
    try {
        $token = TokenService::create($pdo, $newUserId, 'verify', 60 * 24); // 24h
        $link = Mailer::appUrl('/verification-email?token=' . urlencode($token));
        $body = "Bonjour $name,\n\n";
        $body .= "Merci pour votre inscription. Cliquez sur ce lien pour vérifier votre adresse e-mail :\n";
        $body .= $link . "\n\n";
        $body .= "Ce lien expire dans 24 heures et ne peut être utilisé qu'une seule fois.\n";
        Mailer::send($email, 'Vérification de votre adresse e-mail', $body);
    } catch (Throwable $e) {
        app_log('Erreur envoi verification email: ' . $e->getMessage());
        // On ne bloque pas l'inscription ; l'utilisateur pourra demander un renvoi.
    }

    set_flash('success', 'Compte créé. Vérifiez votre e-mail (voir var/mails.log en développement) puis connectez-vous.');
    Flight::redirect('/connexion');
});

// Formulaire connexion (GET)
Flight::route('GET /connexion', function () {
    Flight::render('login.php', ['title' => 'Connexion', 'error' => '']);
});

// Traitement connexion (POST)
Flight::route('POST /connexion', function () {
    $pdo = Database::getConnection();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role FROM user WHERE email = :email AND deleted_at IS NULL");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        // Niveau 3 - Etape 3 (Midera) : journaliser la connexion échouée.
        // IMPORTANT : on ne logue PAS l'e-mail saisi (l'utilisateur peut avoir tapé
        // son mot de passe dans le champ e-mail par erreur). On enregistre juste le fait.
        AuditLog::write('login_failed', 'user', $user['id'] ?? null, 'Echec authentification');

        Flight::render('login.php', [
            'title' => 'Connexion',
            'error' => "Email ou mot de passe incorrect."
        ]);
        return;
    }

    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
    ];

    AuditLog::write('login_success', 'user', (int)$user['id'], 'Connexion réussie');

    set_flash('success', 'Connexion reussie.');
    Flight::redirect('/passagers');
});

// =============================
// CRUD passagers
// =============================

Flight::route('GET /passagers/nouveau', function () {
    require_role(['user', 'manager', 'admin']);
    $formToken = create_form_token();

    Flight::render('customers_form.php', [
        'title' => 'Nouveau passager',
        'action' => '/passagers',
        'customer' => ['first_name' => '', 'last_name' => '', 'phone' => '', 'email' => ''],
        'errors' => [],
        'formToken' => $formToken
    ]);
});

Flight::route('POST /passagers', function () {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();

    $customer = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'email' => trim($_POST['email'] ?? '')
    ];

    $token = $_POST['form_token'] ?? '';
    $errors = [];

    if (!check_form_token($token)) {
        $errors[] = "Le formulaire a deja ete envoye ou la session a expire. Merci de reessayer.";
    }

    $errors = array_merge($errors, validate_customer_input($customer));

    if (!empty($errors)) {
        Flight::render('customers_form.php', [
            'title' => 'Nouveau passager',
            'action' => '/passagers',
            'customer' => $customer,
            'errors' => $errors,
            'formToken' => create_form_token()
        ]);
        return;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO customer (first_name, last_name, phone, email)
                               VALUES (:first_name, :last_name, :phone, :email)");
        $stmt->execute([
            ':first_name' => $customer['first_name'],
            ':last_name' => $customer['last_name'],
            ':phone' => $customer['phone'],
            ':email' => $customer['email'] !== '' ? $customer['email'] : null
        ]);
    } catch (PDOException $e) {
        $errors[] = "Impossible d'enregistrer ce passager. Verifiez que le telephone n'est pas deja utilise.";
        Flight::render('customers_form.php', [
            'title' => 'Nouveau passager',
            'action' => '/passagers',
            'customer' => $customer,
            'errors' => $errors,
            'formToken' => create_form_token()
        ]);
        return;
    }

    set_flash('success', 'Passager ajoute avec succes.');
    Flight::redirect('/passagers');
});

Flight::route('GET /passagers/@id:[0-9]+/modifier', function ($id) {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, phone, email
                           FROM customer
                           WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $id]);
    $customer = $stmt->fetch();

    if (!$customer) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Passager introuvable']);
        return;
    }

    Flight::render('customers_form.php', [
        'title' => 'Modifier le passager',
        'action' => '/passagers/' . $customer['id'] . '/modifier',
        'customer' => $customer,
        'errors' => [],
        'formToken' => create_form_token()
    ]);
});

Flight::route('POST /passagers/@id:[0-9]+/modifier', function ($id) {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();

    $check = $pdo->prepare("SELECT id FROM customer WHERE id = :id AND deleted_at IS NULL");
    $check->execute([':id' => $id]);
    if (!$check->fetch()) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Passager introuvable']);
        return;
    }

    $customer = [
        'id' => (int) $id,
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'email' => trim($_POST['email'] ?? '')
    ];

    $token = $_POST['form_token'] ?? '';
    $errors = [];

    if (!check_form_token($token)) {
        $errors[] = "Le formulaire a deja ete envoye ou la session a expire. Merci de reessayer.";
    }

    $errors = array_merge($errors, validate_customer_input($customer));

    if (!empty($errors)) {
        Flight::render('customers_form.php', [
            'title' => 'Modifier le passager',
            'action' => '/passagers/' . $id . '/modifier',
            'customer' => $customer,
            'errors' => $errors,
            'formToken' => create_form_token()
        ]);
        return;
    }

    try {
        $stmt = $pdo->prepare("UPDATE customer
                               SET first_name = :first_name,
                                   last_name = :last_name,
                                   phone = :phone,
                                   email = :email
                               WHERE id = :id AND deleted_at IS NULL");
        $stmt->execute([
            ':first_name' => $customer['first_name'],
            ':last_name' => $customer['last_name'],
            ':phone' => $customer['phone'],
            ':email' => $customer['email'] !== '' ? $customer['email'] : null,
            ':id' => $id
        ]);
    } catch (PDOException $e) {
        $errors[] = "Impossible de modifier ce passager. Verifiez que le telephone n'est pas deja utilise.";
        Flight::render('customers_form.php', [
            'title' => 'Modifier le passager',
            'action' => '/passagers/' . $id . '/modifier',
            'customer' => $customer,
            'errors' => $errors,
            'formToken' => create_form_token()
        ]);
        return;
    }

    set_flash('success', 'Passager modifie avec succes.');
    Flight::redirect('/passagers/' . $id);
});

Flight::route('GET /passagers/@id:[0-9]+/supprimer', function ($id) {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id, first_name, last_name
                           FROM customer
                           WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $id]);
    $customer = $stmt->fetch();

    if (!$customer) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Passager introuvable']);
        return;
    }

    Flight::render('customers_delete.php', [
        'title' => 'Supprimer le passager',
        'customer' => $customer,
        'formToken' => create_form_token()
    ]);
});

Flight::route('POST /passagers/@id:[0-9]+/supprimer', function ($id) {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();
    $token = $_POST['form_token'] ?? '';

    if (!check_form_token($token)) {
        set_flash('error', "Action invalide ou session expiree. Merci de reessayer.");
        Flight::redirect('/passagers');
        return;
    }

    $stmt = $pdo->prepare("UPDATE customer
                           SET deleted_at = CURRENT_TIMESTAMP
                           WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $id]);

    // Niveau 3 - Etape 3 (Midera) : journaliser la suppression logique
    AuditLog::write('customer_soft_delete', 'customer', (int)$id, 'Suppression logique du passager');

    set_flash('success', 'Passager supprime avec succes.');
    Flight::redirect('/passagers');
});

// =============================
// Deconnexion et controle des roles
// =============================

Flight::route('POST /deconnexion', function () {
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    session_start();
    set_flash('success', 'Vous etes deconnecte.');
    Flight::redirect('/connexion');
});

// Midera - Etape 6 : tableau de bord (requêtes + période)
Flight::route('GET /gestion', function () {
    require_role(['manager', 'admin']);
    $pdo = Database::getConnection();

    $period = $_GET['period'] ?? 'today';
    $allowed = ['today', '7days', '30days'];
    if (!in_array($period, $allowed, true)) {
        $period = 'today';
    }

    // Période choisie
    if ($period === 'today') {
        $dateFrom = date('Y-m-d 00:00:00');
        $periodLabel = "aujourd'hui";
    } elseif ($period === '7days') {
        $dateFrom = date('Y-m-d 00:00:00', strtotime('-6 days'));
        $periodLabel = '7 derniers jours';
    } else {
        $dateFrom = date('Y-m-d 00:00:00', strtotime('-29 days'));
        $periodLabel = '30 derniers jours';
    }
    $dateTo = date('Y-m-d 23:59:59');

    // Réservations du jour (non supprimées)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders
                           WHERE deleted_at IS NULL
                             AND date(order_date) = date('now')");
    $stmt->execute();
    $reservationsToday = (int)$stmt->fetchColumn();

    // Chiffre d'affaires sur la période
    // On compte seulement les réservations confirmées/validées/livrées (pas draft/pending/cancelled)
    // et non supprimées, pour ne pas compter des réservations annulées.
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(ol.seats_reserved * ol.unit_price_ariary), 0)
                           FROM orders o
                           JOIN order_line ol ON ol.order_id = o.id
                           WHERE o.deleted_at IS NULL
                             AND o.status IN ('confirmed', 'validated', 'delivered')
                             AND o.order_date BETWEEN :dateFrom AND :dateTo");
    $stmt->execute([':dateFrom' => $dateFrom, ':dateTo' => $dateTo]);
    $revenue = (int)$stmt->fetchColumn();

    // Réservations en attente (non supprimées)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders
                           WHERE deleted_at IS NULL
                             AND status IN ('pending', 'draft')");
    $stmt->execute();
    $pendingCount = (int)$stmt->fetchColumn();

    Flight::render('dashboard.php', [
        'title' => 'Tableau de bord',
        'period' => $period,
        'periodLabel' => $periodLabel,
        'reservationsToday' => $reservationsToday,
        'revenue' => $revenue,
        'pendingCount' => $pendingCount
    ]);
});

Flight::route('GET /admin', function () {
    require_role(['admin']);
    echo '<h1>Espace administration</h1><p>Page reservee a l\'administrateur.</p><p><a href="/">Accueil</a></p>';
});

// =============================
// Niveau 3 - Etape 1 (Midera) : nouveau mot de passe + limite de demandes
// =============================

// Page demande de réinitialisation (Andhy étape 1 crée la page ; la limite 3/15 min est la partie Midera)
Flight::route('GET /mot-de-passe-oublie', function () {
    Flight::render('reset_password_request.php', [
        'title' => 'Mot de passe oublié',
        'message' => ''
    ]);
});

Flight::route('POST /mot-de-passe-oublie', function () {
    $pdo = Database::getConnection();
    $email = trim($_POST['email'] ?? '');

    // Message identique dans tous les cas (ne révèle pas si l'e-mail existe).
    $genericMessage = "Si cette adresse existe, un lien de réinitialisation a été envoyé.";

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        // Limite Midera : 3 demandes maximum par adresse et par 15 minutes.
        $recent = TokenService::countRecentRequests($pdo, $email, 'reset', 15);
        if ($recent < 3) {
            $stmt = $pdo->prepare("SELECT id, name FROM user WHERE email = :email AND deleted_at IS NULL");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user) {
                try {
                    $token = TokenService::create($pdo, (int)$user['id'], 'reset', 30); // 30 minutes
                    $link = Mailer::appUrl('/reinitialiser-mot-de-passe?token=' . urlencode($token));
                    $body = "Bonjour {$user['name']},\n\n";
                    $body .= "Vous avez demandé la réinitialisation de votre mot de passe.\n";
                    $body .= "Lien : $link\n\n";
                    $body .= "Ce lien expire dans 30 minutes et ne peut être utilisé qu'une seule fois.\n";
                    $body .= "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.\n";
                    Mailer::send($email, 'Réinitialisation du mot de passe', $body);
                } catch (Throwable $e) {
                    app_log('Erreur reset password mail: ' . $e->getMessage());
                }
            }
        }
        // Si limite atteinte ou e-mail inconnu : on affiche quand même le même message.
    }

    Flight::render('reset_password_request.php', [
        'title' => 'Mot de passe oublié',
        'message' => $genericMessage
    ]);
});

// Page de saisie du nouveau mot de passe (lien reçu par e-mail) - Midera
Flight::route('GET /reinitialiser-mot-de-passe', function () {
    $token = $_GET['token'] ?? '';
    Flight::render('reset_password_form.php', [
        'title' => 'Nouveau mot de passe',
        'token' => $token,
        'errors' => []
    ]);
});

// Traitement nouveau mot de passe - Midera
Flight::route('POST /reinitialiser-mot-de-passe', function () {
    $pdo = Database::getConnection();
    $token = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';
    $errors = [];

    if (strlen($password) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
    }
    if ($password !== $passwordConfirm) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }

    // Vérifier le jeton (inconnu / expiré / déjà utilisé => refusé)
    $tokenRow = null;
    if (empty($errors)) {
        $tokenRow = TokenService::findValid($pdo, $token, 'reset');
        if (!$tokenRow) {
            $errors[] = "Ce lien est invalide, expiré ou déjà utilisé. Faites une nouvelle demande.";
        }
    }

    if (!empty($errors)) {
        Flight::render('reset_password_form.php', [
            'title' => 'Nouveau mot de passe',
            'token' => $token,
            'errors' => $errors
        ]);
        return;
    }

    // Succès : mettre à jour le mot de passe puis marquer le jeton utilisé.
    // Le jeton ne doit servir qu'une seule fois.
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE user SET password_hash = :password_hash WHERE id = :id");
    $stmt->execute([
        ':password_hash' => $passwordHash,
        ':id' => $tokenRow['user_id']
    ]);

    TokenService::markUsed($pdo, (int)$tokenRow['id']);

    set_flash('success', 'Mot de passe modifié. Vous pouvez vous connecter.');
    Flight::redirect('/connexion');
});

// =============================
// Niveau 3 - Etape 2 (Midera) : vérification e-mail
// =============================

// Validation du lien de vérification
Flight::route('GET /verification-email', function () {
    $pdo = Database::getConnection();
    $token = $_GET['token'] ?? '';

    $tokenRow = TokenService::findValid($pdo, $token, 'verify');
    if (!$tokenRow) {
        set_flash('error', "Lien de vérification invalide, expiré ou déjà utilisé.");
        Flight::redirect('/connexion');
        return;
    }

    // Marquer l'e-mail comme vérifié + marquer le jeton utilisé
    $stmt = $pdo->prepare("UPDATE user SET email_verified_at = :verified_at WHERE id = :id AND email_verified_at IS NULL");
    $stmt->execute([
        ':verified_at' => date('Y-m-d H:i:s'),
        ':id' => $tokenRow['user_id']
    ]);
    TokenService::markUsed($pdo, (int)$tokenRow['id']);

    set_flash('success', 'Adresse e-mail vérifiée. Vous pouvez utiliser toutes les fonctions.');
    Flight::redirect('/connexion');
});

// Page de renvoi du lien
Flight::route('GET /verification-email/renvoyer', function () {
    Flight::render('resend_verification.php', [
        'title' => 'Renvoyer la vérification',
        'message' => '',
        'old' => ['email' => '']
    ]);
});

Flight::route('POST /verification-email/renvoyer', function () {
    $pdo = Database::getConnection();
    $email = trim($_POST['email'] ?? '');
    $message = "Si un compte correspond à cette adresse, un lien de vérification a été envoyé.";

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("SELECT id, name, email_verified_at FROM user WHERE email = :email AND deleted_at IS NULL");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && empty($user['email_verified_at'])) {
            try {
                $token = TokenService::create($pdo, (int)$user['id'], 'verify', 60 * 24);
                $link = Mailer::appUrl('/verification-email?token=' . urlencode($token));
                $body = "Bonjour {$user['name']},\n\nVoici votre lien de vérification :\n$link\n\nCe lien expire dans 24 heures.\n";
                Mailer::send($email, 'Vérification de votre adresse e-mail', $body);
            } catch (Throwable $e) {
                app_log('Erreur renvoi verification: ' . $e->getMessage());
            }
        }
    }

    Flight::render('resend_verification.php', [
        'title' => 'Renvoyer la vérification',
        'message' => $message,
        'old' => ['email' => $email]
    ]);
});

// =============================
// Niveau 3 - Etape 4 (Midera) : changement de statut + historique (transaction)
// =============================
Flight::route('POST /reservations/@id:[0-9]+/statut', function ($id) {
    require_role(['user', 'manager', 'admin']);
    // Etape 2 (Midera) : un utilisateur non vérifié ne peut pas modifier une réservation.
    require_verified_email();

    $pdo = Database::getConnection();
    $newStatus = trim($_POST['status'] ?? '');
    $user = $_SESSION['user'] ?? null;

    try {
        // Le contrôle de transition + mise à jour + historique se fait dans UNE transaction.
        OrderStatusService::changeStatus($pdo, (int)$id, $newStatus, $user);
        AuditLog::write('order_status_changed', 'order', (int)$id, 'Nouveau statut: ' . $newStatus);
        set_flash('success', 'Statut de la réservation mis à jour.');
    } catch (Throwable $e) {
        app_log('Status change error: ' . $e->getMessage());
        set_flash('error', $e->getMessage());
    }

    // Retour à la page détail si elle existe, sinon accueil.
    $back = $_POST['back'] ?? '/gestion';
    Flight::redirect($back);
});

// =============================
// Niveau 3 - Etape 3 (Midera) : changement de rôle (journalisé)
// =============================
Flight::route('POST /admin/utilisateurs/@id:[0-9]+/role', function ($id) {
    require_role(['admin']);
    $pdo = Database::getConnection();
    $newRole = $_POST['role'] ?? '';
    $allowed = ['user', 'manager', 'admin'];

    if (!in_array($newRole, $allowed, true)) {
        set_flash('error', 'Rôle invalide.');
        Flight::redirect('/admin/journal');
        return;
    }

    $stmt = $pdo->prepare("SELECT id, role FROM user WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $id]);
    $target = $stmt->fetch();
    if (!$target) {
        set_flash('error', 'Utilisateur introuvable.');
        Flight::redirect('/admin/journal');
        return;
    }

    $oldRole = $target['role'];
    if ($oldRole !== $newRole) {
        $upd = $pdo->prepare("UPDATE user SET role = :role WHERE id = :id");
        $upd->execute([':role' => $newRole, ':id' => $id]);
        // Journal : ne jamais mettre de mot de passe / jeton ; on logue seulement l'action.
        AuditLog::write('role_changed', 'user', (int)$id, "Role: $oldRole -> $newRole");
    }

    set_flash('success', 'Rôle mis à jour.');
    Flight::redirect('/admin/journal');
});

// =============================
// Midera - Etape 5 : suppression définitive (admin) + règle données liées
// =============================

// Confirmation suppression définitive passager (admin)
Flight::route('GET /passagers/@id:[0-9]+/supprimer-definitif', function ($id) {
    require_role(['admin']);
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id, first_name, last_name FROM customer WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $customer = $stmt->fetch();
    if (!$customer) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Passager introuvable']);
        return;
    }
    Flight::render('customers_hard_delete.php', [
        'title' => 'Suppression définitive',
        'customer' => $customer,
        'formToken' => create_form_token()
    ]);
});

// Traitement suppression définitive passager (admin)
Flight::route('POST /passagers/@id:[0-9]+/supprimer-definitif', function ($id) {
    require_role(['admin']);
    $pdo = Database::getConnection();
    $token = $_POST['form_token'] ?? '';
    if (!check_form_token($token)) {
        set_flash('error', "Action invalide ou session expirée. Merci de réessayer.");
        Flight::redirect('/passagers/' . $id);
        return;
    }

    // Règle choisie : blocage si des réservations existent (garde l'historique).
    $checkOrders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = :id");
    $checkOrders->execute([':id' => $id]);
    if ((int)$checkOrders->fetchColumn() > 0) {
        set_flash('error', "Suppression définitive impossible : ce passager a des réservations liées.");
        Flight::redirect('/passagers/' . $id);
        return;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM customer WHERE id = :id");
        $stmt->execute([':id' => $id]);

        // Niveau 3 - Etape 3 (Midera) : journaliser la suppression définitive
        AuditLog::write('customer_hard_delete', 'customer', (int)$id, 'Suppression définitive du passager');

        set_flash('success', 'Passager supprimé définitivement.');
        Flight::redirect('/passagers');
    } catch (PDOException $e) {
        app_log('Hard delete customer: ' . $e->getMessage());
        set_flash('error', "Une erreur est survenue. La suppression n'a pas été effectuée.");
        Flight::redirect('/passagers/' . $id);
    }
});

// Confirmation suppression définitive voyage (admin)
Flight::route('GET /voyages/@id:[0-9]+/supprimer-definitif', function ($id) {
    require_role(['admin']);
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT p.id, p.departure_time, c.name AS line_name
                           FROM product p JOIN category c ON c.id = p.category_id
                           WHERE p.id = :id");
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();
    if (!$product) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Voyage introuvable']);
        return;
    }
    Flight::render('voyages_hard_delete.php', [
        'title' => 'Suppression définitive',
        'product' => $product,
        'formToken' => create_form_token()
    ]);
});

// Traitement suppression définitive voyage (admin)
Flight::route('POST /voyages/@id:[0-9]+/supprimer-definitif', function ($id) {
    require_role(['admin']);
    $pdo = Database::getConnection();
    $token = $_POST['form_token'] ?? '';
    if (!check_form_token($token)) {
        set_flash('error', "Action invalide ou session expirée. Merci de réessayer.");
        Flight::redirect('/voyages');
        return;
    }

    // Blocage si des lignes de réservation existent.
    $checkLines = $pdo->prepare("SELECT COUNT(*) FROM order_line WHERE product_id = :id");
    $checkLines->execute([':id' => $id]);
    if ((int)$checkLines->fetchColumn() > 0) {
        set_flash('error', "Suppression définitive impossible : ce voyage est utilisé dans des réservations.");
        Flight::redirect('/voyages');
        return;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM product WHERE id = :id");
        $stmt->execute([':id' => $id]);

        // Niveau 3 - Etape 3 (Midera) : journaliser la suppression définitive
        AuditLog::write('product_hard_delete', 'product', (int)$id, 'Suppression définitive du voyage');

        set_flash('success', 'Voyage supprimé définitivement.');
        Flight::redirect('/voyages');
    } catch (PDOException $e) {
        app_log('Hard delete product: ' . $e->getMessage());
        set_flash('error', "Une erreur est survenue. La suppression n'a pas été effectuée.");
        Flight::redirect('/voyages');
    }
});

// =============================
// Niveau 3 Partie 2 - Etape 1 (Midera) : corbeille + restauration
// =============================

Flight::route('GET /corbeille', function () {
    require_role(['manager', 'admin']);
    $pdo = Database::getConnection();

    // Pagination simple côté serveur
    $page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) { $page = 1; }
    $perPage = 10;
    $offset = ($page - 1) * $perPage;

    // Compter le total (pour la pagination)
    $countCustomers = (int)$pdo->query("SELECT COUNT(*) FROM customer WHERE deleted_at IS NOT NULL")->fetchColumn();
    $countProducts  = (int)$pdo->query("SELECT COUNT(*) FROM product WHERE deleted_at IS NOT NULL")->fetchColumn();
    $countOrders    = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE deleted_at IS NOT NULL")->fetchColumn();
    $totalItems = $countCustomers + $countProducts + $countOrders;
    $totalPages = max(1, (int)ceil($totalItems / $perPage));

    // Listes des éléments supprimés (deleted_at rempli)
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, phone, deleted_at
                           FROM customer
                           WHERE deleted_at IS NOT NULL
                           ORDER BY deleted_at DESC
                           LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $customers = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT p.id, p.departure_time, p.deleted_at, c.name AS line_name
                           FROM product p
                           LEFT JOIN category c ON c.id = p.category_id
                           WHERE p.deleted_at IS NOT NULL
                           ORDER BY p.deleted_at DESC
                           LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $products = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT o.id, o.order_date, o.status, o.deleted_at,
                                  cu.first_name, cu.last_name
                           FROM orders o
                           LEFT JOIN customer cu ON cu.id = o.customer_id
                           WHERE o.deleted_at IS NOT NULL
                           ORDER BY o.deleted_at DESC
                           LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $orders = $stmt->fetchAll();

    Flight::render('trash.php', [
        'title' => 'Corbeille',
        'customers' => $customers,
        'products' => $products,
        'orders' => $orders,
        'page' => $page,
        'totalPages' => $totalPages,
        'formToken' => create_form_token()
    ]);
});

Flight::route('POST /corbeille/restaurer', function () {
    require_role(['manager', 'admin']);
    $pdo = Database::getConnection();

    $token = $_POST['form_token'] ?? '';
    if (!check_form_token($token)) {
        set_flash('error', "Action invalide ou session expirée. Merci de réessayer.");
        Flight::redirect('/corbeille');
        return;
    }

    // Liste blanche : on n'accepte que ces types (évite d'injecter un nom de table)
    $type = $_POST['type'] ?? '';
    $id = $_POST['id'] ?? '';
    $allowed = [
        'customer' => 'customer',
        'product'  => 'product',
        'order'    => 'orders'
    ];

    if (!isset($allowed[$type]) || !ctype_digit((string)$id)) {
        set_flash('error', "Demande de restauration invalide.");
        Flight::redirect('/corbeille');
        return;
    }

    $table = $allowed[$type];

    // Règle choisie (simple) : restaurer seulement l'élément demandé.
    // Si le parent est supprimé (ex: client supprimé mais réservation restaurée), la donnée reste cohérente en base
    // mais peut ne pas apparaître dans certaines listes : il faut restaurer le parent séparément.
    $stmt = $pdo->prepare("UPDATE $table SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL");
    $stmt->execute([':id' => (int)$id]);

    AuditLog::write('restore', $type, (int)$id, 'Restauration depuis la corbeille');

    set_flash('success', "Élément restauré.");
    Flight::redirect('/corbeille');
});

Flight::map('notFound', function () {
    Flight::response()->status(404);
    Flight::render('404.php', ['title' => 'Page introuvable']);
});

Flight::start();
