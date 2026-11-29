<?php
// Activation du rapport d'erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Journalisation des données de session pour débogage
error_log("Données de session: " . print_r($_SESSION, true));

// Vérification de l'authentification
if (!isset($_SESSION['utilisateur_id'])) {
    die("Erreur: Utilisateur non connecté");
}

// Vérification du rôle
if ($_SESSION['role'] !== 'agent_de_stage') {
    die("Erreur: Accès non autorisé");
}

// Configuration de la base de données
$config = [
    'host' => 'localhost',
    'dbname' => 'stage',
    'username' => 'root',
    'password' => ''
];

try {
    // Connexion à la base de données
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8";
    $conn = new PDO($dsn, $config['username'], $config['password']);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Vérification de l'existence de l'agent
    $check_query = "SELECT COUNT(*) FROM agents WHERE id = :id";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bindValue(':id', $_SESSION['utilisateur_id'], PDO::PARAM_INT);
    $check_stmt->execute();
    
    if ($check_stmt->fetchColumn() == 0) {
        throw new Exception("Aucun enregistrement trouvé dans la table agents pour l'ID: " . $_SESSION['utilisateur_id']);
    }

    // Récupération des informations de l'agent
   $query = "
    SELECT 
        a.id,
        a.nom_ag AS nom,
        a.prenom_ag AS prenom,
        a.login,
        a.num_tel AS telephone
    FROM agents a
    INNER JOIN utilisateurs u ON a.login = u.login
    WHERE u.id = :user_id
";
    
    $stmt = $conn->prepare($query);
    $stmt->bindValue(':id', $_SESSION['utilisateur_id'], PDO::PARAM_INT);
    $stmt->execute();
    $agent = $stmt->fetch();

    if (!$agent) {
        throw new Exception("Échec de récupération des données bien que l'ID existe");
    }

} catch (PDOException $e) {
    $error = "Erreur de base de données: " . $e->getMessage();
    error_log($error);
} catch (Exception $e) {
    $error = $e->getMessage();
    error_log($error);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil Agent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .profile-card {
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
            background: white;
        }
        .profile-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #dee2e6;
        }
        .profile-detail {
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #f1f1f1;
        }
        .detail-label {
            font-weight: 600;
            color: #495057;
            min-width: 150px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="profile-card">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <h4 class="alert-heading">
                        <i class="fas fa-exclamation-triangle me-2"></i>Erreur
                    </h4>
                    <p><?= htmlspecialchars($error) ?></p>
                    <hr>
                    <p class="mb-0">
                        ID Utilisateur: <?= htmlspecialchars($_SESSION['utilisateur_id'] ?? 'N/A') ?>
                    </p>
                    <p class="mb-0">
                        Veuillez contacter le support technique avec ces informations.
                    </p>
                </div>
            <?php elseif ($agent): ?>
                <div class="profile-header">
                    <h2>
                        <i class="fas fa-user-tie me-2"></i>
                        Profil Agent
                    </h2>
                    <p class="text-muted">Gérez vos informations personnelles</p>
                </div>

                <div class="profile-content">
                    <div class="profile-detail">
                        <span class="detail-label">ID Agent:</span>
                        <?= htmlspecialchars($agent['id']) ?>
                    </div>
                    <div class="profile-detail">
                        <span class="detail-label">Nom:</span>
                        <?= htmlspecialchars($agent['nom']) ?>
                    </div>
                    <div class="profile-detail">
                        <span class="detail-label">Prénom:</span>
                        <?= htmlspecialchars($agent['prenom']) ?>
                    </div>
                    <div class="profile-detail">
                        <span class="detail-label">Identifiant:</span>
                        <?= htmlspecialchars($agent['login']) ?>
                    </div>
                    <div class="profile-detail">
                        <span class="detail-label">Téléphone:</span>
                        <?= htmlspecialchars($agent['telephone'] ?? 'Non renseigné') ?>
                    </div>
                    <div class="profile-detail">
                        <span class="detail-label">Membre depuis:</span>
                        <?= htmlspecialchars($agent['date_creation'] ?? 'Date inconnue') ?>
                    </div>
                </div>

                <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                    <a href="edit_profile.php" class="btn btn-primary">
                        <i class="fas fa-edit me-1"></i> Modifier le profil
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>