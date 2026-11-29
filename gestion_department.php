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

// Initialisation des variables
$departments = [];

// Gestion des actions AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    $response = ['success' => false, 'message' => ''];
    
    try {
        $pdo->beginTransaction();
        
        switch ($_POST['ajax_action']) {
            case 'ajouter':
                if (empty($_POST['nom_department']) || empty($_POST['responsable'])) {
                    throw new Exception("Tous les champs sont obligatoires");
                }
                
                $stmt = $pdo->prepare("INSERT INTO departments (nom_department, responsable) VALUES (?, ?)");
                $stmt->execute([$_POST['nom_department'], $_POST['responsable']]);
                $newId = $pdo->lastInsertId();
                
                $response = [
                    'success' => true,
                    'message' => 'Département ajouté avec succès',
                    'id' => $newId,
                    'nom_department' => $_POST['nom_department'],
                    'responsable' => $_POST['responsable']
                ];
                break;
                
            case 'modifier':
                if (empty($_POST['id']) || empty($_POST['nom_department']) || empty($_POST['responsable'])) {
                    throw new Exception("Tous les champs sont obligatoires");
                }
                
                $stmt = $pdo->prepare("UPDATE departments SET nom_department = ?, responsable = ? WHERE id = ?");
                $stmt->execute([$_POST['nom_department'], $_POST['responsable'], $_POST['id']]);
                
                $response = [
                    'success' => true,
                    'message' => 'Département modifié avec succès',
                    'id' => $_POST['id'],
                    'nom_department' => $_POST['nom_department'],
                    'responsable' => $_POST['responsable']
                ];
                break;
                
            case 'supprimer':
                if (empty($_POST['id'])) {
                    throw new Exception("ID manquant");
                }
                
                $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                
                $response = [
                    'success' => true,
                    'message' => 'Département supprimé avec succès',
                    'id' => $_POST['id']
                ];
                break;
        }
        
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $response['message'] = "Erreur DB: " . $e->getMessage();
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Récupération des départements
try {
    $departments = $pdo->query("SELECT * FROM departments ORDER BY nom_department")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erreur lors de la récupération des départements: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Départements</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .container { background-color: white; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); padding: 25px; }
        .table-responsive { margin-top: 20px; }
        .action-buttons a { margin-right: 5px; }
        .modal-header { background-color: #f8f9fa; border-bottom: 1px solid #dee2e6; }
        .search-container { margin-bottom: 20px; }
        #formContainer { display: none; }
    </style>
</head>
<body>
   
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Liste des départements</h2>
            <button id="btnAjouter" class="btn btn-success">
                <i class="bi bi-plus-circle"></i> Ajouter
            </button>
        </div>
        
    
        
        <!-- Formulaire (masqué par défaut) -->
        <div id="formContainer" class="card mb-4 shadow-sm">
            <div class="card-header">
                <h5 class="mb-0" id="formTitle">Ajouter un département</h5>
            </div>
            <div class="card-body">
                <form id="departmentForm">
                    <input type="hidden" id="departmentId" name="id" value="">
                    <input type="hidden" name="ajax_action" id="formAction" value="ajouter">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nom_department" class="form-label">Nom du département *</label>
                            <input type="text" class="form-control" id="nom_department" name="nom_department" required>
                        </div>
                        <div class="col-md-6">
                            <label for="responsable" class="form-label">Responsable *</label>
                            <input type="text" class="form-control" id="responsable" name="responsable" required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-circle"></i> Enregistrer
                            </button>
                            <button type="button" id="btnAnnuler" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Annuler
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Liste des départements -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Responsable</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="departmentsTable">
                    <?php foreach ($departments as $department): ?>
                        <tr id="department-<?= $department['id'] ?>">
                            <td><?= $department['id'] ?></td>
                            <td><?= htmlspecialchars($department['nom_department']) ?></td>
                            <td><?= htmlspecialchars($department['responsable']) ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning btn-modifier" 
                                        data-id="<?= $department['id'] ?>"
                                        data-nom="<?= htmlspecialchars($department['nom_department']) ?>"
                                        data-responsable="<?= htmlspecialchars($department['responsable']) ?>">
                                    <i class="bi bi-pencil"></i> Modifier
                                </button>
                                <button class="btn btn-sm btn-danger btn-supprimer" 
                                        data-id="<?= $department['id'] ?>">
                                    <i class="bi bi-trash"></i> Supprimer
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table> 
        </div>
    </div>

    <!-- JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const formContainer = document.getElementById('formContainer');
        const btnAjouter = document.getElementById('btnAjouter');
        const btnAnnuler = document.getElementById('btnAnnuler');
        const departmentForm = document.getElementById('departmentForm');
        const formTitle = document.getElementById('formTitle');
        const formAction = document.getElementById('formAction');
        const departmentId = document.getElementById('departmentId');
        
        // Afficher le formulaire d'ajout
        btnAjouter.addEventListener('click', function() {
            departmentForm.reset();
            formTitle.textContent = 'Ajouter un département';
            formAction.value = 'ajouter';
            departmentId.value = '';
            formContainer.style.display = 'block';
        });
        
        // Masquer le formulaire
        btnAnnuler.addEventListener('click', function() {
            formContainer.style.display = 'none';
        });
        
        // Remplir le formulaire pour modification
        document.querySelectorAll('.btn-modifier').forEach(btn => {
            btn.addEventListener('click', function() {
                formTitle.textContent = 'Modifier le département';
                formAction.value = 'modifier';
                departmentId.value = this.dataset.id;
                document.getElementById('nom_department').value = this.dataset.nom;
                document.getElementById('responsable').value = this.dataset.responsable;
                formContainer.style.display = 'block';
            });
        });
        
        // Gestion de la suppression
        document.querySelectorAll('.btn-supprimer').forEach(btn => {
            btn.addEventListener('click', function() {
                if (!confirm('Êtes-vous sûr de vouloir supprimer ce département ?')) return;
                
                const id = this.dataset.id;
                
                fetch('<?= basename(__FILE__) ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `ajax_action=supprimer&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        document.getElementById(`department-${id}`).remove();
                    } else {
                        alert('Erreur: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Erreur: ' + error);
                });
            });
        });
        
        // Soumission du formulaire
        departmentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('<?= basename(__FILE__) ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    
                    if (formAction.value === 'ajouter') {
                        // Ajouter la nouvelle ligne
                        const newRow = `
                            <tr id="department-${data.id}">
                                <td>${data.id}</td>
                                <td>${data.nom_department}</td>
                                <td>${data.responsable}</td>
                                <td>
                                    <button class="btn btn-sm btn-warning btn-modifier" 
                                            data-id="${data.id}"
                                            data-nom="${data.nom_department}"
                                            data-responsable="${data.responsable}">
                                        <i class="bi bi-pencil"></i> Modifier
                                    </button>
                                    <button class="btn btn-sm btn-danger btn-supprimer" 
                                            data-id="${data.id}">
                                        <i class="bi bi-trash"></i> Supprimer
                                    </button>
                                </td>
                            </tr>
                        `;
                        document.getElementById('departmentsTable').insertAdjacentHTML('beforeend', newRow);
                    } else {
                        // Mettre à jour la ligne existante
                        const row = document.getElementById(`department-${data.id}`);
                        if (row) {
                            row.cells[1].textContent = data.nom_department;
                            row.cells[2].textContent = data.responsable;
                        }
                    }
                    
                    formContainer.style.display = 'none';
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                alert('Erreur: ' + error);
            });
        });
        
       
                
                // Vérifier chaque cellule sauf la dernière (actions)
                for (let i = 0; i < cells.length - 1; i++) {
                    if (cells[i].textContent.toLowerCase().includes(searchTerm)) {
                        found = true;
                        break;
                    }
                }
                
                row.style.display = found ? '' : 'none';
            });
   
    </script>
</body>
</html>