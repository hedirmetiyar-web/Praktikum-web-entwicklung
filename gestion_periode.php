<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) session_start();

// Vérification d'accès pour admin OU agent
if (!isset($_SESSION['utilisateur_id'])) {
    die(json_encode(['success' => false, 'message' => 'Non authentifié']));
}

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'agent_de_stage') {
    die(json_encode(['success' => false, 'message' => 'Accès refusé']));
}

require 'db.php';

// Traitement AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    $response = ['success' => false, 'message' => ''];
    
    try {
        $pdo->beginTransaction();
        
        switch ($_POST['ajax_action']) {
            case 'ajouter':
                if (empty($_POST['nom_prd']) || empty($_POST['date_debut']) || empty($_POST['date_fin'])) {
                    throw new Exception("Tous les champs sont obligatoires");
                }
                
                if ($_POST['date_debut'] >= $_POST['date_fin']) {
                    throw new Exception("La date de début doit être antérieure à la date de fin");
                }
                
                $stmt = $pdo->prepare("INSERT INTO periodes (nom_prd, date_debut, date_fin) VALUES (?, ?, ?)");
                $stmt->execute([$_POST['nom_prd'], $_POST['date_debut'], $_POST['date_fin']]);
                $newId = $pdo->lastInsertId();
                
                // Récupérer la période créée
                $stmt = $pdo->prepare("SELECT *, DATE_FORMAT(date_debut, '%d/%m/%Y') as debut_fr, DATE_FORMAT(date_fin, '%d/%m/%Y') as fin_fr FROM periodes WHERE id = ?");
                $stmt->execute([$newId]);
                $periode = $stmt->fetch();
                
                $response = [
                    'success' => true,
                    'message' => 'Période ajoutée avec succès',
                    'html' => '
                        <tr id="periode-'.$periode['id'].'">
                            <td>'.$periode['id'].'</td>
                            <td>'.htmlspecialchars($periode['nom_prd']).'</td>
                            <td>'.$periode['debut_fr'].'</td>
                            <td>'.$periode['fin_fr'].'</td>
                            <td>
                                <button class="btn btn-sm btn-warning" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#periodeModal"
                                        data-action="modifier"
                                        data-id="'.$periode['id'].'"
                                        data-nom_prd="'.htmlspecialchars($periode['nom_prd']).'"
                                        data-date_debut="'.$periode['date_debut'].'"
                                        data-date_fin="'.$periode['date_fin'].'">
                                    Modifier
                                </button>
                                <button class="btn btn-sm btn-danger supprimer-periode" 
                                        data-id="'.$periode['id'].'">
                                    Supprimer
                                </button>
                            </td>
                        </tr>'
                ];
                break;
                
            case 'modifier':
                if (empty($_POST['id']) || empty($_POST['nom_prd']) || empty($_POST['date_debut']) || empty($_POST['date_fin'])) {
                    throw new Exception("Tous les champs sont obligatoires");
                }
                
                if ($_POST['date_debut'] >= $_POST['date_fin']) {
                    throw new Exception("La date de début doit être antérieure à la date de fin");
                }
                
                $stmt = $pdo->prepare("UPDATE periodes SET nom_prd = ?, date_debut = ?, date_fin = ? WHERE id = ?");
                $stmt->execute([$_POST['nom_prd'], $_POST['date_debut'], $_POST['date_fin'], $_POST['id']]);
                
                $response = [
                    'success' => true,
                    'message' => 'Période modifiée avec succès',
                    'updates' => [
                        '#periode-'.$_POST['id'].' td:nth-child(2)' => htmlspecialchars($_POST['nom_prd']),
                        '#periode-'.$_POST['id'].' td:nth-child(3)' => date('d/m/Y', strtotime($_POST['date_debut'])),
                        '#periode-'.$_POST['id'].' td:nth-child(4)' => date('d/m/Y', strtotime($_POST['date_fin'])),
                        '#periode-'.$_POST['id'].' button[data-action="modifier"]' => [
                            'data-nom_prd' => htmlspecialchars($_POST['nom_prd']),
                            'data-date_debut' => $_POST['date_debut'],
                            'data-date_fin' => $_POST['date_fin']
                        ]
                    ]
                ];
                break;
                
            case 'supprimer':
                // Modification : Autoriser aussi les agents
                if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'agent_de_stage') {
                    throw new Exception("Action non autorisée");
                }
                
                if (empty($_POST['id'])) {
                    throw new Exception("ID manquant");
                }
                
                // Vérifier si la période est utilisée
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM stages WHERE periode_id = ?");
                $stmt->execute([$_POST['id']]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception("Cette période est utilisée par des stages et ne peut être supprimée");
                }
                
                $pdo->prepare("DELETE FROM periodes WHERE id = ?")->execute([$_POST['id']]);
                $response = [
                    'success' => true,
                    'message' => 'Période supprimée avec succès',
                    'remove' => '#periode-'.$_POST['id']
                ];
                break;
        }
        
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $response['message'] = ($e->getCode() == '23000') 
            ? "Cette période existe déjà" 
            : "Erreur base de données";
    } catch (Exception $e) {
        $pdo->rollBack();
        $response['message'] = $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit();
}

