<?php
// Activation des erreurs
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Session
if (session_status() === PHP_SESSION_NONE) session_start();

// Vérification admin OU agent
if (!isset($_SESSION['utilisateur_id'])) {
    die(json_encode(['success' => false, 'message' => 'Non authentifié']));
}

if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'agent_de_stage') {
    die(json_encode(['success' => false, 'message' => 'Accès refusé']));
}

// Connexion DB
require 'db.php';

// Gestion de l'ajout d'entreprise
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter_entreprise'])) {
    $response = ['success' => false, 'message' => ''];
    
    try {
        // Validation des données
        $errors = [];
        if (empty($_POST['nom_entreprise'])) $errors[] = "Nom de l'entreprise requis";
        if (empty($_POST['nom_complet'])) $errors[] = "Nom complet requis";
        if (empty($_POST['adresse'])) $errors[] = "Adresse requise";
        if (empty($_POST['gouvernorat'])) $errors[] = "Gouvernorat requis";
        if (empty($_POST['region'])) $errors[] = "Région requise";
        if (!preg_match('/^[0-9]{8}$/', $_POST['telephone'])) $errors[] = "Numéro de téléphone invalide (8 chiffres)";
        
        if (!empty($errors)) {
            throw new Exception(implode("<br>", $errors));
        }
        
        // Insertion de l'entreprise
        $stmt = $pdo->prepare("INSERT INTO entreprises 
                              (nom_entreprise, nom_complet, adresse, gouvernorat, region, telephone, fax, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        
        $stmt->execute([
            $_POST['nom_entreprise'],
            $_POST['nom_complet'],
            $_POST['adresse'],
            $_POST['gouvernorat'],
            $_POST['region'] ?? null,
            $_POST['telephone'],
            $_POST['fax'] ?? null
        ]);
        
        $_SESSION['message'] = "Entreprise ajoutée avec succès";
        $_SESSION['message_type'] = "success";
        
    } catch (PDOException $e) {
        $_SESSION['message'] = "Erreur DB: " . $e->getMessage();
        $_SESSION['message_type'] = "danger";
    } catch (Exception $e) {
        $_SESSION['message'] = $e->getMessage();
        $_SESSION['message_type'] = "danger";
    }
    
    header('Location: ajout_entreprise.php');
    exit();
}

// Gestion de la suppression d'entreprise
if (isset($_GET['action']) && $_GET['action'] === 'supprimer' && isset($_GET['id'])) {
    // Autoriser admin et agent
    if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'agent_de_stage') {
        $_SESSION['message'] = "Action non autorisée";
        $_SESSION['message_type'] = "danger";
        header('Location: ajout_entreprise.php');
        exit();
    }
    
    try {
        // Vérifier si l'entreprise est utilisée dans des stages
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM stages WHERE entreprise_id = ?");
        $stmt->execute([$_GET['id']]);
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            $_SESSION['message'] = "Impossible de supprimer : cette entreprise est liée à des stages";
            $_SESSION['message_type'] = "danger";
        } else {
            $stmt = $pdo->prepare("DELETE FROM entreprises WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            
            $_SESSION['message'] = "Entreprise supprimée avec succès";
            $_SESSION['message_type'] = "success";
        }
    } catch (PDOException $e) {
        $_SESSION['message'] = "Erreur lors de la suppression : " . $e->getMessage();
        $_SESSION['message_type'] = "danger";
    }
    
    header('Location: ajout_entreprise.php');
    exit();
}

// Récupération de la liste des entreprises
$entreprises = [];
try {
    $stmt = $pdo->query("SELECT * FROM entreprises ORDER BY nom_entreprise");
    $entreprises = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $_SESSION['message'] = "Erreur lors de la récupération des entreprises: " . $e->getMessage();
    $_SESSION['message_type'] = "danger";
}

