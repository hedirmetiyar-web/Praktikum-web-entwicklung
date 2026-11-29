<?php
session_start();

if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'agent_de_stage') {
    header('Location: index.php');
    exit();
}

// Configuration de la base de données
$servername = "localhost";  // ou l'adresse de votre serveur MySQL
$dbname = "stage"; // le nom de votre base de données
$username = "root";          // votre nom d'utilisateur MySQL
$password = "";              // votre mot de passe MySQL

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Requêtes pour les statistiques
    $stats = [
        'etudiants' => $conn->query("SELECT COUNT(*) FROM etudiants")->fetchColumn(),
        'entreprises' => $conn->query("SELECT COUNT(*) FROM entreprises")->fetchColumn(),
        'stages' => $conn->query("SELECT COUNT(*) FROM stages")->fetchColumn(),
        'periodes_actives' => $conn->query("SELECT COUNT(*) FROM periodes WHERE date_fin >= CURDATE()")->fetchColumn()
    ];

    // Récupérer les 5 derniers stages
    $derniers_stages = $conn->query(
        "SELECT s.id, e.nom, e.prenom, ent.nom as entreprise, s.date_debut
         FROM stages s
         JOIN etudiants e ON s.etudiant_id = e.id
         JOIN entreprises ent ON s.entreprise_id = ent.id
         ORDER BY s.date_creation DESC LIMIT 5"
    )->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    // Gestion des erreurs
    error_log("Erreur de connexion à la base de données: " . $e->getMessage());

    // Valeurs par défaut en cas d'erreur
    $stats = [
        'etudiants' => 0,
        'entreprises' => 0,
        'stages' => 0,
        'periodes_actives' => 0
    ];
    $derniers_stages = [];
}

