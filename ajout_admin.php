<?php
// Activation des erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Session
if (session_status() === PHP_SESSION_NONE) session_start();

// Vérification admin
if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Connexion DB
require 'db.php';

// Gestion des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    $response = ['success' => false, 'message' => ''];
    
    try {
        switch ($_POST['ajax_action']) {
            case 'ajouter_admin':
                // Validation des données
                $errors = [];
                if (empty($_POST['login'])) $errors[] = "Login requis";
                if (strlen($_POST['mot_de_passe']) < 6) $errors[] = "Mot de passe trop court (6 caractères min)";
                
                if (!empty($errors)) {
                    throw new Exception(implode("<br>", $errors));
                }
                
                // Insertion admin (mot de passe en clair)
                $stmt = $pdo->prepare("INSERT INTO users (login, mot_de_passe, role) VALUES (?, ?, 'admin')");
                $stmt->execute([
                    $_POST['login'], 
                    $_POST['mot_de_passe'] // Stockage en clair
                ]);
                
                $response = ['success' => true, 'message' => 'Administrateur ajouté avec succès'];
                break;
                
            case 'modifier_admin':
                if (!isset($_POST['id'])) throw new Exception("ID administrateur manquant");
                
                $stmt = $pdo->prepare("UPDATE users SET login = ? WHERE id = ? AND role = 'admin'");
                $stmt->execute([$_POST['login'], $_POST['id']]);
                
                $response = ['success' => true, 'message' => 'Administrateur modifié avec succès'];
                break;
                
            case 'supprimer_admin':
                if (!isset($_POST['id'])) throw new Exception("ID administrateur manquant");
                
                // Empêcher la suppression de soi-même
                if ($_POST['id'] == $_SESSION['utilisateur_id']) {
                    throw new Exception("Vous ne pouvez pas supprimer votre propre compte");
                }
                
                $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'admin'")->execute([$_POST['id']]);
                $response = ['success' => true, 'message' => 'Administrateur supprimé avec succès'];
                break;
        }
    } catch (PDOException $e) {
        $response['message'] = "Erreur DB: " . $e->getMessage();
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Récupération des administrateurs
try {
    $admins = $pdo->query("SELECT id, login FROM users WHERE role = 'admin' ORDER BY login")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur lors de la récupération des administrateurs: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des administrateurs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .container { background-color: white; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); padding: 25px; }
        .table-responsive { margin-top: 20px; }
        .action-buttons a { margin-right: 5px; }
        .modal-header { background-color: #f8f9fa; border-bottom: 1px solid #dee2e6; }
        .search-container { margin-bottom: 20px; }
    </style>
</head>
<body>
  
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Liste des administrateurs</h2>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#adminModal" data-action="admin.php?page=ajout_admin">+ Ajouter</button>
        </div>
        
        <div class="search-container">
            <div class="input-group mb-3">
                <input type="text" id="globalSearch" class="form-control" placeholder="Rechercher un administrateur..." aria-label="Rechercher un administrateur">
                <button class="btn btn-outline-secondary" type="button" id="searchButton">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-search" viewBox="0 0 16 16">
                        <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"/>
                    </svg>
                </button>
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Login</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="adminsTable">
                    <?php foreach ($admins as $admin): ?>
                        <tr id="admin-<?= $admin['id'] ?>">
                            <td><?= htmlspecialchars($admin['login']) ?></td>
                            <td class="action-buttons">
                                <button class="btn btn-sm btn-warning" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#adminModal"
                                        data-action="modifier_admin"
                                        data-id="<?= $admin['id'] ?>"
                                        data-login="<?= htmlspecialchars($admin['login']) ?>">
                                    Modifier
                                </button>
                                <?php if ($admin['id'] != $_SESSION['utilisateur_id']): ?>
                                    <button class="btn btn-sm btn-danger supprimer-admin" 
                                            data-id="<?= $admin['id'] ?>">
                                        Supprimer
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal pour ajout/modification -->
    <div class="modal fade" id="adminModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Ajouter un administrateur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="adminForm">
                        <input type="hidden" id="action" name="ajax_action" value="ajouter_admin">
                        <input type="hidden" id="admin_id" name="id" value="">
                        
                        <div class="mb-3">
                            <label for="login" class="form-label">Login *</label>
                            <input type="text" class="form-control" id="login" name="login" required>
                        </div>
                        
                        <div class="mb-3" id="passwordField">
                            <label for="mot_de_passe" class="form-label">Mot de passe *</label>
                            <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" minlength="6" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" id="saveAdmin">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Barre de recherche
        document.getElementById('globalSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#adminsTable tr');
            
            rows.forEach(row => {
                const login = row.querySelector('td').textContent.toLowerCase();
                row.style.display = login.includes(searchTerm) ? '' : 'none';
            });
        });

        // Gestion du modal
        const adminModal = document.getElementById('adminModal');
        adminModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const action = button.getAttribute('data-action');
            const modalTitle = document.getElementById('modalTitle');
            const actionField = document.getElementById('action');
            const passwordField = document.getElementById('passwordField');
            
            actionField.value = action;
            modalTitle.textContent = action === 'admin.php?page=ajout_admin' ? 'Ajouter un administrateur' : 'Modifier administrateur';
            
            if (action === 'admin.php?page=ajout_admin') {
                document.getElementById('adminForm').reset();
                passwordField.style.display = 'block';
                document.getElementById('mot_de_passe').required = true;
            } else {
                passwordField.style.display = 'none';
                document.getElementById('mot_de_passe').required = false;
                
                // Remplir le formulaire
                document.getElementById('admin_id').value = button.getAttribute('data-id');
                document.getElementById('login').value = button.getAttribute('data-login');
            }
        });

        // Enregistrement
        document.getElementById('saveAdmin').addEventListener('click', function() {
            const form = document.getElementById('adminForm');
            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }
            
            const formData = new FormData(form);
            
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                alert('Erreur: ' + error);
            });
        });

        // Suppression
        document.querySelectorAll('.supprimer-admin').forEach(button => {
            button.addEventListener('click', function() {
                if (!confirm('Êtes-vous sûr de vouloir supprimer cet administrateur ?')) return;
                
                const id = this.getAttribute('data-id');
                
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `ajax_action=supprimer_admin&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        document.getElementById(`admin-${id}`).remove();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Erreur: ' + error);
                });
            });
        });
    </script>
</body>
</html>