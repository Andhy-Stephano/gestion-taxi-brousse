<?php
// index.php : point d'entree de l'application.

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/app/Database.php';
require __DIR__ . '/app/CustomerHelpers.php';
require __DIR__ . '/app/AuthHelpers.php';
require __DIR__ . '/app/Flash.php';

session_start();

// Page d'accueil
Flight::route('GET /', function () {
    Flight::render('home.php', ['title' => 'Accueil']);
});

// Page voyages (simple)
Flight::route('GET /voyages', function () {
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

    set_flash('success', 'Compte cree avec succes. Vous pouvez vous connecter.');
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
    echo '<h1>Espace administration</h1><p>Page reservee a l\'administrateur.</p><p><a href="/">Accueil</a></p>';
});

Flight::map('notFound', function () {
    Flight::response()->status(404);
    Flight::render('404.php', ['title' => 'Page introuvable']);
});

Flight::start();
