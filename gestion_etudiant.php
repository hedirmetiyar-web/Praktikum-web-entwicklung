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

// Initialisation des variables
$departments = [];
$etudiants = [];

// Gestion des actions AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    $response = ['success' => false, 'message' => ''];
    
    try {
        switch ($_POST['ajax_action']) {
            case 'ajouter':
                // Validation des données
                $errors = [];
                if (empty($_POST['nom'])) $errors[] = "Nom requis";
                if (empty($_POST['prenom'])) $errors[] = "Prénom requis";
                if (!preg_match('/^[0-9]{8}$/', $_POST['cin'])) $errors[] = "CIN invalide (8 chiffres)";
                if (strlen($_POST['mot_de_passe']) < 6) $errors[] = "Mot de passe trop court (6 caractères min)";
                
                if (!empty($errors)) {
                    throw new Exception(implode("<br>", $errors));
                }
                
                $pdo->beginTransaction();
                
                // Insertion user
                $stmt = $pdo->prepare("INSERT INTO users (login, mot_de_passe, role) VALUES (?, ?, 'etudiant')");
                $stmt->execute([$_POST['cin'], password_hash($_POST['mot_de_passe'], PASSWORD_DEFAULT)]);
                $user_id = $pdo->lastInsertId();
                
                // Insertion étudiant
                $stmt = $pdo->prepare("INSERT INTO etudiants (cin, nom, prenom, email, telephone, adresse, departement_id, classe, user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $_POST['cin'],
                    $_POST['nom'],
                    $_POST['prenom'],
                    $_POST['email'],
                    $_POST['telephone'],
                    $_POST['adresse'],
                    $_POST['departement_id'],
                    $_POST['classe'],
                    $user_id
                ]);
                
                $pdo->commit();
                $response = ['success' => true, 'message' => 'Étudiant ajouté avec succès'];
                break;
                
            case 'modifier':
                if (!isset($_POST['id'])) throw new Exception("ID étudiant manquant");
                
                $stmt = $pdo->prepare("UPDATE etudiants SET nom=?, prenom=?, email=?, telephone=?, adresse=?, departement_id=?, classe=? WHERE id=?");
                $stmt->execute([
                    $_POST['nom'],
                    $_POST['prenom'],
                    $_POST['email'],
                    $_POST['telephone'],
                    $_POST['adresse'],
                    $_POST['departement_id'],
                    $_POST['classe'],
                    $_POST['id']
                ]);
                
                $response = ['success' => true, 'message' => 'Étudiant modifié avec succès'];
                break;
                
            case 'supprimer':
                if (!isset($_POST['id'])) throw new Exception("ID étudiant manquant");
                
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("SELECT user_id FROM etudiants WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $user_id = $stmt->fetchColumn();
                
                $pdo->prepare("DELETE FROM etudiants WHERE id = ?")->execute([$_POST['id']]);
                $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$user_id]);
                
                $pdo->commit();
                $response = ['success' => true, 'message' => 'Étudiant supprimé avec succès'];
                break;
        }
    } catch (PDOException $e) {
        $response['message'] = "Erreur DB: " . $e->getMessage();
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Récupération des données pour affichage
try {
$departments = $pdo->query("SELECT * FROM departments ORDER BY nom_department")->fetchAll(PDO::FETCH_ASSOC);

    $etudiants = $pdo->query("
        SELECT e.*, d.nom_department 
        FROM etudiants e 
        JOIN departments d ON e.departement_id = d.id
        ORDER BY e.nom, e.prenom
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Gérer l'erreur de requête
    die("Erreur lors de la récupération des données: " . $e->getMessage());
}

// Vérifier si $etudiants est bien un tableau avant de l'utiliser
if (!is_array($etudiants)) {
    $etudiants = [];
}
?>



<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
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
            <h2>Liste des étudiants</h2>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#etudiantModal" data-action="ajouter">+ Ajouter</button>
        </div>
        
        <!-- Barre de recherche uniquement dans la liste des étudiants -->
        <div class="search-container">
            <div class="input-group mb-3">
                <input type="text" id="globalSearch" class="form-control" placeholder="Rechercher un étudiant..." aria-label="Rechercher un étudiant">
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
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>CIN</th>
                        <th>Adresse</th>
                        <th>Téléphone</th>
                        <th>Classe</th>
                        <th>Département</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="etudiantsTable">
                    <?php foreach ($etudiants as $etudiant): ?>
                        <tr id="etudiant-<?= $etudiant['id'] ?>">
                            <td><?= htmlspecialchars($etudiant['nom']) ?></td>
                            <td><?= htmlspecialchars($etudiant['prenom']) ?></td>
                            <td><?= htmlspecialchars($etudiant['cin']) ?></td>
                            <td title="<?= htmlspecialchars($etudiant['adresse']) ?>">
                                <?= strlen($etudiant['adresse']) > 20 ? substr(htmlspecialchars($etudiant['adresse']), 0, 20).'...' : htmlspecialchars($etudiant['adresse']) ?>
                            </td>
                            <td><?= htmlspecialchars($etudiant['telephone']) ?></td>
                            <td><?= htmlspecialchars($etudiant['classe']) ?></td>
                            <td><?= htmlspecialchars($etudiant['nom_department']) ?></td>
                            <td class="action-buttons">
                                <button class="btn btn-sm btn-warning" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#etudiantModal"
                                        data-action="modifier"
                                        data-id="<?= $etudiant['id'] ?>"
                                        data-cin="<?= htmlspecialchars($etudiant['cin']) ?>"
                                        data-nom="<?= htmlspecialchars($etudiant['nom']) ?>"
                                        data-prenom="<?= htmlspecialchars($etudiant['prenom']) ?>"
                                        data-email="<?= htmlspecialchars($etudiant['email']) ?>"
                                        data-telephone="<?= htmlspecialchars($etudiant['telephone']) ?>"
                                        data-adresse="<?= htmlspecialchars($etudiant['adresse']) ?>"
                                        data-departement="<?= $etudiant['departement_id'] ?>"
                                        data-classe="<?= htmlspecialchars($etudiant['classe']) ?>">
                                    Modifier
                                </button>
                                <button class="btn btn-sm btn-danger supprimer-etudiant" 
                                        data-id="<?= $etudiant['id'] ?>">
                                    Supprimer
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal pour ajout/modification - Sans barre de recherche -->
    <div class="modal fade" id="etudiantModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Ajouter un étudiant</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="etudiantForm">
                        <input type="hidden" id="action" name="ajax_action" value="ajouter">
                        <input type="hidden" id="etudiant_id" name="id" value="">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nom" class="form-label">Nom *</label>
                                <input type="text" class="form-control" id="nom" name="nom" required>
                            </div>
                            <div class="col-md-6">
                                <label for="prenom" class="form-label">Prénom *</label>
                                <input type="text" class="form-control" id="prenom" name="prenom" required>
                            </div>
                            <div class="col-md-6">
                                <label for="cin" class="form-label">CIN (8 chiffres) *</label>
                                <input type="text" class="form-control" id="cin" name="cin" pattern="[0-9]{8}" required>
                            </div>
                            <div class="col-md-6">
                                <label for="adresse" class="form-label">Adresse *</label>
                                <input type="text" class="form-control" id="adresse" name="adresse" required>
                            </div>
                            <div class="col-md-6">
                                <label for="telephone" class="form-label">Téléphone *</label>
                                <input type="text" class="form-control" id="telephone" name="telephone" required>
                            </div>
                            <div class="col-md-6">
                                <label for="classe" class="form-label">Classe *</label>
                                <input type="text" class="form-control" id="classe" name="classe" required>
                            </div>
                            <div class="col-md-6">
                                <label for="departement_id" class="form-label">Département *</label>
                                <select class="form-select" id="departement_id" name="departement_id" required>
                                    <option value="">Sélectionner...</option>
                                    <?php foreach ($departments as $department): ?>
                                        <option value="<?= $department['id'] ?>"><?= htmlspecialchars($department['nom_department']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email *</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                            <div class="col-md-6" id="passwordField">
                                <label for="mot_de_passe" class="form-label">Mot de passe *</label>
                                <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" minlength="6">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-primary" id="saveEtudiant">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script pour la barre de recherche (uniquement dans la liste)
        document.getElementById('globalSearch').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#etudiantsTable tr');
            
            rows.forEach(row => {
                const cells = row.querySelectorAll('td');
                let found = false;
                
                // Vérifier chaque cellule sauf la dernière (actions)
                for (let i = 0; i < cells.length - 1; i++) {
                    if (cells[i].textContent.toLowerCase().includes(searchTerm)) {
                        found = true;
                        break;
                    }
                }
                
                row.style.display = found ? '' : 'none';
            });
        });

        // [Le reste du JavaScript reste inchangé]
        const etudiantModal = document.getElementById('etudiantModal');
        etudiantModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const action = button.getAttribute('data-action');
            const modalTitle = document.getElementById('modalTitle');
            const actionField = document.getElementById('action');
            const passwordField = document.getElementById('passwordField');
            
            actionField.value = action;
            modalTitle.textContent = action === 'ajouter' ? 'Ajouter un étudiant' : 'Modifier étudiant';
            
            if (action === 'ajouter') {
                document.getElementById('etudiantForm').reset();
                passwordField.style.display = 'block';
                document.getElementById('mot_de_passe').required = true;
            } else {
                passwordField.style.display = 'none';
                document.getElementById('mot_de_passe').required = false;
                
                // Remplir le formulaire avec les données de l'étudiant
                document.getElementById('etudiant_id').value = button.getAttribute('data-id');
                document.getElementById('nom').value = button.getAttribute('data-nom');
                document.getElementById('prenom').value = button.getAttribute('data-prenom');
                document.getElementById('cin').value = button.getAttribute('data-cin');
                document.getElementById('email').value = button.getAttribute('data-email');
                document.getElementById('telephone').value = button.getAttribute('data-telephone');
                document.getElementById('adresse').value = button.getAttribute('data-adresse');
                document.getElementById('departement_id').value = button.getAttribute('data-departement');
                document.getElementById('classe').value = button.getAttribute('data-classe');
            }
        });

        document.getElementById('saveEtudiant').addEventListener('click', function() {
            const form = document.getElementById('etudiantForm');
            if (!form.checkValidity()) {
                form.classList.add('was-validated');
                return;
            }
            
            const formData = new FormData(form);
            
            fetch('gestion_etudiant.php', {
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

        document.querySelectorAll('.supprimer-etudiant').forEach(button => {
            button.addEventListener('click', function() {
                if (!confirm('Êtes-vous sûr de vouloir supprimer cet étudiant ?')) return;
                
                const id = this.getAttribute('data-id');
                
                fetch('gestion_etudiant.php', {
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
                        document.getElementById(`etudiant-${id}`).remove();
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