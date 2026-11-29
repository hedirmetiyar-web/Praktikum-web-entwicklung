<?php
session_start();

// Vérifier si l'utilisateur est connecté et est un administrateur
if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$login = $_SESSION['login'];
$page = isset($_GET['page']) ? $_GET['page'] : 'accueil'; // Page par défaut = accueil
$action = isset($_GET['action']) ? $_GET['action'] : '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Panneau d'Administration</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --sidebar-width: 280px;
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --dark-color: #2c3e50;
            --light-color: #ecf0f1;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            display: flex;
            min-height: 100vh;
            background-color: #f8f9fa;
        }
        
        .sidebar {
            width: var(--sidebar-width);
            background-color: var(--dark-color);
            color: white;
            padding: 0;
            position: fixed;
            height: 100vh;
            transition: all 0.3s;
            z-index: 1000;
        }
        
        .sidebar-header {
            padding: 20px;
            background-color: rgba(0, 0, 0, 0.2);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-header h2 {
            margin: 0;
            font-size: 1.5rem;
            display: flex;
            align-items: center;
        }
        
        .sidebar-header h2 i {
            margin-right: 10px;
        }
        
        .sidebar-menu {
            padding: 15px 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            color: white;
            border-left: 3px solid var(--primary-color);
        }
        
        .sidebar-menu a i {
            margin-right: 10px;
            font-size: 1.1rem;
        }
        
        .sidebar-menu a.active {
            background-color: rgba(0, 0, 0, 0.2);
            color: white;
            border-left: 3px solid var(--primary-color);
        }
        
        .submenu {
            background-color: rgba(0, 0, 0, 0.1);
            padding: 5px 0;
            margin-left: 20px;
            border-left: 2px solid var(--primary-color);
        }
        
        .submenu a {
            padding: 8px 20px 8px 35px;
            font-size: 0.9rem;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
            padding: 20px;
        }
        
        .header {
            background-color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--light-color);
        }
        
        /* Styles spécifiques à la page d'accueil */
        .welcome-container {
            background-color: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            text-align: center;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .welcome-title {
            color: var(--primary-color);
            margin-bottom: 20px;
            font-size: 2.5rem;
        }
        
        .welcome-message {
            font-size: 1.2rem;
            margin-bottom: 30px;
            color: var(--dark-color);
        }
        
        .admin-name {
            color: var(--secondary-color);
            font-weight: 600;
        }
        
        .welcome-features {
            text-align: left;
            margin-top: 40px;
        }
        
        .feature-item {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        .feature-item i {
            color: var(--primary-color);
            margin-right: 10px;
            font-size: 1.2rem;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                margin-left: -280px;
            }
            
            .sidebar.active {
                margin-left: 0;
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .welcome-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="bi bi-gear"></i> Administration</h2>
        </div>
        
        <div class="sidebar-menu">
            <!-- Accueil -->
            <a href="?page=accueil" class="<?= $page === 'accueil' ? 'active' : '' ?>">
                <i class="bi bi-house"></i> Accueil
            </a>
            
            <!-- Gestion des étudiants -->
            <a href="?page=gestion_etudiant" class="<?= $page === 'gestion_etudiant' ? 'active' : '' ?>">
                <i class="bi bi-people"></i> Gestion des étudiants
            </a>
            
            <!-- Gestion des départements -->
            <a href="?page=gestion_department" class="<?= $page === 'gestion_department' ? 'active' : '' ?>">
                <i class="bi bi-building"></i> Gestion des départements
            </a>
            
            <!-- Gestion des périodes -->
            <a href="?page=gestion_periode" class="<?= $page === 'gestion_periode' ? 'active' : '' ?>">
                <i class="bi bi-calendar-range"></i> Gestion des périodes
            </a>
            
            <!-- Affectation de stage -->
            <a href="?page=affectation_stage" class="<?= $page === 'affectation_stage' ? 'active' : '' ?>">
                <i class="bi bi-briefcase"></i> Affectation de stage
            </a>
            
            <!-- Gestion des entreprises -->
            <a href="?page=ajout_entreprise" class="<?= $page === 'ajout_entreprise' ? 'active' : '' ?>">
                <i class="bi bi-building-add"></i> Gestion des entreprises
            </a>
            
            <!-- Gestion des agents -->
            <a href="?page=ajouter_agent" class="<?= $page === 'ajouter_agent' ? 'active' : '' ?>">
                <i class="bi bi-person-plus"></i> Gestion des agents
            </a>
            
            <!-- Gestion des administrateurs -->
            <a href="?page=ajout_admin" class="<?= $page === 'ajout_admin' ? 'active' : '' ?>">
                <i class="bi bi-person-gear"></i> Gestion des administrateurs
            </a>
            
            <!-- Déconnexion -->
            <a href="logout.php">
                <i class="bi bi-box-arrow-right"></i> Déconnexion
            </a>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="main-content">
        <div class="header">
            <h4 class="mb-0"><?= ucfirst(str_replace('_', ' ', $page)) ?></h4>
            <div class="user-info">
                <span>Connecté en tant que <strong><?= htmlspecialchars($login) ?></strong></span>
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($login) ?>&background=<?= dechex(crc32($login) % 0xFFFFFF) ?>" alt="Profil">
            </div>
        </div>
        
        <div class="container">
            <?php if ($page === 'accueil'): ?>
                <!-- Contenu de la page d'accueil -->
                <div class="welcome-container">
                    <h1 class="welcome-title">Bienvenue dans le panneau d'administration</h1>
                    
                    <div class="welcome-message">
                        Bonjour <span class="admin-name"><?= htmlspecialchars($login) ?></span>,<br>
                        Vous êtes connecté en tant qu'administrateur du système.
                    </div>
                    
                        
                
                    </div>
                </div>
            <?php else: ?>
                <?php
                // Inclure les autres pages
                $pages = [
                    'gestion_etudiant' => 'gestion_etudiant.php',
                    'gestion_department' => 'gestion_department.php',
                    'gestion_periode' => 'gestion_periode.php',
                    'affectation_stage' => 'affectation_stage.php',
                    'ajout_entreprise' => 'ajout_entreprise.php',
                    'ajout_admin' => 'ajout_admin.php',
                    'ajouter_agent' => 'gestion_agent.php'
                ];
                
                $page_file = $pages[$page] ?? '404.php';
                
                if (file_exists($page_file)) {
                    include $page_file;
                } else {
                    echo '<div class="alert alert-danger">Page introuvable</div>';
                }
                ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>