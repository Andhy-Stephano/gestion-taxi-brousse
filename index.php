<?php
// index.php : point d'entree de l'application.

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/app/Database.php';
require __DIR__ . '/app/CustomerHelpers.php';
require __DIR__ . '/app/ProductHelpers.php';
require __DIR__ . '/app/AuthHelpers.php';
require __DIR__ . '/app/Flash.php';
require __DIR__ . '/app/OrderHelpers.php';
require __DIR__ . '/app/Env.php';
Env::load(__DIR__ . '/.env');
require __DIR__ . '/app/Mailer.php';
require __DIR__ . '/app/TokenHelpers.php';
require __DIR__ . '/app/AuditLog.php';
require __DIR__ . '/app/EmailVerificationGuard.php';
require __DIR__ . '/app/OrderStatusService.php';

session_start();

// Page d'accueil
Flight::route('GET /', function () {
    Flight::render('home.php', ['title' => 'Accueil']);
});

// Page voyages (liste) - lecture pour les utilisateurs connectés
Flight::route('GET /voyages', function () {
    require_role(['user', 'manager', 'admin']); // vérification du droit (lecture)
    $pdo = Database::getConnection();
    $lowStock = (string) ($_GET['stock'] ?? '') === 'low';

    $sql = "SELECT p.id, c.name AS line_name, c.departure_city, c.arrival_city, p.departure_time, p.price_ariary, p.seats_total, p.low_stock_threshold,
                   (p.seats_total - COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN ol.seats_reserved ELSE 0 END), 0)) AS seats_left
            FROM product p
            JOIN category c ON c.id = p.category_id
            LEFT JOIN order_line ol ON ol.product_id = p.id
            LEFT JOIN orders o ON o.id = ol.order_id AND o.deleted_at IS NULL AND o.status <> 'cancelled'
            WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
              AND p.departure_time >= datetime('now')
            GROUP BY p.id";
    if ($lowStock) {
        $sql .= " HAVING seats_left <= p.low_stock_threshold";
    }
    $sql .= " ORDER BY p.departure_time ASC";

    $products = $pdo->query($sql)->fetchAll();

    Flight::render('voyages.php', [
        'title' => 'Voyages',
        'products' => $products,
        'stockFilter' => $lowStock ? 'low' : ''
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
        'product' => ['category_id' => '', 'departure_time' => '', 'price_ariary' => '', 'seats_total' => '', 'low_stock_threshold' => '5'],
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
        'seats_total' => trim((string)($_POST['seats_total'] ?? '')),
        'low_stock_threshold' => trim((string)($_POST['low_stock_threshold'] ?? '5'))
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

    $stmt = $pdo->prepare("INSERT INTO product (category_id, departure_time, price_ariary, seats_total, low_stock_threshold)
                           VALUES (:category_id, :departure_time, :price_ariary, :seats_total, :low_stock_threshold)");
    $stmt->execute([
        ':category_id' => (int)$product['category_id'],
        ':departure_time' => normalize_departure_time($product['departure_time']),
        ':price_ariary' => (int)$product['price_ariary'],
        ':seats_total' => (int)$product['seats_total'],
        ':low_stock_threshold' => (int)$product['low_stock_threshold']
    ]);

    Flight::redirect('/voyages');
});

// Formulaire de modification d'un voyage (GET)
Flight::route('GET /voyages/@id:[0-9]+/modifier', function ($id) {
    require_role(['manager', 'admin']); // écriture réservée

    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id, category_id, departure_time, price_ariary, seats_total, low_stock_threshold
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
        'seats_total' => trim((string)($_POST['seats_total'] ?? '')),
        'low_stock_threshold' => trim((string)($_POST['low_stock_threshold'] ?? '5'))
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
                               seats_total = :seats_total,
                               low_stock_threshold = :low_stock_threshold
                           WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([
        ':category_id' => (int)$product['category_id'],
        ':departure_time' => normalize_departure_time($product['departure_time']),
        ':price_ariary' => (int)$product['price_ariary'],
        ':seats_total' => (int)$product['seats_total'],
        ':low_stock_threshold' => (int)$product['low_stock_threshold'],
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

    // Niveau 3 - Etape 2 : envoyer un lien de verification de l'adresse email.
    $userId = (int) $pdo->lastInsertId();
    $raw = create_user_token($pdo, $userId, 'verify', 1440); // 24 heures
    $baseUrl = rtrim((string) env('APP_URL', 'http://localhost:8000'), '/');
    $link = $baseUrl . '/verification-email?token=' . urlencode($raw);
    $body = "Bonjour " . $name . ",\n\n";
    $body .= "Confirmez votre adresse email en ouvrant ce lien (valable 24 heures) :\n";
    $body .= $link . "\n\n";
    $body .= "Sans confirmation, vous pourrez vous connecter mais pas creer de reservation.";
    Mailer::send($email, 'Verifiez votre adresse email', $body);

    AuditLog::write('register', 'user', $userId, 'Inscription avec email a verifier');

    set_flash('success', 'Compte cree avec succes. Verifiez votre email avant de reserver.');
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
        // On ne journalise NI l'email saisi NI le mot de passe (l'utilisateur peut
        // avoir tape son mot de passe dans le champ email par erreur).
        AuditLog::write('login_failed', 'user', null, 'Tentative de connexion echouee');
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

    AuditLog::write('login_success', 'user', (int) $user['id'], 'Connexion reussie');

    set_flash('success', 'Connexion reussie.');
    Flight::redirect('/passagers');});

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
            // Limite : 3 demandes maximum par compte et par 15 minutes.
            $rl = $pdo->prepare(
                "SELECT COUNT(*) FROM user_token
                 WHERE user_id = :id AND type = 'reset' AND created_at > datetime('now', '-15 minutes')"
            );
            $rl->execute([':id' => (int) $user['id']]);
            $recent = (int) $rl->fetchColumn();

            if ($recent < 3) {
                // Jeton de type "reset", valable 60 minutes (OWASP : 15 min a 1 heure).
                $raw = create_user_token($pdo, (int) $user['id'], 'reset', 60);

                // Lien a ouvrir : la page de saisie du nouveau mot de passe.
                $baseUrl = rtrim((string) env('APP_URL', 'http://localhost:8000'), '/');
                $link = $baseUrl . '/mot-de-passe/reinitialiser?token=' . urlencode($raw);

                $body = "Bonjour,\n\n";
                $body .= "Pour reinitialiser votre mot de passe, ouvrez ce lien (valable 60 minutes) :\n";
                $body .= $link . "\n\n";
                $body .= "Si vous n'etes pas a l'origine de cette demande, ignorez cet email.";

                Mailer::send($email, 'Reinitialisation de votre mot de passe', $body);

                // Journal (Andhy etape 3) : on note la demande sans enregistrer le jeton.
                AuditLog::write('password_reset_requested', 'user', (int) $user['id'], 'Demande de reinitialisation');
            }
        }
    }

    // Message identique dans tous les cas (pas d'indice sur l'existence du compte,
    // ni sur le fait que la limite de demandes a ete atteinte).
    set_flash('success', 'Si cette adresse existe, un email a ete envoye.');
    Flight::redirect('/mot-de-passe/oublie');
});

