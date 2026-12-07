<?php
// index.php : point d'entree de l'application.

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/app/Database.php';

session_start();

// Page d'accueil
Flight::route('GET /', function () {
    Flight::render('home.php', ['title' => 'Accueil']);
});

// Page voyages (simple)
Flight::route('GET /voyages', function () {
    Flight::render('voyages.php', ['title' => 'Voyages']);
});

// Liste des passagers avec pagination (GET /passagers?page=1)
Flight::route('GET /passagers', function () {
    $pdo = Database::getConnection();

    // Numero de page (vient de l'URL). (int) convertit en entier.
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    if ($page < 1) {
        $page = 1;
    }

    $perPage = 5; // nombre de passagers par page
    $offset = ($page - 1) * $perPage; // decalage pour SQL

    // Compte total pour calculer le nombre de pages.
    $countStmt = $pdo->query("SELECT COUNT(*) AS total FROM customer WHERE deleted_at IS NULL");
    $total = (int) $countStmt->fetch()['total'];
    $totalPages = max(1, (int) ceil($total / $perPage));

    // Requete preparee pour recuperer les passagers.
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, phone, email
                           FROM customer
                           WHERE deleted_at IS NULL
                           ORDER BY id DESC
                           LIMIT :limit OFFSET :offset");
    // bindValue() attache les valeurs aux parametres.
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
    $pdo = Database::getConnection();

    // Requete preparee pour eviter l'injection SQL.
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, phone, email, created_at
                           FROM customer
                           WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $id]);
    $customer = $stmt->fetch();

    // Si aucun passager, on renvoie 404.
    if (!$customer) {
        Flight::response()->status(404);
        Flight::render('404.php', ['title' => 'Passager introuvable']);
        return;
    }

    // Jointure pour recuperer les reservations du passager (evite N+1).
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

    // Recuperation des donnees du formulaire.
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $errors = [];

    // Validation cote serveur.
    if ($name === '') {
        $errors[] = "Le nom est obligatoire.";
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email n'est pas valide.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caracteres.";
    }

    // Verifier si email deja utilise.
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

    // Hash du mot de passe (jamais en clair).
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO user (name, email, password_hash, role)
                           VALUES (:name, :email, :password_hash, 'user')");
    $stmt->execute([
        ':name' => $name,
        ':email' => $email,
        ':password_hash' => $hash
    ]);

    // Redirection vers la connexion apres inscription.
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

    // Message volontairement generique (securite).
    if (!$user || !password_verify($password, $user['password_hash'])) {
        Flight::render('login.php', [
            'title' => 'Connexion',
            'error' => "Email ou mot de passe incorrect."
        ]);
        return;
    }

    // Regenere l'id de session pour limiter le vol de session.
    session_regenerate_id(true);

    // On stocke les infos utiles en session (pas le mot de passe).
    $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
    ];

    Flight::redirect('/passagers');
});

// 404 personnalisee
Flight::map('notFound', function () {
    Flight::response()->status(404);
    Flight::render('404.php', ['title' => 'Page introuvable']);
});

Flight::start();
