<?php
// Activation des erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérification admin
if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Connexion DB
require 'db.php';

// Gestion des actions AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    try {
        switch ($_POST['ajax_action']) {
            case 'ajouter_agent':
                // Validation des données
                $required = ['nom', 'prenom', 'login', 'num_tel', 'mot_de_passe'];
                foreach ($required as $field) {
                    if (empty(trim($_POST[$field]))) {
                        throw new Exception("Le champ $field est requis");
                    }
                }

                // Nettoyage des données
                $nom = htmlspecialchars(trim($_POST['nom']));
                $prenom = htmlspecialchars(trim($_POST['prenom']));
                $login = filter_var(trim($_POST['login']), FILTER_SANITIZE_EMAIL);
                $num_tel = preg_replace('/[^0-9]/', '', trim($_POST['num_tel']));
                $mot_de_passe = trim($_POST['mot_de_passe']);

                if (!filter_var($login, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Login (email) invalide");
                }

                if (strlen($num_tel) < 8 || strlen($num_tel) > 15) {
                    throw new Exception("Téléphone invalide (8 à 15 chiffres requis)");
                }

                // Vérifier si le login existe déjà
                $stmt = $pdo->prepare("SELECT id FROM users WHERE login = ?");
                $stmt->execute([$login]);
                if ($stmt->fetch()) {
                    throw new Exception("Ce login est déjà utilisé");
                }

                $pdo->beginTransaction();

                $role = 'agent_de_stage'; // Valeur conforme à l'ENUM

                // Insertion user (sans hashage)
                $stmt = $pdo->prepare("INSERT INTO users (login, mot_de_passe, role) VALUES (?, ?, ?)");
                $stmt->execute([$login, $mot_de_passe, $role]);
                $user_id = $pdo->lastInsertId();

                // Insertion agent (sans hashage)
                $stmt = $pdo->prepare("INSERT INTO agents (nom_ag, prenom_ag, login, mot_de_passe, num_tel) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nom, $prenom, $login, $mot_de_passe, $num_tel]);

                $pdo->commit();
                $response = ['success' => true, 'message' => 'Agent ajouté avec succès'];
                break;

            case 'modifier_agent':
                if (empty($_POST['id'])) {
                    throw new Exception("ID agent manquant");
                }

                // Nettoyage des données
                $id = (int)$_POST['id'];
                $nom = htmlspecialchars(trim($_POST['nom']));
                $prenom = htmlspecialchars(trim($_POST['prenom']));
                $login = filter_var(trim($_POST['login']), FILTER_SANITIZE_EMAIL);
                $num_tel = preg_replace('/[^0-9]/', '', trim($_POST['num_tel']));

                if (!filter_var($login, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("Login (email) invalide");
                }

                if (strlen($num_tel) < 8 || strlen($num_tel) > 15) {
                    throw new Exception("Téléphone invalide (8 à 15 chiffres requis)");
                }

                // Vérifier si le login existe déjà pour un autre agent
                $stmt = $pdo->prepare("SELECT id FROM agents WHERE login = ? AND id != ?");
                $stmt->execute([$login, $id]);
                if ($stmt->fetch()) {
                    throw new Exception("Ce login est déjà utilisé par un autre agent");
                }

                // Mise à jour de l'agent
                $stmt = $pdo->prepare("UPDATE agents SET nom_ag = ?, prenom_ag = ?, login = ?, num_tel = ? WHERE id = ?");
                $stmt->execute([$nom, $prenom, $login, $num_tel, $id]);

                // Mise à jour du login dans users
                $stmt = $pdo->prepare("UPDATE users SET login = ? WHERE login = (SELECT login FROM agents WHERE id = ? LIMIT 1)");
                $stmt->execute([$login, $id]);

                $response = ['success' => true, 'message' => 'Agent modifié avec succès'];
                break;

            case 'supprimer_agent':
                if (empty($_POST['id'])) {
                    throw new Exception("ID agent manquant");
                }

                $id = (int)$_POST['id'];
                $pdo->beginTransaction();

                // Récupérer le login
                $stmt = $pdo->prepare("SELECT login FROM agents WHERE id = ?");
                $stmt->execute([$id]);
                $login = $stmt->fetchColumn();

                if (!$login) {
                    throw new Exception("Agent introuvable");
                }

                // Supprimer l'agent
                $stmt = $pdo->prepare("DELETE FROM agents WHERE id = ?");
                $stmt->execute([$id]);

                // Supprimer l'utilisateur
                $stmt = $pdo->prepare("DELETE FROM users WHERE login = ?");
                $stmt->execute([$login]);

                $pdo->commit();
                $response = ['success' => true, 'message' => 'Agent supprimé avec succès'];
                break;

            default:
                throw new Exception('Action non supportée');
        }
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $response['message'] = "Erreur de base de données: " . $e->getMessage();
        error_log("DB Error: " . $e->getMessage());
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
        error_log("Error: " . $e->getMessage());
    }

    echo json_encode($response);
    exit();
}

// Récupération des agents pour l'affichage
try {
    $stmt = $pdo->query("SELECT * FROM agents ORDER BY nom_ag, prenom_ag");
    $agents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur lors de la récupération des agents: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des agents</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .container { background-color: white; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); padding: 25px; }
        .table-responsive { margin-top: 20px; }
        .action-buttons .btn { margin-right: 5px; }
        .required-field::after { content: " *"; color: red; }
        #alertContainer { position: fixed; top: 20px; right: 20px; z-index: 1000; }
        .alert-floating { max-width: 400px; animation: slideIn 0.3s ease-out; }
        @keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .fade-out { animation: fadeOut 0.5s ease-out; }
        @keyframes fadeOut { to { opacity: 0; } }
        .table-hover tbody tr:hover { background-color: rgba(0, 123, 255, 0.05); }
    </style>
</head>
<body>
    <div id="alertContainer"></div>
    
    <div class="container">
        <h1 class="mb-4"><i class="bi bi-people-fill"></i> Gestion des agents</h1>
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2><i class="bi bi-list-ul"></i> Liste des agents</h2>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#agentModal" data-action="ajouter_agent">
                <i class="bi bi-person-plus"></i> Ajouter un agent
            </button>
        </div>
        
        <div class="search-container mb-3">
            <div class="input-group">
                <input type="text" id="globalSearch" class="form-control" placeholder="Rechercher...">
                <button class="btn btn-outline-secondary" type="button" id="searchButton">
                    <i class="bi bi-search"></i>
                </button>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Login</th>
                        <th>Téléphone</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="agentsTable">
                    <?php foreach ($agents as $agent): ?>
                    <tr id="agent-<?= htmlspecialchars($agent['id']) ?>">
                        <td><?= htmlspecialchars($agent['id']) ?></td>
                        <td><?= htmlspecialchars($agent['nom_ag']) ?></td>
                        <td><?= htmlspecialchars($agent['prenom_ag']) ?></td>
                        <td><?= htmlspecialchars($agent['login']) ?></td>
                        <td><?= htmlspecialchars($agent['num_tel']) ?></td>
                        <td class="action-buttons">
                            <button class="btn btn-sm btn-warning" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#agentModal"
                                    data-action="modifier_agent"
                                    data-id="<?= htmlspecialchars($agent['id']) ?>"
                                    data-nom="<?= htmlspecialchars($agent['nom_ag']) ?>"
                                    data-prenom="<?= htmlspecialchars($agent['prenom_ag']) ?>"
                                    data-login="<?= htmlspecialchars($agent['login']) ?>"
                                    data-num_tel="<?= htmlspecialchars($agent['num_tel']) ?>">
                                <i class="bi bi-pencil"></i> Modifier
                            </button>
                            <button class="btn btn-sm btn-danger supprimer-agent" 
                                    data-id="<?= htmlspecialchars($agent['id']) ?>">
                                <i class="bi bi-trash"></i> Supprimer
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal pour ajout/modification -->
    <div class="modal fade" id="agentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Ajouter un agent</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="agentForm">
                        <input type="hidden" id="action" name="ajax_action" value="ajouter_agent">
                        <input type="hidden" id="agent_id" name="id" value="">
                        
                        <div class="mb-3">
                            <label for="nom" class="form-label required-field">Nom</label>
                            <input type="text" class="form-control" id="nom" name="nom" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="prenom" class="form-label required-field">Prénom</label>
                            <input type="text" class="form-control" id="prenom" name="prenom" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="login" class="form-label required-field">Login (Email)</label>
                            <input type="email" class="form-control" id="login" name="login" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="num_tel" class="form-label required-field">Téléphone</label>
                            <input type="tel" class="form-control" id="num_tel" name="num_tel" 
                                   pattern="[0-9]{8,15}" title="8 à 15 chiffres" required>
                            <small class="text-muted">Format: 0612345678</small>
                        </div>
                        
                        <div class="mb-3" id="passwordField">
                            <label for="mot_de_passe" class="form-label required-field">Mot de passe</label>
                            <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" 
                                   minlength="6" required>
                            <small class="text-muted">6 caractères minimum</small>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" id="saveAgent">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fonction pour afficher les alertes
        function showAlert(type, message) {
            const alertContainer = document.getElementById('alertContainer');
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show alert-floating`;
            alertDiv.innerHTML = `
                <i class="bi ${type === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            
            alertContainer.appendChild(alertDiv);
            
            setTimeout(() => {
                alertDiv.classList.add('fade-out');
                setTimeout(() => alertDiv.remove(), 500);
            }, 5000);
        }

        // Barre de recherche
        document.getElementById('globalSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            document.querySelectorAll('#agentsTable tr').forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Gestion du modal
        const agentModal = new bootstrap.Modal(document.getElementById('agentModal'));
        document.getElementById('agentModal').addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const action = button.getAttribute('data-action');
            document.getElementById('modalTitle').textContent = action === 'ajouter_agent' ? 'Ajouter un agent' : 'Modifier agent';
            document.getElementById('action').value = action;
            
            if (action === 'ajouter_agent') {
                document.getElementById('agentForm').reset();
                document.getElementById('passwordField').style.display = 'block';
            } else {
                document.getElementById('passwordField').style.display = 'none';
                document.getElementById('agent_id').value = button.getAttribute('data-id');
                document.getElementById('nom').value = button.getAttribute('data-nom');
                document.getElementById('prenom').value = button.getAttribute('data-prenom');
                document.getElementById('login').value = button.getAttribute('data-login');
                document.getElementById('num_tel').value = button.getAttribute('data-num_tel');
            }
        });

        // Enregistrement
        document.getElementById('saveAgent').addEventListener('click', async function() {
            const form = document.getElementById('agentForm');
            const formData = new FormData(form);
            
            try {
                // Validation côté client
                if (!/^[0-9]{8,15}$/.test(formData.get('num_tel'))) {
                    throw new Error('Le téléphone doit contenir 8 à 15 chiffres');
                }
                
                if (formData.get('ajax_action') === 'ajouter_agent' && formData.get('mot_de_passe').length < 6) {
                    throw new Error('Le mot de passe doit contenir au moins 6 caractères');
                }
                
                const response = await fetch('gestion_agent.php', {
                    method: 'POST',
                    body: formData
                });
                
               
                
                if (!response.ok) throw new Error('Erreur réseau');
                
                const data = await response.json();
                
                if (data.success) {
                    showAlert('success', data.message);
                    setTimeout(() => {
                        agentModal.hide();
                        window.location.reload();
                    }, 1500);
                } else {
                    throw new Error(data.message || 'Erreur inconnue');
                }
            } catch (error) {
                console.error('Erreur:', error);
                showAlert('danger', error.message);
            }
        });

        // Suppression
        document.querySelectorAll('.supprimer-agent').forEach(button => {
            button.addEventListener('click', async function() {
                const agentId = this.getAttribute('data-id');
                const agentName = this.closest('tr').querySelector('td:nth-child(2)').textContent + ' ' + 
                                 this.closest('tr').querySelector('td:nth-child(3)').textContent;
                
                if (!confirm(`Êtes-vous sûr de vouloir supprimer l'agent ${agentName} ?`)) return;
                
                try {
                    const response = await fetch('gestion_agent.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `ajax_action=supprimer_agent&id=${agentId}`
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        showAlert('success', data.message);
                        document.getElementById(`agent-${agentId}`).remove();
                    } else {
                        throw new Error(data.message);
                    }
                } catch (error) {
                    showAlert('danger', error.message);
                }
            });
        });
    </script>
</body>
</html>