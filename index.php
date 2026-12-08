<?php
// index.php : point d'entree de l'application.

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/app/Database.php';
require __DIR__ . '/app/CustomerHelpers.php';
require __DIR__ . '/app/AuthHelpers.php';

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
    // Seuls les employés connectés peuvent voir les passagers.
    require_role(['user', 'manager', 'admin']);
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
    // Seuls les employés connectés peuvent voir la fiche passager.
    require_role(['user', 'manager', 'admin']);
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

// =============================
// Midera - Etape 6 : CRUD passagers (formulaire, validation, suppression logique)
// =============================

// Affiche le formulaire de création d'un passager (GET).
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

// Traite la création d'un passager (POST).
Flight::route('POST /passagers', function () {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();

    // Récupération des données du formulaire.
    $customer = [
        'first_name' => trim($_POST['first_name'] ?? ''),
        'last_name' => trim($_POST['last_name'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'email' => trim($_POST['email'] ?? '')
    ];

    $token = $_POST['form_token'] ?? '';
    $errors = [];

    // Vérifie le token pour limiter le double envoi.
    if (!check_form_token($token)) {
        $errors[] = "Le formulaire a déjà été envoyé ou la session a expiré. Merci de réessayer.";
    }

    // Validation côté serveur.
    $errors = array_merge($errors, validate_customer_input($customer));

    // Si erreurs, on réaffiche le formulaire avec les valeurs saisies.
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
        // Requête préparée : les :paramètres sont remplacés de façon sécurisée.
        $stmt = $pdo->prepare("INSERT INTO customer (first_name, last_name, phone, email)
                               VALUES (:first_name, :last_name, :phone, :email)");
        $stmt->execute([
            ':first_name' => $customer['first_name'],
            ':last_name' => $customer['last_name'],
            ':phone' => $customer['phone'],
            ':email' => $customer['email'] !== '' ? $customer['email'] : null
        ]);
    } catch (PDOException $e) {
        // Gestion simple d'un doublon de téléphone (contrainte UNIQUE).
        $errors[] = "Impossible d'enregistrer ce passager. Vérifiez que le téléphone n'est pas déjà utilisé.";
        Flight::render('customers_form.php', [
            'title' => 'Nouveau passager',
            'action' => '/passagers',
            'customer' => $customer,
            'errors' => $errors,
            'formToken' => create_form_token()
        ]);
        return;
    }

    // Redirection après succès (Post/Redirect/Get) : évite le double envoi au rafraîchissement.
    Flight::redirect('/passagers');
});

// Affiche le formulaire de modification (GET).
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

// Traite la modification (POST).
Flight::route('POST /passagers/@id:[0-9]+/modifier', function ($id) {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();

    // Vérifie que le passager existe encore.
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
        $errors[] = "Le formulaire a déjà été envoyé ou la session a expiré. Merci de réessayer.";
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
        $errors[] = "Impossible de modifier ce passager. Vérifiez que le téléphone n'est pas déjà utilisé.";
        Flight::render('customers_form.php', [
            'title' => 'Modifier le passager',
            'action' => '/passagers/' . $id . '/modifier',
            'customer' => $customer,
            'errors' => $errors,
            'formToken' => create_form_token()
        ]);
        return;
    }

    Flight::redirect('/passagers/' . $id);
});

// Affiche la page de confirmation de suppression (GET).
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

// Traite la suppression logique (POST).
Flight::route('POST /passagers/@id:[0-9]+/supprimer', function ($id) {
    require_role(['user', 'manager', 'admin']);
    $pdo = Database::getConnection();
    $token = $_POST['form_token'] ?? '';

    if (!check_form_token($token)) {
        Flight::response()->status(400);
        echo "Requête invalide (formulaire déjà envoyé ou session expirée).";
        return;
    }

    // Suppression logique : on remplit deleted_at au lieu de supprimer la ligne.
    $stmt = $pdo->prepare("UPDATE customer
                           SET deleted_at = CURRENT_TIMESTAMP
                           WHERE id = :id AND deleted_at IS NULL");
    $stmt->execute([':id' => $id]);

    Flight::redirect('/passagers');
});

// =============================
// Midera - Etape 7 : déconnexion et contrôle des rôles
// =============================

// Déconnexion (POST) : on détruit la session.
Flight::route('POST /deconnexion', function () {
    // On vide le tableau de session.
    $_SESSION = [];

    // Si les cookies de session sont utilisés, on supprime le cookie.
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), // nom du cookie de session (ex: PHPSESSID)
            '',              // valeur vide
            time() - 42000,  // date passée = cookie expiré
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    // Détruit la session côté serveur.
    session_destroy();

    // Redirige vers la page de connexion.
    Flight::redirect('/connexion');
});

// Exemple de page réservée au gestionnaire et à l'administrateur.
Flight::route('GET /gestion', function () {
    require_role(['manager', 'admin']);
    echo '<h1>Espace gestion</h1><p>Page réservée au gestionnaire et à l\'administrateur.</p><p><a href="/">Accueil</a></p>';
});

// Exemple de page réservée à l'administrateur.
Flight::route('GET /admin', function () {
    require_role(['admin']);
    echo '<h1>Espace administration</h1><p>Page réservée à l\'administrateur.</p><p><a href="/">Accueil</a></p>';
});

// 404 personnalisee
Flight::map('notFound', function () {
    Flight::response()->status(404);
    Flight::render('404.php', ['title' => 'Page introuvable']);
});

Flight::start();