$login = $_SESSION['login'];
$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title> Agent de stage</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #007bff; /* Bleu principal */
            --secondary: #6c757d; /* Gris secondaire */
            --bg-light: #f8f9fa; /* Fond clair */
            --bg-dark: #343a40; /* Fond sombre */
            --text-light: #ffffff;
            --text-dark: #495057;
            --accent: #28a745; /* Vert accent */
            --border: #dee2e6;
            --radius: 0.5rem;
            --shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
            --sidebar-width: 280px;
            --transition: all 0.3s ease-in-out;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', sans-serif;
            display: flex;
            min-height: 100vh;
            background-color: var(--bg-light);
            color: var(--text-dark);
            line-height: 1.6;
        }

        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--bg-dark);
            color: var(--text-light);
            padding: 2rem;
            box-shadow: 2px 0 15px rgba(0, 0, 0, 0.1);
            display: flex;
            flex-direction: column;
            transition: var(--transition);
        }

        .sidebar h2 {
            font-size: 1.75rem;
            font-weight: 700;
            margin-bottom: 2.5rem;
            text-align: center;
        }

        .sidebar a {
            color: var(--text-light);
            text-decoration: none;
            padding: 1rem 1.5rem;
            margin-bottom: 0.75rem;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            transition: background-color 0.2s ease-in-out;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .sidebar a i {
            margin-right: 0.75rem;
            font-size: 1.1rem;
        }

        .main-content {
            flex-grow: 1;
            padding: 2rem;
            overflow-y: auto;
        }

        .container {
            background-color: #fff;
            padding: 2rem;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }

        .container h1 {
            font-size: 2.2rem;
            color: var(--primary);
            margin-bottom: 1.5rem;
            border-bottom: 2px solid var(--border);
            padding-bottom: 1rem;
        }

        .welcome-card {
            background: linear-gradient(135deg, var(--primary) 0%, #6366f1 100%);
            color: white;
            border-radius: var(--radius);
            padding: 2.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }

        .welcome-card h1 {
            color: white;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            padding-bottom: 1.2rem;
            margin-bottom: 1.5rem;
        }

        .welcome-card p {
            font-size: 1.1rem;
            line-height: 1.8;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .stat-card i {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .stat-card h3 {
            font-size: 1.5rem;
            margin-top: 0;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .stat-card .number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--accent);
        }

        .stat-card .btn {
            display: inline-block;
            padding: 0.75rem 1.25rem;
            margin-top: 1rem;
            background-color: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: var(--radius);
            transition: background-color 0.2s ease-in-out;
        }

        .stat-card .btn:hover {
            background-color: #0056b3;
        }

        .recent-list {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 1.5rem;
        }

        .recent-list h2 {
            font-size: 1.75rem;
            color: var(--primary);
            margin-bottom: 1.2rem;
            border-bottom: 1px solid var(--border);
            padding-bottom: 0.8rem;
        }

        .recent-item {
            padding: 1rem 0;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .recent-item:last-child {
            border-bottom: none;
        }

        .recent-item strong {
            font-weight: 600;
            color: var(--text-dark);
        }

        .recent-item small {
            color: var(--secondary);
        }

        .submenu {
            margin-left: 1.5rem;
            margin-top: 0.5rem;
        }

        .submenu a {
            font-size: 0.95rem;
            padding: 0.75rem 1rem;
            display: block;
            margin-bottom: 0.5rem;
            border-radius: var(--radius);
            background-color: rgba(255, 255, 255, 0.05);
        }

        .submenu a:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        @media (max-width: 768px) {
            body {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                position: fixed;
                top: 0;
                left: 0;
                z-index: 100;
                flex-direction: row;
                align-items: center;
                justify-content: space-around;
                padding: 0.75rem;
                height: auto;
                overflow-x: auto;
            }
            .sidebar h2 {
                margin-bottom: 0;
                font-size: 1.2rem;
            }
            .sidebar a {
                margin-bottom: 0;
                padding: 0.5rem 0.75rem;
                font-size: 0.9rem;
            }
            .sidebar i {
                margin-right: 0.5rem;
            }
            .main-content {
                margin-top: auto; /* Adjust as needed based on sidebar height */
                padding-top: calc(2rem + 60px); /* Example adjustment */
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><i class="fas fa-user-tie"></i> Agent de stage</h2>
        <a href="?page=dashboard" class="<?= $page === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> Accueil
        </a>
        <a href="?page=gestion_periode" class="<?= $page === 'gestion_periode' ? 'active' : '' ?>">
            <i class="fas fa-calendar"></i> Gestion des périodes
        </a>
        <a href="?page=affectation_stage" class="<?= $page === 'affectation_stage' ? 'active' : '' ?>">
            <i class="fas fa-briefcase"></i> Affectation de stage
        </a>
        <a href="?page=ajout_entreprise" class="<?= $page === 'ajout_entreprise' ? 'active' : '' ?>">
            <i class="fas fa-building"></i> Entreprises
        </a>
        <a href="?page=gestion_etudiant" class="<?= $page === 'gestion_etudiant' ? 'active' : '' ?>">
                <i class="bi bi-people"></i> Gestion des étudiants
        </a>
        <a href="?page=profil" class="<?= $page === 'profil' ? 'active' : '' ?>">
            <i class="fas fa-user-cog"></i> Mon profil
        </a>
        <a href="logout.php">
            <i class="fas fa-sign-out-alt"></i> Déconnexion
        </a>
    </div>

    <div class="main-content">
        <?php if($page === 'dashboard'): ?>
            <div class="welcome-card">
                <h1>Bienvenue, <?= htmlspecialchars($login) ?> !</h1>
                <p>Vous êtes connecté en tant qu'agent de stage</p>
            </div>

    
            <div class="recent-list">
                <?php if(!empty($derniers_stages)): ?>
                    <?php foreach($derniers_stages as $stage): ?>
                        <div class="recent-item">
                            <div>
                                <strong><?= htmlspecialchars($stage['prenom']) ?> <?= htmlspecialchars($stage['nom']) ?></strong>
                                <p><?= htmlspecialchars($stage['entreprise']) ?></p>
                            </div>
                            <div>
                                <small>Début: <?= date('d/m/Y', strtotime($stage['date_debut'])) ?></small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                <?php endif; ?>
            </div>

        <?php else: ?>
            <div class="container">
                <?php
                switch ($page) {
                    case 'gestion_periode':
                        include 'gestion_periode.php';
                        break;
                    case 'affectation_stage':
                        include 'affectation_stage.php';
                        break;
                    case 'ajout_entreprise':
                        include 'ajout_entreprise.php';
                        break;
                    case 'gestion_etudiant':
                        include 'gestion_etudiant.php';
                        break;
                    case 'profil':
                        include 'profile_agent.php';
                        break;
                    default:
                        echo "<h1>Page introuvable</h1>";
                        break;
                }
                ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>