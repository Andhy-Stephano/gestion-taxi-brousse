<?php
// index.php : point d'entree de l'application.

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/app/Database.php';
require __DIR__ . '/app/CustomerHelpers.php';
require __DIR__ . '/app/ProductHelpers.php';
require __DIR__ . '/app/AuthHelpers.php';
require __DIR__ . '/app/Flash.php';


session_start();

// Page d'accueil
Flight::route('GET /', function () {
    Flight::render('home.php', ['title' => 'Accueil']);
});

// Page voyages (liste) - lecture pour les utilisateurs connectés
Flight::route('GET /voyages', function () {
    require_role(['user', 'manager', 'admin']); // vérification du droit (lecture)
    $pdo = Database::getConnection();
    $stmt = $pdo->query("SELECT p.id, c.name AS line_name, c.departure_city, c.arrival_city, p.departure_time, p.price_ariary, p.seats_total
                         FROM product p
                         JOIN category c ON c.id = p.category_id
                         WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
                         ORDER BY p.departure_time ASC");
    $products = $stmt->fetchAll();

    Flight::render('voyages.php', [
        'title' => 'Voyages',
        'products' => $products
    ]);
});

// Detail d'un voyage (Andhy - Niveau 2 Etape 1) : 404 si l'identifiant n'existe pas.
Flight::route('GET /voyages/@id:[0-9]+', function ($id) {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();

    $sql = "SELECT p.id, p.departure_time, p.price_ariary, p.seats_total, p.created_at,
                   c.name AS line_name, c.departure_city, c.arrival_city
            FROM product p
            JOIN category c ON c.id = p.category_id
            WHERE p.id = :id AND p.deleted_at IS NULL AND c.deleted_at IS NULL";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();

    if (!$product) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Voyage introuvable']);
        return;
    }

    $product['seats_available'] = available_seats($pdo, (int)$product['id'], (int)$product['seats_total']);

    Flight::render('voyage_show.php', [
        'title' => 'Detail du voyage',
        'product' => $product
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
        $errors['form_token'] = "Le formulaire a deja ete envoye ou la session a expire. Merci de reessayer.";
    }

    $errors = array_merge($errors, validate_product_input($product));

    // Verifier que la ligne (category) existe.
    if (empty($errors)) {
        $check = $pdo->prepare("SELECT id FROM category WHERE id = :id AND deleted_at IS NULL");
        $check->execute([':id' => (int)$product['category_id']]);
        if (!$check->fetch()) {
            $errors['category_id'] = "La ligne choisie n'existe pas.";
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
        $errors['form_token'] = "Le formulaire a deja ete envoye ou la session a expire. Merci de reessayer.";
    }

    $errors = array_merge($errors, validate_product_input($product));

    $categories = $pdo->query("SELECT id, name FROM category WHERE deleted_at IS NULL ORDER BY name ASC")->fetchAll();

    if (empty($errors)) {
        $checkCat = $pdo->prepare("SELECT id FROM category WHERE id = :id AND deleted_at IS NULL");
        $checkCat->execute([':id' => (int)$product['category_id']]);
        if (!$checkCat->fetch()) {
            $errors['category_id'] = "La ligne choisie n'existe pas.";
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
// Andhy - Niveau 3 Etape 1 : mot de passe oublie
// =============================

// Page de demande (GET).
Flight::route('GET /mot-de-passe/oublie', function () {
    Flight::render('forgot_password.php', [
        'title' => 'Mot de passe oublie',
        'formToken' => create_form_token('forgot_token')
    ]);
});

// Traitement de la demande (POST).
// Point important : on affiche TOUJOURS le meme message, que l'adresse existe ou non.
Flight::route('POST /mot-de-passe/oublie', function () {
    $pdo = Database::getConnection();
    $email = trim((string) ($_POST['email'] ?? ''));

    // On verifie le jeton de formulaire sans jamais reveler d'information.
    $tokenOk = check_form_token($_POST['form_token'] ?? '', 'forgot_token');

    if ($tokenOk && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("SELECT id FROM user WHERE email = :email AND deleted_at IS NULL");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            // Jeton de type "reset", valable 60 minutes (OWASP : 15 min a 1 heure).
            $raw = create_user_token($pdo, (int) $user['id'], 'reset', 60);

            // Lien a ouvrir : la page de saisie du nouveau mot de passe (partie Midera).
            $baseUrl = rtrim((string) env('APP_URL', 'http://localhost:8000'), '/');
            $link = $baseUrl . '/mot-de-passe/reinitialiser?token=' . urlencode($raw);

            $body = "Bonjour,\n\n";
            $body .= "Pour reinitialiser votre mot de passe, ouvrez ce lien (valable 60 minutes) :\n";
            $body .= $link . "\n\n";
            $body .= "Si vous n'etes pas a l'origine de cette demande, ignorez cet email.";

            Mailer::send($email, 'Reinitialisation de votre mot de passe', $body);
        }
    }

    // Message identique dans tous les cas (pas d'indice sur l'existence du compte).
    set_flash('success', 'Si cette adresse existe, un email a ete envoye.');
    Flight::redirect('/mot-de-passe/oublie');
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
        $errors['form_token'] = "Le formulaire a deja ete envoye ou la session a expire. Merci de reessayer.";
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
        $errors['global'] = "Impossible d'enregistrer ce passager. Verifiez que le telephone n'est pas deja utilise.";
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
        $errors['form_token'] = "Le formulaire a deja ete envoye ou la session a expire. Merci de reessayer.";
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
        $errors['global'] = "Impossible de modifier ce passager. Verifiez que le telephone n'est pas deja utilise.";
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

        ]);
        return;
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