// Page de saisie du nouveau mot de passe (lien recu par email).
Flight::route('GET /mot-de-passe/reinitialiser', function () {
    $raw = (string) ($_GET['token'] ?? '');
    $pdo = Database::getConnection();
    $token = ($raw !== '') ? find_user_token($pdo, $raw, 'reset') : null;

    if (!$token) {
        set_flash('error', "Lien invalide, expire ou deja utilise.");
        Flight::redirect('/mot-de-passe/oublie');
        return;
    }

    Flight::render('reset_password_form.php', [
        'title' => 'Nouveau mot de passe',
        'token' => $raw
    ]);
});

// Traitement : nouveau mot de passe (usage unique).
Flight::route('POST /mot-de-passe/reinitialiser', function () {
    $pdo = Database::getConnection();
    $raw = (string) ($_POST['token'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    $token = ($raw !== '') ? find_user_token($pdo, $raw, 'reset') : null;
    $errors = [];

    // Jeton expire, inconnu ou deja utilise : meme refus clair.
    if (!$token) {
        $errors[] = "Lien invalide, expire ou deja utilise.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caracteres.";
    }
    if ($password !== $confirm) {
        $errors[] = "La confirmation ne correspond pas.";
    }

    if (!empty($errors)) {
        Flight::render('reset_password_form.php', [
            'title' => 'Nouveau mot de passe',
            'token' => $raw,
            'errors' => $errors
        ]);
        return;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE user SET password_hash = :hash WHERE id = :id AND deleted_at IS NULL");
    $upd->execute([':hash' => $hash, ':id' => (int) $token['user_id']]);

    // Usage unique : le jeton est marque utilise dans tous les cas.
    consume_user_token($pdo, (int) $token['id']);
    invalidate_user_tokens($pdo, (int) $token['user_id'], 'reset');

    AuditLog::write('password_reset_done', 'user', (int) $token['user_id'], 'Mot de passe reinitialise');

    set_flash('success', 'Mot de passe reinitialise. Vous pouvez vous connecter.');
    Flight::redirect('/connexion');
});

// =============================
// Niveau 3 - Etape 2 : verification de l'adresse email
// =============================

// Clic sur le lien recu par email.
Flight::route('GET /verification-email', function () {
    $raw = (string) ($_GET['token'] ?? '');
    $pdo = Database::getConnection();
    $token = ($raw !== '') ? find_user_token($pdo, $raw, 'verify') : null;

    if (!$token) {
        set_flash('error', "Lien de verification invalide, expire ou deja utilise.");
        Flight::redirect('/verification-email/renvoyer');
        return;
    }

    $upd = $pdo->prepare("UPDATE user SET email_verified_at = CURRENT_TIMESTAMP WHERE id = :id");
    $upd->execute([':id' => (int) $token['user_id']]);
    consume_user_token($pdo, (int) $token['id']);
    invalidate_user_tokens($pdo, (int) $token['user_id'], 'verify');

    AuditLog::write('email_verified', 'user', (int) $token['user_id'], 'Adresse email verifiee');

    set_flash('success', 'Adresse email verifiee. Vous pouvez maintenant reserver.');
    Flight::redirect(is_logged_in() ? '/profil' : '/connexion');
});

// Page de renvoi du lien.
Flight::route('GET /verification-email/renvoyer', function () {
    Flight::render('resend_verification.php', [
        'title' => 'Renvoyer la verification',
        'old' => []
    ]);
});

// Traitement du renvoi (message neutre, que le compte existe ou non).
Flight::route('POST /verification-email/renvoyer', function () {
    $pdo = Database::getConnection();
    $email = trim((string) ($_POST['email'] ?? ''));

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = $pdo->prepare("SELECT id, name, email_verified_at FROM user WHERE email = :email AND deleted_at IS NULL");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && empty($user['email_verified_at'])) {
            invalidate_user_tokens($pdo, (int) $user['id'], 'verify');
            $raw = create_user_token($pdo, (int) $user['id'], 'verify', 1440);
            $baseUrl = rtrim((string) env('APP_URL', 'http://localhost:8000'), '/');
            $link = $baseUrl . '/verification-email?token=' . urlencode($raw);

            $body = "Bonjour,\n\n";
            $body .= "Voici un nouveau lien pour verifier votre adresse email (valable 24 heures) :\n";
            $body .= $link . "\n\n";
            $body .= "Si vous n'etes pas a l'origine de cette demande, ignorez cet email.";
            Mailer::send($email, 'Verifiez votre adresse email', $body);

            AuditLog::write('verification_resend', 'user', (int) $user['id'], 'Renvoi du lien de verification');
        }
    }

    set_flash('success', "Si un compte non verifie existe pour cette adresse, un email a ete envoye.");
    Flight::redirect('/verification-email/renvoyer');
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

    AuditLog::write('customer_soft_delete', 'customer', (int) $id, 'Suppression logique du passager');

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

Flight::route('GET /gestion', function () {
    require_role(['manager', 'admin']);
    echo '<h1>Espace gestion</h1><p>Page reservee au gestionnaire et a l\'administrateur.</p><p><a href="/">Accueil</a></p>';
});

Flight::route('GET /admin', function () {
    require_role(['admin']);
    echo '<h1>Espace administration</h1><p>Page reservee a l\'administrateur.</p><p><a href="/admin/journal">Journal des actions</a></p><p><a href="/admin/utilisateurs">Utilisateurs et roles</a></p><p><a href="/">Accueil</a></p>';
});

// Andhy - Niveau 3 Etape 3 : journal des actions sensibles (admin seulement).
Flight::route('GET /admin/journal', function () {
    require_role(['admin']); // 403 si non admin (gere par require_role).
    $pdo = Database::getConnection();

    $action = trim((string) ($_GET['action'] ?? ''));
    $userId = trim((string) ($_GET['utilisateur'] ?? ''));
    $date = trim((string) ($_GET['date'] ?? ''));
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 20;

    $where = ['1=1'];
    $params = [];

    if ($action !== '') {
        $where[] = 'a.action = :action';
        $params[':action'] = $action;
    }
    if ($userId !== '' && ctype_digit($userId)) {
        $where[] = 'a.user_id = :uid';
        $params[':uid'] = (int) $userId;
    }
    if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $where[] = 'date(a.created_at) = :date';
        $params[':date'] = $date;
    }

    $whereSql = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM audit_log a WHERE $whereSql");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $sql = "SELECT a.id, a.user_id, a.action, a.entity, a.entity_id, a.details, a.ip, a.created_at, u.name AS user_name
            FROM audit_log a
            LEFT JOIN user u ON u.id = a.user_id
            WHERE $whereSql
            ORDER BY a.created_at DESC, a.id DESC
            LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll();

    $actions = $pdo->query("SELECT DISTINCT action FROM audit_log ORDER BY action ASC")->fetchAll(PDO::FETCH_COLUMN);

    Flight::render('admin_journal.php', [
        'title' => 'Journal des actions',
        'logs' => $logs,
        'actions' => $actions,
        'filters' => ['action' => $action, 'utilisateur' => $userId, 'date' => $date],
        'page' => $page,
        'totalPages' => $totalPages,
        'total' => $total
    ]);
});

// =============================
// Andhy - Niveau 2 Etape 5 : suppression logique des voyages
// =============================

Flight::route('GET /voyages/@id:[0-9]+/supprimer', function ($id) {
    require_role(['manager', 'admin']);
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id, departure_time FROM product WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch();

    if (!$product) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Voyage introuvable']);
        return;
    }

    Flight::render('voyages_delete.php', [
        'title' => 'Supprimer le voyage',
        'product' => $product,
        'formToken' => create_form_token()
    ]);
});

Flight::route('POST /voyages/@id:[0-9]+/supprimer', function ($id) {
    require_role(['manager', 'admin']);
    $pdo = Database::getConnection();

    if (!check_form_token($_POST['form_token'] ?? '')) {
        set_flash('error', "Action invalide ou session expiree. Merci de reessayer.");
        Flight::redirect('/voyages');
        return;
    }

    $stmt = $pdo->prepare("UPDATE product SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $id]);

    AuditLog::write('product_soft_delete', 'product', (int) $id, 'Suppression logique du voyage');

    set_flash('success', 'Voyage supprime (suppression logique).');
    Flight::redirect('/voyages');
});

// =============================
// Andhy - Niveau 2 Etapes 2 et 3 : reservations
// =============================

// Liste des reservations + recherche (nom passager) + filtres (statut, date, ligne).
Flight::route('GET /reservations', function () {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();

    $q = trim((string)($_GET['q'] ?? ''));
    $status = (string)($_GET['status'] ?? '');
    $date = (string)($_GET['date'] ?? '');
    $line = (string)($_GET['line'] ?? '');
    $late = (string)($_GET['late'] ?? '') === '1';
    $sort = (string)($_GET['sort'] ?? 'date');
    $dir = strtolower((string)($_GET['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

    $where = ["o.deleted_at IS NULL"];
    $params = [];
    $current = current_user();
    if (($current['role'] ?? '') === 'user') {
        $where[] = "o.user_id = :uid";
        $params[':uid'] = (int)($current['id'] ?? 0);
    }

    if ($q !== '') {
        $where[] = "(c.first_name LIKE :q OR c.last_name LIKE :q OR (c.first_name || ' ' || c.last_name) LIKE :q)";
        $params[':q'] = '%' . $q . '%';
    }
    if (in_array($status, reservation_statuses(), true)) {
        $where[] = "o.status = :status";
        $params[':status'] = $status;
    }
    if ($date !== '' && preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $date)) {
        $where[] = "date(o.order_date) = :date";
        $params[':date'] = $date;
    }
    if ($line !== '' && ctype_digit($line)) {
        $where[] = "o.id IN (SELECT ol.order_id FROM order_line ol JOIN product p2 ON p2.id = ol.product_id WHERE p2.category_id = :line)";
        $params[':line'] = (int)$line;
    }
    if ($late) {
        $where[] = "o.status = 'validated' AND EXISTS (SELECT 1 FROM order_line ol3 JOIN product p3 ON p3.id = ol3.product_id WHERE ol3.order_id = o.id AND p3.departure_time < datetime('now'))";
    }

    $sortMap = [
        'date' => 'o.order_date',
        'passager' => 'c.last_name',
        'total' => 'o.total',
        'statut' => 'o.status',
        'id' => 'o.id'
    ];
    $orderBy = $sortMap[$sort] ?? 'o.order_date';
    $sql = "SELECT o.id, o.order_date, o.status, o.total,
                   c.first_name, c.last_name, c.phone,
                   COUNT(ol2.id) AS lines_count
            FROM orders o
            JOIN customer c ON c.id = o.customer_id
            LEFT JOIN order_line ol2 ON ol2.order_id = o.id
            WHERE " . implode(' AND ', $where) . "
            GROUP BY o.id
            ORDER BY " . $orderBy . " " . $dir . ", o.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reservations = $stmt->fetchAll();

    $categories = $pdo->query("SELECT id, name FROM category WHERE deleted_at IS NULL ORDER BY name ASC")->fetchAll();

    Flight::render('reservations_list.php', [
        'title' => 'Reservations',
        'reservations' => $reservations,
        'categories' => $categories,
        'q' => $q,
        'status' => $status,
        'date' => $date,
        'line' => $line,
        'late' => $late,
        'sort' => $sort,
        'dir' => strtolower($dir)
    ]);
});

// Formulaire de creation d'une reservation multi-lignes.
Flight::route('GET /reservations/nouveau', function () {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();
    $data = reservation_form_data($pdo);

    Flight::render('reservation_form.php', [
        'title' => 'Nouvelle reservation',
        'customers' => $data['customers'],
        'products' => $data['products'],
        'errors' => [],
        'old' => ['customer_id' => '', 'lines' => [['product_id' => '', 'quantity' => '1']]],
        'formToken' => create_form_token()
    ]);
});

// Traitement creation reservation : prix copie + total recalcule en PHP dans une transaction.
Flight::route('POST /reservations', function () {
    require_role(['user', 'manager', 'admin']);
    require_verified_email();
    $pdo = Database::getConnection();
    $data = reservation_form_data($pdo);

    $customerId = trim((string)($_POST['customer_id'] ?? ''));
    $productIds = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];

    $errors = [];
    if (!check_form_token($_POST['form_token'] ?? '')) {
        $errors['form_token'] = "Le formulaire a deja ete envoye ou la session a expire. Merci de reessayer.";
    }

    if ($customerId === '' || !ctype_digit($customerId)) {
        $errors['customer_id'] = "Le passager est obligatoire.";
    } else {
        $check = $pdo->prepare("SELECT id FROM customer WHERE id = :id AND deleted_at IS NULL");
        $check->execute([':id' => (int)$customerId]);
        if (!$check->fetch()) {
            $errors['customer_id'] = "Le passager choisi n'existe pas.";
        }
    }

    $productsById = [];
    foreach ($data['products'] as $prod) {
        $productsById[(int)$prod['id']] = $prod;
    }

    $lines = [];
    $aggregate = []; // product_id => quantite cumulee (pour verifier les places)

    if (!is_array($productIds) || !is_array($quantities) || count($productIds) === 0) {
        $errors['lines'] = "Ajoutez au moins une ligne de reservation.";
    } else {
        foreach ($productIds as $i => $pid) {
            $pid = trim((string)$pid);
            $qty = trim((string)($quantities[$i] ?? ''));
            if ($pid === '' && $qty === '') {
                continue; // ligne vide ignoree
            }
            if ($pid === '' || !ctype_digit($pid) || !isset($productsById[(int)$pid])) {
                $errors['lines'] = "Une ligne contient un voyage invalide.";
                break;
            }
            if ($qty === '' || !ctype_digit($qty) || (int)$qty <= 0) {
                $errors['lines'] = "Chaque quantite doit etre un entier superieur a 0.";
                break;
            }
            $lines[] = ['product_id' => (int)$pid, 'quantity' => (int)$qty];
            $aggregate[(int)$pid] = ($aggregate[(int)$pid] ?? 0) + (int)$qty;
        }
    }

    if (empty($lines) && !isset($errors['lines'])) {
        $errors['lines'] = "Ajoutez au moins une ligne de reservation.";
    }

    // Refuser une quantite superieure aux places disponibles.
    if (empty($errors)) {
        foreach ($aggregate as $pid => $qty) {
            $available = (int)$productsById[$pid]['seats_available'];
            if ($qty > $available) {
                $label = $productsById[$pid]['line_name'] . ' (' . $productsById[$pid]['departure_time'] . ')';
                $errors['lines'] = "Pas assez de places pour " . $label . " : " . $available . " place(s) restante(s).";
                break;
            }
        }
    }

    $old = [
        'customer_id' => $customerId,
        'lines' => $lines ?: [['product_id' => '', 'quantity' => '1']]
    ];

    if (!empty($errors)) {
        Flight::render('reservation_form.php', [
            'title' => 'Nouvelle reservation',
            'customers' => $data['customers'],
            'products' => $data['products'],
            'errors' => $errors,
            'old' => $old,
            'formToken' => create_form_token()
        ]);
        return;
    }

    // Transaction : soit toutes les lignes sont ecrites, soit aucune.
    try {
        $pdo->beginTransaction();

        $stmtOrder = $pdo->prepare("INSERT INTO orders (customer_id, user_id, status, total)
                                    VALUES (:customer_id, :user_id, 'draft', 0)");
        $stmtOrder->execute([
            ':customer_id' => (int)$customerId,
            ':user_id' => (int)(current_user()['id'] ?? 0)
        ]);
        $orderId = (int)$pdo->lastInsertId();

        // Le prix unitaire est copie depuis le voyage au moment de la reservation.
        $stmtProduct = $pdo->prepare("SELECT price_ariary FROM product WHERE id = :id AND deleted_at IS NULL");
        $stmtLine = $pdo->prepare("INSERT INTO order_line (order_id, product_id, seats_reserved, unit_price_ariary)
                                   VALUES (:order_id, :product_id, :quantity, :unit_price)");
        $stmtTotal = $pdo->prepare("UPDATE orders SET total = :total WHERE id = :id");

        $total = 0;
        foreach ($lines as $line) {
            $stmtProduct->execute([':id' => $line['product_id']]);
            $unitPrice = (int)$stmtProduct->fetchColumn();
            if ($unitPrice <= 0) {
                throw new RuntimeException("Voyage introuvable pour la ligne.");
            }
            $stmtLine->execute([
                ':order_id' => $orderId,
                ':product_id' => $line['product_id'],
                ':quantity' => $line['quantity'],
                ':unit_price' => $unitPrice
            ]);
            $total += $line['quantity'] * $unitPrice;
        }

        $stmtTotal->execute([':total' => $total, ':id' => $orderId]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $errors['global'] = "Impossible d'enregistrer la reservation. Merci de reessayer.";
        Flight::render('reservation_form.php', [
            'title' => 'Nouvelle reservation',
            'customers' => $data['customers'],
            'products' => $data['products'],
            'errors' => $errors,
            'old' => $old,
            'formToken' => create_form_token()
        ]);
        return;
    }

    set_flash('success', 'Reservation creee avec succes.');
    Flight::redirect('/reservations/' . $orderId);
});

// Detail d'une reservation (une seule requete avec jointure pour les lignes).
Flight::route('GET /reservations/@id:[0-9]+', function ($id) {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();

    $ownerWhere = '';
    $params = [':id' => $id];
    $current = current_user();
    if (($current['role'] ?? '') === 'user') {
        $ownerWhere = ' AND o.user_id = :uid';
        $params[':uid'] = (int)($current['id'] ?? 0);
    }
    $stmt = $pdo->prepare("SELECT o.id, o.user_id, o.order_date, o.status, o.total,
                                  c.first_name, c.last_name, c.phone, c.email
                           FROM orders o
                           JOIN customer c ON c.id = o.customer_id
                           WHERE o.id = :id AND o.deleted_at IS NULL" . $ownerWhere);
    $stmt->execute($params);
    $order = $stmt->fetch();

    if (!$order) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Reservation introuvable']);
        return;
    }

    $stmt2 = $pdo->prepare("SELECT ol.seats_reserved, ol.unit_price_ariary,
                                   p.departure_time, c.name AS line_name
                            FROM order_line ol
                            JOIN product p ON p.id = ol.product_id
                            JOIN category c ON c.id = p.category_id
                            WHERE ol.order_id = :id
                            ORDER BY ol.id ASC");
    $stmt2->execute([':id' => $id]);
    $lines = $stmt2->fetchAll();

    // Andhy - Niveau 3 Etape 4 : afficher l'historique des statuts si la table existe.
    // La table order_status_history est creee par Midera (etape 4) ; on ne casse pas si absente.
    $history = [];
    $hasTable = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='order_status_history'")->fetch();
    if ($hasTable) {
        $stmtH = $pdo->prepare("SELECT h.old_status, h.new_status, h.changed_at, u.name AS user_name
                                FROM order_status_history h
                                LEFT JOIN user u ON u.id = h.user_id
                                WHERE h.order_id = :id
                                ORDER BY h.changed_at ASC, h.id ASC");
        $stmtH->execute([':id' => $id]);
        $history = $stmtH->fetchAll();
    }

    Flight::render('reservation_show.php', [
        'title' => 'Reservation',
        'order' => $order,
        'lines' => $lines,
        'history' => $history,
        'formToken' => create_form_token(),
        'allowedStatuses' => OrderStatusService::allowedNextStatuses($order['status'], current_user(), $order)
    ]);
});

// Changement de statut d'une reservation : controle serveur + historique (transaction).
Flight::route('POST /reservations/@id:[0-9]+/statut', function ($id) {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();

    if (!check_form_token($_POST['form_token'] ?? '')) {
        set_flash('error', "Action invalide ou session expiree. Merci de reessayer.");
        Flight::redirect('/reservations/' . $id);
        return;
    }

    $newStatus = (string) ($_POST['status'] ?? '');

    try {
        OrderStatusService::changeStatus($pdo, (int) $id, $newStatus, current_user());
        AuditLog::write('order_status_changed', 'order', (int) $id, 'Nouveau statut : ' . $newStatus);
        set_flash('success', 'Statut de la reservation mis a jour.');
    } catch (Throwable $e) {
        set_flash('error', $e->getMessage());
    }

    Flight::redirect('/reservations/' . $id);
});

// =============================
// Andhy - Niveau 2 Etape 6 : tableau de bord + graphique
// =============================

Flight::route('GET /tableau-bord', function () {
    require_role(['manager', 'admin']);
    $pdo = Database::getConnection();

    $period = (string)($_GET['periode'] ?? '7');
    if (!in_array($period, ['today', '7', '30'], true)) {
        $period = '7';
    }
    $days = $period === 'today' ? 1 : (int)$period;
    $offset = $days - 1;

    $startStmt = $pdo->prepare("SELECT date('now', :off) AS start_date, date('now') AS today");
    $startStmt->execute([':off' => '-' . $offset . ' day']);
    $range = $startStmt->fetch();
    $startDate = $range['start_date'];
    $todayDate = $range['today'];

    // CA : memes conditions que les listes (non supprime + statuts comptes).
    $caStmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM orders
                             WHERE deleted_at IS NULL
                               AND status IN ('validated','delivered')
                               AND date(order_date) >= :start");
    $caStmt->execute([':start' => $startDate]);
    $revenue = (int)$caStmt->fetchColumn();

    $todayStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND date(order_date) = :today");
    $todayStmt->execute([':today' => $todayDate]);
    $ordersToday = (int)$todayStmt->fetchColumn();

    $pending = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND status = 'draft'")->fetchColumn();

    $evoStmt = $pdo->prepare("SELECT date(order_date) AS d, COALESCE(SUM(total), 0) AS ca
                              FROM orders
                              WHERE deleted_at IS NULL
                                AND status IN ('validated','delivered')
                                AND date(order_date) >= :start
                              GROUP BY date(order_date)");
    $evoStmt->execute([':start' => $startDate]);
    $byDay = [];
    foreach ($evoStmt->fetchAll() as $row) {
        $byDay[$row['d']] = (int)$row['ca'];
    }

    $labels = [];
    $values = [];
    for ($i = 0; $i < $days; $i++) {
        $d = date('Y-m-d', strtotime($startDate . ' +' . $i . ' day'));
        $labels[] = date('d/m', strtotime($d));
        $values[] = $byDay[$d] ?? 0;
    }

    // Alerte stock bas : voyages a venir dont les places restantes sont <= au seuil.
    $lowStockStmt = $pdo->query("SELECT p.id, c.name AS line_name, p.departure_time, p.seats_total, p.low_stock_threshold,
                                        (p.seats_total - COALESCE(SUM(CASE WHEN o.id IS NOT NULL THEN ol.seats_reserved ELSE 0 END), 0)) AS seats_left
                                 FROM product p
                                 JOIN category c ON c.id = p.category_id
                                 LEFT JOIN order_line ol ON ol.product_id = p.id
                                 LEFT JOIN orders o ON o.id = ol.order_id AND o.deleted_at IS NULL AND o.status <> 'cancelled'
                                 WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
                                   AND p.departure_time >= datetime('now')
                                 GROUP BY p.id
                                 HAVING seats_left <= p.low_stock_threshold
                                 ORDER BY seats_left ASC, p.departure_time ASC");
    $lowStockProducts = $lowStockStmt->fetchAll();
    $lowStockCount = count($lowStockProducts);

    // Alerte retard : reservation validee dont le voyage est deja parti.
    $lateStmt = $pdo->query("SELECT o.id, o.order_date, c.first_name, c.last_name,
                                    MIN(p.departure_time) AS departure_time
                             FROM orders o
                             JOIN customer c ON c.id = o.customer_id
                             JOIN order_line ol ON ol.order_id = o.id
                             JOIN product p ON p.id = ol.product_id
                             WHERE o.deleted_at IS NULL
                               AND o.status = 'validated'
                               AND p.departure_time < datetime('now')
                             GROUP BY o.id
                             ORDER BY departure_time ASC");
    $lateOrders = $lateStmt->fetchAll();
    $lateCount = count($lateOrders);

    $notificationsEnabled = true;
    $hasPrefTable = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='user_preference'")->fetch();
    if ($hasPrefTable) {
        $pref = $pdo->prepare("SELECT notifications_enabled FROM user_preference WHERE user_id = :id");
        $pref->execute([':id' => (int) current_user()['id']]);
        $prefRow = $pref->fetch();
        if ($prefRow) {
            $notificationsEnabled = ((int) $prefRow['notifications_enabled'] === 1);
        }
    }

    Flight::render('dashboard.php', [
        'title' => 'Tableau de bord',
        'period' => $period,
        'revenue' => $revenue,
        'ordersToday' => $ordersToday,
        'pending' => $pending,
        'labels' => json_encode($labels),
        'values' => json_encode($values),
        'lowStockCount' => $lowStockCount,
        'lowStockProducts' => $lowStockProducts,
        'lateCount' => $lateCount,
        'lateOrders' => $lateOrders,
        'notificationsEnabled' => $notificationsEnabled
    ]);
});

// =============================
// Andhy - Niveau 2 Etape 7 : profil et parametres
// =============================

Flight::route('GET /profil', function () {
    require_login();
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT id, name, email, pending_email, role FROM user WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => current_user()['id']]);
    $profile = $stmt->fetch();

    Flight::render('profile.php', [
        'title' => 'Mon profil',
        'profile' => $profile,
        'infoErrors' => [],
        'passwordErrors' => [],
        'formTokenInfo' => create_form_token('profile_token'),
        'formTokenPassword' => create_form_token('password_token')
    ]);
});

Flight::route('POST /profil', function () {
    require_login();
    $pdo = Database::getConnection();
    $userId = (int)current_user()['id'];

    $stmt = $pdo->prepare("SELECT id, name, email, pending_email, role FROM user WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $userId]);
    $profile = $stmt->fetch();

    $errors = [];
    if (!check_form_token($_POST['form_token'] ?? '', 'profile_token')) {
        $errors['form_token'] = "Formulaire deja envoye ou session expiree.";
    }

    // Liste blanche : on ne lit que name et email (jamais role).
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));

    if ($name === '') {
        $errors['name'] = "Le nom est obligatoire.";
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "L'email n'est pas valide.";
    }

    // L'email doit rester unique (emails actuels + emails en attente).
    if (empty($errors) && $email !== $profile['email']) {
        $dup = $pdo->prepare("SELECT id FROM user WHERE (email = :email OR pending_email = :email) AND id <> :id");
        $dup->execute([':email' => $email, ':id' => $userId]);
        if ($dup->fetch()) {
            $errors['email'] = "Cet email est deja utilise.";
        }
    }

    if (!empty($errors)) {
        Flight::render('profile.php', [
            'title' => 'Mon profil',
            'profile' => array_merge($profile, ['name' => $name, 'email' => $email]),
            'infoErrors' => $errors,
            'passwordErrors' => [],
            'formTokenInfo' => create_form_token('profile_token'),
            'formTokenPassword' => create_form_token('password_token')
        ]);
        return;
    }

    // Le nom est mis a jour tout de suite.
    // L'email n'est PAS remplace tout de suite : on l'enregistre dans pending_email,
    // puis on envoie un lien de confirmation a la NOUVELLE adresse.
    if ($email === $profile['email']) {
        $upd = $pdo->prepare("UPDATE user SET name = :name WHERE id = :id");
        $upd->execute([':name' => $name, ':id' => $userId]);
        $_SESSION['user']['name'] = $name;
        set_flash('success', 'Profil mis a jour.');
        Flight::redirect('/profil');
        return;
    }

    $upd = $pdo->prepare("UPDATE user SET name = :name, pending_email = :pending WHERE id = :id");
    $upd->execute([':name' => $name, ':pending' => $email, ':id' => $userId]);
    $_SESSION['user']['name'] = $name;

    // Ancien jeton email_change invalide, puis nouveau jeton cree.
    invalidate_user_tokens($pdo, $userId, 'email_change');
    $raw = create_user_token($pdo, $userId, 'email_change', 60);
    $baseUrl = rtrim((string) env('APP_URL', 'http://localhost:8000'), '/');
    $link = $baseUrl . '/profil/email/confirmer?token=' . urlencode($raw);

    $body = "Bonjour,\n\n";
    $body .= "Confirmez votre nouvelle adresse email en ouvrant ce lien (valable 60 minutes) :\n";
    $body .= $link . "\n\n";
    $body .= "Si vous n'etes pas a l'origine de cette demande, ignorez cet email.";
    Mailer::send($email, 'Confirmez votre nouvelle adresse email', $body);

    AuditLog::write('email_change_requested', 'user', $userId, 'Demande de changement d\'adresse');

    set_flash('success', "Nom mis a jour. Un email de confirmation a ete envoye a la nouvelle adresse.");
    Flight::redirect('/profil');
});

// Confirmation du changement d'email (clic sur le lien envoye a la nouvelle adresse).
Flight::route('GET /profil/email/confirmer', function () {
    require_login();
    $pdo = Database::getConnection();
    $userId = (int) current_user()['id'];
    $raw = (string) ($_GET['token'] ?? '');

    $token = ($raw !== '') ? find_user_token($pdo, $raw, 'email_change') : null;

    // Le jeton doit appartenir a l'utilisateur connecte.
    if (!$token || (int) $token['user_id'] !== $userId) {
        set_flash('error', "Lien de confirmation invalide, expire ou deja utilise.");
        Flight::redirect('/profil');
        return;
    }

    $stmt = $pdo->prepare("SELECT email, pending_email FROM user WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $userId]);
    $row = $stmt->fetch();

    if (!$row || empty($row['pending_email'])) {
        consume_user_token($pdo, (int) $token['id']);
        set_flash('error', "Aucun changement d'adresse en attente.");
        Flight::redirect('/profil');
        return;
    }

    // Verification finale : la nouvelle adresse ne doit pas avoir ete prise entre-temps.
    $dup = $pdo->prepare("SELECT id FROM user WHERE email = :email AND id <> :id");
    $dup->execute([':email' => $row['pending_email'], ':id' => $userId]);
    if ($dup->fetch()) {
        consume_user_token($pdo, (int) $token['id']);
        set_flash('error', "Cette adresse est deja utilisee par un autre compte.");
        Flight::redirect('/profil');
        return;
    }

    // On ne remplace l'ancienne adresse qu'ici, apres clic sur le lien.
    $upd = $pdo->prepare("UPDATE user SET email = :email, pending_email = NULL WHERE id = :id");
    $upd->execute([':email' => $row['pending_email'], ':id' => $userId]);

    consume_user_token($pdo, (int) $token['id']);
    invalidate_user_tokens($pdo, $userId, 'email_change');

    $_SESSION['user']['email'] = $row['pending_email'];

    AuditLog::write('email_change_confirmed', 'user', $userId, 'Adresse email confirmee');

    set_flash('success', "Adresse email confirmee et mise a jour.");
    Flight::redirect('/profil');
});

Flight::route('POST /profil/mot-de-passe', function () {
    require_login();
    $pdo = Database::getConnection();
    $userId = (int)current_user()['id'];

    $stmt = $pdo->prepare("SELECT id, name, email, role, password_hash FROM user WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $userId]);
    $profile = $stmt->fetch();

    $errors = [];
    if (!check_form_token($_POST['form_token'] ?? '', 'password_token')) {
        $errors['form_token'] = "Formulaire deja envoye ou session expiree.";
    }

    $old = (string)($_POST['old_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    // L'ancien mot de passe est verifie : modif sensible.
    if ($old === '' || !password_verify($old, $profile['password_hash'])) {
        $errors['old_password'] = "L'ancien mot de passe est incorrect.";
    }
    if (strlen($new) < 6) {
        $errors['new_password'] = "Le nouveau mot de passe doit contenir au moins 6 caracteres.";
    }
    if ($new !== $confirm) {
        $errors['confirm_password'] = "La confirmation ne correspond pas.";
    }

    if (!empty($errors)) {
        Flight::render('profile.php', [
            'title' => 'Mon profil',
            'profile' => $profile,
            'infoErrors' => [],
            'passwordErrors' => $errors,
            'formTokenInfo' => create_form_token('profile_token'),
            'formTokenPassword' => create_form_token('password_token')
        ]);
        return;
    }

    $upd = $pdo->prepare("UPDATE user SET password_hash = :hash WHERE id = :id");
    $upd->execute([':hash' => password_hash($new, PASSWORD_DEFAULT), ':id' => $userId]);

    set_flash('success', 'Mot de passe modifie avec succes.');
    Flight::redirect('/profil');
});

// =============================
// Niveau 3 - Etape 3 : suppressions definitives (admin) + gestion des roles
// =============================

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
        'title' => 'Suppression definitive',
        'customer' => $customer,
        'formToken' => create_form_token()
    ]);
});

Flight::route('POST /passagers/@id:[0-9]+/supprimer-definitif', function ($id) {
    require_role(['admin']);
    $pdo = Database::getConnection();
    if (!check_form_token($_POST['form_token'] ?? '')) {
        set_flash('error', "Action invalide ou session expiree. Merci de reessayer.");
        Flight::redirect('/passagers/' . $id);
        return;
    }

    // Regle : on bloque si le passager a des reservations (historique des recettes).
    $check = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = :id");
    $check->execute([':id' => $id]);
    if ((int) $check->fetchColumn() > 0) {
        set_flash('error', "Suppression definitive impossible : ce passager a des reservations liees.");
        Flight::redirect('/passagers/' . $id);
        return;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM customer WHERE id = :id");
        $stmt->execute([':id' => $id]);
        AuditLog::write('customer_hard_delete', 'customer', (int) $id, 'Suppression definitive');
        set_flash('success', 'Passager supprime definitivement.');
        Flight::redirect('/passagers');
    } catch (Throwable $e) {
        set_flash('error', "Une erreur est survenue. La suppression n'a pas ete effectuee.");
        Flight::redirect('/passagers/' . $id);
    }
});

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
        'title' => 'Suppression definitive',
        'product' => $product,
        'formToken' => create_form_token()
    ]);
});

Flight::route('POST /voyages/@id:[0-9]+/supprimer-definitif', function ($id) {
    require_role(['admin']);
    $pdo = Database::getConnection();
    if (!check_form_token($_POST['form_token'] ?? '')) {
        set_flash('error', "Action invalide ou session expiree. Merci de reessayer.");
        Flight::redirect('/voyages');
        return;
    }

    $check = $pdo->prepare("SELECT COUNT(*) FROM order_line WHERE product_id = :id");
    $check->execute([':id' => $id]);
    if ((int) $check->fetchColumn() > 0) {
        set_flash('error', "Suppression definitive impossible : ce voyage est utilise dans des reservations.");
        Flight::redirect('/voyages');
        return;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM product WHERE id = :id");
        $stmt->execute([':id' => $id]);
        AuditLog::write('product_hard_delete', 'product', (int) $id, 'Suppression definitive');
        set_flash('success', 'Voyage supprime definitivement.');
        Flight::redirect('/voyages');
    } catch (Throwable $e) {
        set_flash('error', "Une erreur est survenue. La suppression n'a pas ete effectuee.");
        Flight::redirect('/voyages');
    }
});

// Gestion des roles (admin) : chaque changement est journalise.
Flight::route('GET /admin/utilisateurs', function () {
    require_role(['admin']);
    $pdo = Database::getConnection();
    $users = $pdo->query("SELECT id, name, email, role, deleted_at FROM user ORDER BY name ASC")->fetchAll();
    Flight::render('admin_users.php', [
        'title' => 'Utilisateurs',
        'users' => $users,
        'formToken' => create_form_token()
    ]);
});

Flight::route('POST /admin/utilisateurs/@id:[0-9]+/role', function ($id) {
    require_role(['admin']);
    $pdo = Database::getConnection();
    if (!check_form_token($_POST['form_token'] ?? '')) {
        set_flash('error', "Action invalide ou session expiree. Merci de reessayer.");
        Flight::redirect('/admin/utilisateurs');
        return;
    }

    $role = (string) ($_POST['role'] ?? '');
    if (!in_array($role, ['user', 'manager', 'admin'], true)) {
        set_flash('error', "Role invalide.");
        Flight::redirect('/admin/utilisateurs');
        return;
    }

    $stmt = $pdo->prepare("SELECT id, role FROM user WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $target = $stmt->fetch();
    if (!$target) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Utilisateur introuvable']);
        return;
    }

    $upd = $pdo->prepare("UPDATE user SET role = :role WHERE id = :id");
    $upd->execute([':role' => $role, ':id' => $id]);

    AuditLog::write('role_changed', 'user', (int) $id, $target['role'] . ' -> ' . $role);

    set_flash('success', 'Role mis a jour.');
    Flight::redirect('/admin/utilisateurs');
});

// =============================
// Niveau 3 Partie 2 - Etape 1 (Midera) : corbeille + restauration
// =============================

Flight::route('GET /corbeille', function () {
    require_role(['manager', 'admin']);
    $pdo = Database::getConnection();

    $page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? (int)$_GET['page'] : 1;
    if ($page < 1) { $page = 1; }
    $perPage = 10;
    $offset = ($page - 1) * $perPage;

    $countCustomers = (int)$pdo->query("SELECT COUNT(*) FROM customer WHERE deleted_at IS NOT NULL")->fetchColumn();
    $countProducts  = (int)$pdo->query("SELECT COUNT(*) FROM product WHERE deleted_at IS NOT NULL")->fetchColumn();
    $countOrders    = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE deleted_at IS NOT NULL")->fetchColumn();
    $totalItems = $countCustomers + $countProducts + $countOrders;
    $totalPages = max(1, (int)ceil($totalItems / $perPage));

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
        set_flash('error', "Action invalide ou session expiree. Merci de reessayer.");
        Flight::redirect('/corbeille');
        return;
    }

    // Liste blanche : on n'accepte que ces types (evite d'injecter un nom de table).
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

    $stmt = $pdo->prepare("UPDATE $table SET deleted_at = NULL WHERE id = :id AND deleted_at IS NOT NULL");
    $stmt->execute([':id' => (int)$id]);

    AuditLog::write('restore', $type, (int)$id, 'Restauration depuis la corbeille');

    set_flash('success', "Element restaure.");
    Flight::redirect('/corbeille');
});

// Suppression definitive depuis la corbeille (administrateur seulement).
Flight::route('POST /corbeille/supprimer-definitif', function () {
    require_role(['admin']);
    $pdo = Database::getConnection();

    if (!check_form_token($_POST['form_token'] ?? '')) {
        set_flash('error', "Action invalide ou session expiree. Merci de reessayer.");
        Flight::redirect('/corbeille');
        return;
    }

    $type = (string) ($_POST['type'] ?? '');
    $id = (string) ($_POST['id'] ?? '');
    $allowed = ['customer', 'product', 'order'];
    if (!in_array($type, $allowed, true) || !ctype_digit($id)) {
        set_flash('error', "Demande de suppression invalide.");
        Flight::redirect('/corbeille');
        return;
    }
    $id = (int) $id;

    try {
        $pdo->beginTransaction();

        if ($type === 'customer') {
            $check = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE customer_id = :id");
            $check->execute([':id' => $id]);
            if ((int) $check->fetchColumn() > 0) {
                $pdo->rollBack();
                set_flash('error', "Suppression definitive impossible : ce passager a encore des reservations liees.");
                Flight::redirect('/corbeille');
                return;
            }
            $stmt = $pdo->prepare("DELETE FROM customer WHERE id = :id AND deleted_at IS NOT NULL");
            $stmt->execute([':id' => $id]);
            $action = 'customer_hard_delete';
        } elseif ($type === 'product') {
            $check = $pdo->prepare("SELECT COUNT(*) FROM order_line WHERE product_id = :id");
            $check->execute([':id' => $id]);
            if ((int) $check->fetchColumn() > 0) {
                $pdo->rollBack();
                set_flash('error', "Suppression definitive impossible : ce voyage est utilise dans des reservations.");
                Flight::redirect('/corbeille');
                return;
            }
            $stmt = $pdo->prepare("DELETE FROM product WHERE id = :id AND deleted_at IS NOT NULL");
            $stmt->execute([':id' => $id]);
            $action = 'product_hard_delete';
        } else {
            // Une reservation supprimee logiquement : on efface ses lignes puis la commande.
            $del = $pdo->prepare("DELETE FROM order_line WHERE order_id = :id");
            $del->execute([':id' => $id]);
            $stmt = $pdo->prepare("DELETE FROM orders WHERE id = :id AND deleted_at IS NOT NULL");
            $stmt->execute([':id' => $id]);
            $action = 'order_hard_delete';
        }

        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            set_flash('error', "Element introuvable dans la corbeille.");
            Flight::redirect('/corbeille');
            return;
        }

        AuditLog::write($action, $type, $id, 'Suppression definitive depuis la corbeille');
        $pdo->commit();

        set_flash('success', "Element supprime definitivement.");
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', "Une erreur est survenue. La suppression n'a pas ete effectuee.");
    }

    Flight::redirect('/corbeille');
});

Flight::map('notFound', function () {
    Flight::response()->status(404);
    Flight::render('404.php', ['title' => 'Page introuvable']);
});

Flight::start();

