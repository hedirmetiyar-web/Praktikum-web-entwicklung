<?php

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'stage');
define('DB_USER', 'root');
define('DB_PASS', '');

// Connexion PDO
try {
    $pdo = new PDO(
        'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8',
        DB_USER, 
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// Année universitaire automatique
$annee_universitaire = (date('m') >= 9) ? date('Y').'-'.(date('Y')+1) : (date('Y')-1).'-'.date('Y');

// Traitement AJAX pour l'ajout d'entreprise
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajout_entreprise'])) {
    header('Content-Type: application/json');
    
    try {
        // Validation des données
        $required = ['nom_entreprise', 'adresse', 'gouvernorat'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Le champ $field est obligatoire");
            }
        }

        // Préparation de la requête
        $stmt = $pdo->prepare("INSERT INTO entreprises 
                             (nom_entreprise, nom_complet, adresse, gouvernorat,region, telephone, fax) 
                             VALUES (:nom, :nom_complet, :adresse, :gouv, :tel, :fax)");
        
        // Exécution
        $stmt->execute([
            ':nom' => $_POST['nom_entreprise'],
            ':nom_complet' => $_POST['nom_complet'] ?? null,
            ':adresse' => $_POST['adresse'],
            ':gouv' => $_POST['gouvernorat'],
            ':region' => $_POST['region'],
            ':tel' => $_POST['telephone'] ?? null,
            ':fax' => $_POST['fax'] ?? null
        ]);

        // Réponse JSON
        echo json_encode([
            'success' => true,
            'id' => $pdo->lastInsertId(),
            'nom_entreprise' => $_POST['nom_entreprise']
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
    exit;
}

// Recherche étudiant par CIN
if (isset($_GET['ajax_cin'])) {
    header('Content-Type: application/json');
    
    try {
        $cin = $_GET['ajax_cin'];
        $stmt = $pdo->prepare("SELECT nom, prenom FROM etudiants WHERE cin = ?");
        $stmt->execute([$cin]);
        $etudiant = $stmt->fetch();
        
        echo json_encode($etudiant ?: []);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// Recherche entreprise
if (isset($_GET['ajax_recherche_entreprise'])) {
    header('Content-Type: application/json');
    
    try {
        $search = $_GET['ajax_recherche_entreprise'];
        $stmt = $pdo->prepare("SELECT id, nom_entreprise FROM entreprises WHERE nom_entreprise LIKE ?");
        $stmt->execute(["%$search%"]);
        $entreprises = $stmt->fetchAll();
        
        echo json_encode($entreprises);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// Détails d'une entreprise
if (isset($_GET['ajax_entreprise_details'])) {
    header('Content-Type: application/json');
    
    try {
        $id = $_GET['ajax_entreprise_details'];
        $stmt = $pdo->prepare("SELECT * FROM entreprises WHERE id = ?");
        $stmt->execute([$id]);
        $entreprise = $stmt->fetch();
        
        echo json_encode($entreprise ?: []);
    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// Enregistrement affectation
// Enregistrement affectation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enregistrer_affectation'])) {
    try {
        $required = ['cin', 'entreprise_id', 'type_stage'];
        foreach ($required as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Le champ $field est obligatoire");
            }
        }

        // Récupérer l'ID de l'étudiant à partir du CIN
        $stmt = $pdo->prepare("SELECT id FROM etudiants WHERE cin = ?");
        $stmt->execute([$_POST['cin']]);
        $etudiant = $stmt->fetch();
        
        if (!$etudiant) {
            throw new Exception("Étudiant introuvable");
        }

        // Insérer l'affectation
      $stmt = $pdo->prepare("INSERT INTO affectations (etudiant_id, entreprise_id, annee_univ, periode_stage, type_stage, date_affectation) VALUES (?, ?, ?, ?, ?, NOW())");

        
        $stmt->execute([
            $etudiant['id'],
            $_POST['entreprise_id'],
            $annee_universitaire,
            $_POST['periode_stage'],
            $_POST['type_stage']
        ]);

        echo "<div class='alert alert-success'>Affectation enregistrée avec succès</div>";
    } catch (Exception $e) {
        echo "<div class='alert alert-danger'>Erreur : " . $e->getMessage() . "</div>";
    }
}


// Génération PDF
if (isset($_GET['imprimer_affectation'])) {
    require_once('tcpdf/tcpdf.php');
    
    try {
        $cin = $_GET['cin'];
        $entreprise_id = $_GET['entreprise_id'];
        
        // Récupération des données
        $stmt = $pdo->prepare("SELECT * FROM etudiants WHERE cin = ?");
        $stmt->execute([$cin]);
        $etudiant = $stmt->fetch();
        
        $stmt = $pdo->prepare("SELECT * FROM entreprises WHERE id = ?");
        $stmt->execute([$entreprise_id]);
        $entreprise = $stmt->fetch();
        
        if (!$etudiant || !$entreprise) {
            throw new Exception("Données introuvables");
        }
        
        // Création PDF
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $pdf->SetCreator(PDF_CREATOR);
        $pdf->SetAuthor('Université');
        $pdf->SetTitle('Affectation de Stage');
        $pdf->SetMargins(20, 20, 20);
        $pdf->AddPage();
        
        // Contenu PDF
        $html = '
        <h1 style="text-align:center;">AFFECTATION DE STAGE</h1>
        <br>
        <h2>Informations étudiant</h2>
        <p><strong>CIN:</strong> '.$etudiant['cin'].'</p>
        <p><strong>Nom:</strong> '.$etudiant['nom'].'</p>
        <p><strong>Prénom:</strong> '.$etudiant['prenom'].'</p>
        <p><strong>Année universitaire:</strong> '.$annee_universitaire.'</p>
        <p><strong>Type de stage:</strong> '.($_GET['type_stage'] ?? '').'</p>
        <br>
        <h2>Informations entreprise</h2>
        <p><strong>Nom:</strong> '.$entreprise['nom_entreprise'].'</p>
        <p><strong>Nom complet:</strong> '.$entreprise['nom_complet'].'</p>
        <p><strong>Adresse:</strong> '.$entreprise['adresse'].'</p>
        <p><strong>Gouvernorat:</strong> '.$entreprise['gouvernorat'].'</p>
         <p><strong>Région:</strong> '.$entreprise['region'].'</p>
        <p><strong>Téléphone:</strong> '.$entreprise['telephone'].'</p>
        <p><strong>Fax:</strong> '.$entreprise['fax'].'</p>
        <p><strong>Période:</strong> '.($_GET['type_stage'] ?? '').'</p>
        
        <br><br>
        <p>Signature étudiant: ___________________________</p>
        <p>Signature entreprise: ___________________________</p>
        ';
        
        $pdf->writeHTML($html, true, false, true, false, '');
        $pdf->Output('affectation_'.$cin.'.pdf', 'I');
        
    } catch (Exception $e) {
        $_SESSION['error'] = $e->getMessage();
        header("Location: ".$_SERVER['PHP_SELF']);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Stages</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .required:after { content: " *"; color: red; }
        .card { box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15); }
        .list-group-item:hover { background-color: #f8f9fa; cursor: pointer; }
        .form-control[readonly] { background-color: #f8f9fa; }
    </style>
</head>
<body class="bg-light">
    <div class="container py-4">+
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_SESSION['success'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-primary text-white">
                <h2 class="h4 mb-0">Affectation de Stage</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="admin.php?page=affectation_stage">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required">Année universitaire</label>
                            <input type="text" class="form-control" value="<?= $annee_universitaire ?>" readonly>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="cin" class="form-label required">CIN étudiant</label>
                            <input type="text" class="form-control" id="cin" name="cin" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="nom" class="form-label">Nom</label>
                            <input type="text" class="form-control" id="nom" name="nom" readonly>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="prenom" class="form-label">Prénom</label>
                            <input type="text" class="form-control" id="prenom" name="prenom" readonly>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="type_stage" class="form-label required">Type de stage</label>
                            <select class="form-select" id="type_stage" name="type_stage" required>
                                <option value="initiation">Initiation</option>
                                <option value="perfectionnement">Perfectionnement</option>
                            </select>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label required">Entreprise</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="searchEntreprise" placeholder="Rechercher une entreprise">
                                <input type="hidden" name="entreprise_id" id="entreprise_id">
                                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#entrepriseModal">
                                    <i class="bi bi-plus-lg"></i> Ajouter
                                </button>
                            </div>
                            <div id="entreprisesList" class="list-group mt-2" style="display:none;"></div>
                        </div>
                        
                        <!-- Détails de l'entreprise -->
                        <div class="col-md-12">
                            <h5 class="mt-3 border-bottom pb-2">Détails de l'entreprise</h5>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Nom complet</label>
                            <input type="text" class="form-control" id="entreprise_nom_complet" readonly>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Adresse</label>
                            <input type="text" class="form-control" id="entreprise_adresse" readonly>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Gouvernorat</label>
                            <input type="text" class="form-control" id="entreprise_gouvernorat" readonly>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Téléphone</label>
                            <input type="text" class="form-control" id="entreprise_telephone" readonly>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Fax</label>
                            <input type="text" class="form-control" id="entreprise_fax" readonly>
                        </div>
                        <div class="col-md-6">
    <label for="periode_stage" class="form-label required">Période de stage</label>
    <select class="form-select" id="periode_stage" name="periode_stage" required>
        <option value="été">Été</option>
        <option value="hiver">Hiver</option>
    </select>
</div>

                        
                        <div class="col-12 mt-4">
                            <button type="submit" name="enregistrer_affectation" class="btn btn-success me-2">
                                <i class="bi bi-save"></i> Enregistrer
                            </button>
                            <button type="button" id="btnImprimer" class="btn btn-danger">
                                <i class="bi bi-printer"></i> Imprimer
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Ajout Entreprise -->
    <div class="modal fade" id="entrepriseModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Nouvelle Entreprise</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="entrepriseForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nom_entreprise" class="form-label required">Nom entreprise</label>
                                <input type="text" class="form-control" name="nom_entreprise" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="nom_complet" class="form-label">Nom complet</label>
                                <input type="text" class="form-control" name="nom_complet">
                            </div>
                            
                            <div class="col-md-6">
                                <label for="gouvernorat" class="form-label required">Gouvernorat</label>
                                <input type="text" class="form-control" name="gouvernorat" required>
                            </div>
                            <div class="col-md-6">
                                <label for="region" class="form-label required-field">Région</label>
                                <input type="text" class="form-control" id="region" name="region" required>
                            </div>
                            <div class="col-md-6">
                                <label for="adresse" class="form-label required">Adresse</label>
                                <input type="text" class="form-control" name="adresse" required>
                            </div>
                            
                            <div class="col-md-6">
                                <label for="telephone" class="form-label">Téléphone</label>
                                <input type="tel" class="form-control" name="telephone">
                            </div>
                            
                            <div class="col-md-6">
                                <label for="fax" class="form-label">Fax</label>
                                <input type="tel" class="form-control" name="fax">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" id="saveEntreprise" class="btn btn-primary">Enregistrer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Recherche étudiant par CIN
    document.getElementById('cin').addEventListener('input', function() {
        const cin = this.value.trim();
        if (cin.length >= 6) {
            fetch(`affectation_stage.php?ajax_cin=${cin}`)
                .then(response => response.json())
                .then(data => {
                    document.getElementById('nom').value = data.nom || '';
                    document.getElementById('prenom').value = data.prenom || '';
                })
                .catch(error => console.error('Erreur:', error));
        } else {
            document.getElementById('nom').value = '';
            document.getElementById('prenom').value = '';
        }
    });

    // Recherche entreprise
    document.getElementById('searchEntreprise').addEventListener('input', function() {
        const search = this.value.trim();
        const list = document.getElementById('entreprisesList');
        
        if (search.length >= 2) {
            fetch(`affectation_stage.php?ajax_recherche_entreprise=${search}`)
                .then(response => response.json())
                .then(data => {
                    list.innerHTML = '';
                    if (data.length > 0) {
                        list.style.display = 'block';
                        data.forEach(entreprise => {
                            const item = document.createElement('a');
                            item.href = '#';
                            item.className = 'list-group-item list-group-item-action';
                            item.textContent = entreprise.nom_entreprise;
                            item.onclick = (e) => {
                                e.preventDefault();
                                loadEntrepriseDetails(entreprise.id);
                            };
                            list.appendChild(item);
                        });
                    } else {
                        list.style.display = 'none';
                        clearEntrepriseDetails();
                    }
                })
                .catch(error => console.error('Erreur:', error));
        } else {
            list.style.display = 'none';
            clearEntrepriseDetails();
        }
    });

    // Chargement des détails de l'entreprise
    function loadEntrepriseDetails(id) {
        fetch(`affectation_stage.php?ajax_entreprise_details=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.id) {
                    document.getElementById('searchEntreprise').value = data.nom_entreprise;
                    document.getElementById('entreprise_id').value = data.id;
                    document.getElementById('entreprise_nom_complet').value = data.nom_complet || '';
                    document.getElementById('entreprise_adresse').value = data.adresse || '';
                    document.getElementById('entreprise_gouvernorat').value = data.gouvernorat || '';
                    document.getElementById('entreprise_region').value = data.region || '';
                    document.getElementById('entreprise_telephone').value = data.telephone || '';
                    document.getElementById('entreprise_fax').value = data.fax || '';
                    document.getElementById('entreprisesList').style.display = 'none';
                } else {
                    clearEntrepriseDetails();
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                clearEntrepriseDetails();
            });
    }

    // Effacer les détails de l'entreprise
    function clearEntrepriseDetails() {
        document.getElementById('entreprise_id').value = '';
        document.getElementById('entreprise_nom_complet').value = '';
        document.getElementById('entreprise_adresse').value = '';
        document.getElementById('entreprise_gouvernorat').value = '';
        document.getElementById('entreprise_region').value = '';
        document.getElementById('entreprise_telephone').value = '';
        document.getElementById('entreprise_fax').value = '';
    }

    // Enregistrement entreprise
    document.getElementById('saveEntreprise').addEventListener('click', async function() {
        const form = document.getElementById('entrepriseForm');
        const formData = new FormData(form);
        formData.append('ajout_entreprise', '1');
        
        try {
            const response = await fetch('affectation_stage.php', {
                method: 'POST',
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Charger les détails de la nouvelle entreprise
                loadEntrepriseDetails(data.id);
                
                // Fermer le modal
                bootstrap.Modal.getInstance(document.getElementById('entrepriseModal')).hide();
                
                // Réinitialiser le formulaire
                form.reset();
                
                alert('Entreprise ajoutée avec succès !');
            } else {
                throw new Error(data.message || "Erreur lors de l'ajout");
            }
        } catch (error) {
            console.error('Erreur:', error);
            alert('Erreur: ' + error.message);
        }
    });

    // Impression PDF
    document.getElementById('btnImprimer').addEventListener('click', function() {
        const cin = document.getElementById('cin').value.trim();
        const entrepriseId = document.getElementById('entreprise_id').value;
        const typeStage = document.getElementById('type_stage').value;
        
        if (cin && entrepriseId && typeStage) {
            window.open(`affectation_stage.php?imprimer_affectation=1&cin=${cin}&entreprise_id=${entrepriseId}&type_stage=${typeStage}`, '_blank');
        } else {
            alert('Veuillez remplir tous les champs obligatoires');
        }
    });
    </script>
</body>
</html>