// Liste des gouvernorats tunisiens
$gouvernorats = [
    'Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba', 
    'Kairouan', 'Kasserine', 'Kébili', 'Le Kef', 'Mahdia', 'La Manouba', 
    'Médenine', 'Monastir', 'Nabeul', 'Sfax', 'Sidi Bouzid', 'Siliana', 
    'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan'
];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des entreprises</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { padding: 20px; background-color: #f8f9fa; }
        .container { background-color: white; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); padding: 25px; max-width: 1200px; }
        .form-section { margin-bottom: 25px; }
        .form-section h2 { color: #2c3e50; border-bottom: 2px solid #eee; padding-bottom: 10px; margin-bottom: 20px; }
        .required-field::after { content: " *"; color: red; }
        .table-responsive { margin-top: 30px; }
        .action-btns { white-space: nowrap; }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?= $_SESSION['message_type'] ?> alert-dismissible fade show" role="alert">
                <?= $_SESSION['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
        <?php endif; ?>
        
        <ul class="nav nav-tabs" id="entrepriseTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="ajout-tab" data-bs-toggle="tab" data-bs-target="#ajout" type="button" role="tab">Ajouter une entreprise</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="liste-tab" data-bs-toggle="tab" data-bs-target="#liste" type="button" role="tab">Liste des entreprises</button>
            </li>
        </ul>
        
        <div class="tab-content p-3 border border-top-0 rounded-bottom" id="entrepriseTabsContent">
            <div class="tab-pane fade show active" id="ajout" role="tabpanel">
                <form method="POST">
                    <div class="form-section">
                        <h2>Informations de l'entreprise</h2>
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nom_entreprise" class="form-label required-field">Nom de l'entreprise</label>
                                <input type="text" class="form-control" id="nom_entreprise" name="nom_entreprise" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="nom_complet" class="form-label required-field">Nom complet</label>
                                <input type="text" class="form-control" id="nom_complet" name="nom_complet" required>
                            </div>
                            
                            <div class="col-12">
                                <label for="adresse" class="form-label required-field">Adresse</label>
                                <input type="text" class="form-control" id="adresse" name="adresse" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="gouvernorat" class="form-label required-field">Gouvernorat</label>
                                <select class="form-select" id="gouvernorat" name="gouvernorat" required>
                                    <option value="">Sélectionner un gouvernorat</option>
                                    <?php foreach ($gouvernorats as $gouvernorat): ?>
                                        <option value="<?= htmlspecialchars($gouvernorat) ?>"><?= htmlspecialchars($gouvernorat) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                             <div class="col-md-6">
                                <label for="region" class="form-label required-field">Région</label>
                                <input type="text" class="form-control" id="region" name="region" required>
                            </div>
                                                        
                            <div class="col-md-6">
                                <label for="telephone" class="form-label required-field">Numéro de téléphone</label>
                                <input type="tel" class="form-control" id="telephone" name="telephone" pattern="[0-9]{8}" required>
                                <small class="text-muted">Format: 8 chiffres</small>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="fax" class="form-label">Numéro de fax</label>
                                <input type="tel" class="form-control" id="fax" name="fax" pattern="[0-9]{8}">
                                <small class="text-muted">Optionnel - Format: 8 chiffres</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" name="ajouter_entreprise" class="btn btn-primary">Enregistrer l'entreprise</button>
                        <a href="<?= $_SESSION['role'] === 'admin' ? 'admin.php' : 'agent.php' ?>" class="btn btn-secondary">Annuler</a>
                    </div>
                </form>
            </div>
            
            <div class="tab-pane fade" id="liste" role="tabpanel">
                <?php if (empty($entreprises)): ?>
                    <div class="alert alert-info">Aucune entreprise enregistrée pour le moment.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Nom entreprise</th>
                                    <th>Nom complet</th>
                                    <th>Adresse</th>
                                    <th>Gouvernorat</th>
                                    <th>Région</th>
                                    <th>Téléphone</th>
                                    <th>Fax</th>
                                    <th>Date création</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($entreprises as $entreprise): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($entreprise['id']) ?></td>
                                        <td><?= htmlspecialchars($entreprise['nom_entreprise']) ?></td>
                                        <td><?= htmlspecialchars($entreprise['nom_complet']) ?></td>
                                        <td><?= htmlspecialchars($entreprise['adresse']) ?></td>
                                        <td><?= htmlspecialchars($entreprise['gouvernorat']) ?></td>
                                        <td><?= htmlspecialchars($entreprise['region'] ?? 'N/A') ?></td>
                                        <td><?= htmlspecialchars($entreprise['telephone']) ?></td>
                                        <td><?= htmlspecialchars($entreprise['fax'] ?? 'N/A') ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($entreprise['created_at'])) ?></td>
                                        <td class="action-btns">
                                            <a href="modifier_entreprise.php?id=<?= $entreprise['id'] ?>" class="btn btn-sm btn-warning" title="Modifier">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="ajout_entreprise.php?action=supprimer&id=<?= $entreprise['id'] ?>" 
                                               class="btn btn-sm btn-danger" 
                                               title="Supprimer" 
                                               onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette entreprise ?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validation côté client
        document.querySelector('form').addEventListener('submit', function(e) {
            const telephone = document.getElementById('telephone');
            const fax = document.getElementById('fax');
            
            // Validation téléphone
            if (!/^[0-9]{8}$/.test(telephone.value)) {
                alert('Le numéro de téléphone doit contenir exactement 8 chiffres');
                telephone.focus();
                e.preventDefault();
                return;
            }
            
            // Validation fax si rempli
            if (fax.value && !/^[0-9]{8}$/.test(fax.value)) {
                alert('Le numéro de fax doit contenir exactement 8 chiffres');
                fax.focus();
                e.preventDefault();
            }
        });
    </script>
</body>
</html>