// Récupération pour affichage initial
$periodes = $pdo->query("
    SELECT id, nom_prd, 
           DATE_FORMAT(date_debut, '%d/%m/%Y') as debut_fr, 
           DATE_FORMAT(date_fin, '%d/%m/%Y') as fin_fr,
           date_debut, date_fin
    FROM periodes 
    ORDER BY date_debut DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des périodes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .container { background-color: white; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); padding: 25px; }
        .table-responsive { margin-top: 20px; }
        .fixed-bottom-btn { position: fixed; right: 20px; bottom: 20px; z-index: 1000; }
    </style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Liste des périodes</h2>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#periodeModal" data-action="ajouter">
                + Ajouter une période
            </button>
        </div>
        
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Date de début</th>
                        <th>Date de fin</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="periodesTable">
                    <?php foreach ($periodes as $p): ?>
                        <tr id="periode-<?= $p['id'] ?>">
                            <td><?= $p['id'] ?></td>
                            <td><?= htmlspecialchars($p['nom_prd']) ?></td>
                            <td><?= $p['debut_fr'] ?></td>
                            <td><?= $p['fin_fr'] ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#periodeModal"
                                        data-action="modifier"
                                        data-id="<?= $p['id'] ?>"
                                        data-nom_prd="<?= htmlspecialchars($p['nom_prd']) ?>"
                                        data-date_debut="<?= $p['date_debut'] ?>"
                                        data-date_fin="<?= $p['date_fin'] ?>">
                                    Modifier
                                </button>
                                <button class="btn btn-sm btn-danger supprimer-periode" 
                                        data-id="<?= $p['id'] ?>">
                                    Supprimer
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="periodeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ajouter une période</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="periodeForm">
                    <div class="modal-body">
                        <input type="hidden" name="ajax_action" id="modalAction" value="ajouter">
                        <input type="hidden" name="id" id="periodeId" value="">
                        
                        <div class="mb-3">
                            <label for="nom_prd" class="form-label">Nom *</label>
                            <select class="form-select" id="nom_prd" name="nom_prd" required>
                                <option value="Hiver">Hiver</option>
                                <option value="Été">Été</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="date_debut" class="form-label">Date de début *</label>
                            <input type="date" class="form-control" id="date_debut" name="date_debut" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="date_fin" class="form-label">Date de fin *</label>
                            <input type="date" class="form-control" id="date_fin" name="date_fin" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="fixed-bottom-btn">
        <a href="<?= $_SESSION['role'] === 'admin' ? 'admin.php' : 'agent.php' ?>" class="btn btn-primary">Retour</a>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gestion du modal
        const periodeModal = new bootstrap.Modal(document.getElementById('periodeModal'));
        const modalTitle = document.querySelector('#periodeModal .modal-title');
        
        document.getElementById('periodeModal').addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const action = button.getAttribute('data-action');
            const form = document.getElementById('periodeForm');
            
            document.getElementById('modalAction').value = action;
            form.reset();
            
            if (action === 'ajouter') {
                modalTitle.textContent = 'Ajouter une période';
            } else {
                modalTitle.textContent = 'Modifier période';
                document.getElementById('periodeId').value = button.getAttribute('data-id');
                document.getElementById('nom_prd').value = button.getAttribute('data-nom_prd');
                document.getElementById('date_debut').value = button.getAttribute('data-date_debut');
                document.getElementById('date_fin').value = button.getAttribute('data-date_fin');
            }
        });

        // Gestion du formulaire
        document.getElementById('periodeForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const dateDebut = new Date(formData.get('date_debut'));
            const dateFin = new Date(formData.get('date_fin'));
            
            if (dateDebut >= dateFin) {
                alert("La date de début doit être antérieure à la date de fin");
                return;
            }
            
            fetch('gestion_periode.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    
                    if (data.html) {
                        document.getElementById('periodesTable').insertAdjacentHTML('beforeend', data.html);
                    }
                    
                    if (data.updates) {
                        for (const selector in data.updates) {
                            const element = document.querySelector(selector);
                            if (typeof data.updates[selector] === 'string') {
                                element.innerHTML = data.updates[selector];
                            } else {
                                for (const attr in data.updates[selector]) {
                                    element.setAttribute(attr, data.updates[selector][attr]);
                                }
                            }
                        }
                    }
                    
                    if (data.remove) {
                        document.querySelector(data.remove).remove();
                    }
                    
                    periodeModal.hide();
                } else {
                    alert('Erreur: ' + data.message);
                }
            })
            .catch(error => {
                alert('Erreur: ' + error);
            });
        });

        // Gestion des suppressions
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('supprimer-periode')) {
                if (confirm("Voulez-vous vraiment supprimer cette période ?")) {
                    const formData = new FormData();
                    formData.append('ajax_action', 'supprimer');
                    formData.append('id', e.target.getAttribute('data-id'));
                    
                    fetch('gestion_periode.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(data.message);
                            if (data.remove) {
                                document.querySelector(data.remove).remove();
                            }
                        } else {
                            alert('Erreur: ' + data.message);
                        }
                    });
                }
            }
        });
    </script>
</body>
</html>