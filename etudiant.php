<?php
session_start();

// Vérification de l'authentification
if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'etudiant') {
    header('Location: index.php');
    exit();
}

require 'db.php';

// Configuration des périodes
$currentMonth = date('n');
$currentYear = date('Y');
$periode_actuelle = ($currentMonth >= 2 && $currentMonth <= 6) ? 'été' : 'hiver';

$periodes_disponibles = [];
if ($periode_actuelle === 'été') {
    $periodes_disponibles['été'] = 'Été (Février à Juin) ' . $currentYear;
} else {
    $annee_hiver = ($currentMonth >= 9) ? $currentYear . '-' . ($currentYear + 1) : ($currentYear - 1) . '-' . $currentYear;
    $periodes_disponibles['hiver'] = 'Hiver (Septembre à Janvier) ' . $annee_hiver;
}

// Récupération des données étudiant
try {
    $stmt = $pdo->prepare("SELECT e.*, d.nom_department FROM etudiants e 
                         JOIN departments d ON e.departement_id = d.id 
                         JOIN users u ON e.user_id = u.id
                         WHERE u.id = ?");
    $stmt->execute([$_SESSION['utilisateur_id']]);
    $etudiant = $stmt->fetch();

    if (!$etudiant) {
        throw new Exception("Profil étudiant non trouvé");
    }

    // Récupération des stages existants
    $stmt = $pdo->prepare("SELECT s.* FROM stages s WHERE s.etudiant_id = ? ORDER BY s.id DESC");
    $stmt->execute([$etudiant['id']]);
    $stages = $stmt->fetchAll();

    // Vérification stage d'initiation validé
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM stages WHERE etudiant_id = ? AND type_stage = 'initiation' AND statut = 'validé'");
    $stmt->execute([$etudiant['id']]);
    $initiation_valide = $stmt->fetchColumn();

} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}

// Traitement du formulaire de nouvelle demande
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_demande'])) {
    try {
        if (empty($_POST['type_stage']) || empty($_POST['periode'])) {
            throw new Exception("Tous les champs sont obligatoires");
        }

        if (!array_key_exists($_POST['periode'], $periodes_disponibles)) {
            throw new Exception("Période non disponible");
        }

        if ($_POST['type_stage'] === 'perfectionnement' && !$initiation_valide) {
            throw new Exception("Vous devez d'abord valider un stage d'initiation");
        }

        $annee_scolaire = ($_POST['periode'] === 'hiver') 
            ? (($currentMonth >= 9) ? $currentYear . '-' . ($currentYear + 1) : ($currentYear - 1) . '-' . $currentYear)
            : ($currentYear - 1) . '-' . $currentYear;

        // Insertion du stage
        $stmt = $pdo->prepare("INSERT INTO stages (
            etudiant_id, type_stage, periode, annee_scolaire, statut, date_creation
        ) VALUES (?, ?, ?, ?, 'en_attente', NOW())");
        
        $stmt->execute([
            $etudiant['id'],
            $_POST['type_stage'],
            $_POST['periode'],
            $annee_scolaire
        ]);

        // Récupération de l'ID auto-incrémenté
        $stage_id = $pdo->lastInsertId();

        $_SESSION['success_message'] = "Demande de stage enregistrée avec succès! Numéro de demande: $stage_id";
        header('Location: etudiant.php');
        exit();

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

function escapeHtml($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portail Étudiant</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .profile-card, .dashboard-card {
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .badge-en_attente { background-color: #ffc107; color: #000; }
        .badge-valide { background-color: #198754; }
        .badge-refuse { background-color: #dc3545; }
        .btn-print { background-color: #6c757d; color: white; }
        .periode-option {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 10px;
        }
        .periode-active {
            border-left: 4px solid #0d6efd;
            background-color: #f8f9fa;
        }
        .contact-info {
            background-color: #f8f9fa;
            border-radius: 5px;
            padding: 15px;
            margin-top: 15px;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-end mb-3">
            <a href="logout.php" class="btn btn-danger">
                <i class="bi bi-box-arrow-right"></i> Déconnexion
            </a>
        </div>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= escapeHtml($_SESSION['success_message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= escapeHtml($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-12 mb-4">
                <h1><i class="bi bi-briefcase"></i> Portail des Stages</h1>
            </div>
        </div>

        <div class="row">
            <!-- Profil à gauche -->
            <div class="col-md-4">
                <div class="card profile-card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="bi bi-person-badge"></i> Profil Étudiant</h4>
                    </div>
                    <div class="card-body">
                        <p><strong>Nom:</strong> <?= escapeHtml($etudiant['nom']) ?></p>
                        <p><strong>Prénom:</strong> <?= escapeHtml($etudiant['prenom']) ?></p>
                        <p><strong>CIN:</strong> <?= escapeHtml($etudiant['cin'] ?? 'Non renseigné') ?></p>
                        <p><strong>Adresse:</strong> <?= escapeHtml($etudiant['adresse']) ?></p>
                        <p><strong>Téléphone:</strong> <?= escapeHtml($etudiant['telephone']) ?></p>
                        <p><strong>Classe:</strong> <?= escapeHtml($etudiant['classe']) ?></p>
                        <p><strong>Département:</strong> <?= escapeHtml($etudiant['nom_department']) ?></p>
                    </div>
                </div>

                <!-- Menu de navigation -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="bi bi-menu-button"></i> Menu</h4>
                    </div>
                    <div class="list-group list-group-flush">
                        <a href="etudiant.php" class="list-group-item list-group-item-action active">
                            <i class="bi bi-list-check"></i> Mes Demandes
                        </a>
                        <a href="nouvelle_demande.php" class="list-group-item list-group-item-action">
                            <i class="bi bi-plus-circle"></i> Nouvelle Demande
                        </a>
                    </div>
                </div>
            </div>

            <!-- Contenu principal à droite -->
            <div class="col-md-8">
                <?php if (basename($_SERVER['PHP_SELF']) === 'nouvelle_demande.php'): ?>
                    <!-- Formulaire de nouvelle demande -->
                    <div class="card dashboard-card">
                        <div class="card-header bg-primary text-white">
                            <h4><i class="bi bi-plus-circle"></i> Nouvelle Demande de Stage</h4>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Type de stage *</label>
                                    <select name="type_stage" class="form-select" required>
                                        <option value="">Sélectionnez un type</option>
                                        <option value="initiation">Initiation</option>
                                        <option value="perfectionnement" <?= !$initiation_valide ? 'disabled' : '' ?>>
                                            Perfectionnement <?= !$initiation_valide ? '(validation initiation requise)' : '' ?>
                                        </option>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Période *</label>
                                    <?php foreach ($periodes_disponibles as $key => $value): ?>
                                        <div class="periode-option periode-active mb-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="periode" 
                                                       id="periode_<?= $key ?>" value="<?= $key ?>" required>
                                                <label class="form-check-label fw-bold" for="periode_<?= $key ?>">
                                                    <?= $value ?>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div class="d-grid mt-4">
                                    <button type="submit" name="submit_demande" class="btn btn-primary btn-lg">
                                        <i class="bi bi-send"></i> Soumettre la demande
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Tableau de bord des demandes -->
                    <div class="card dashboard-card">
                        <div class="card-header bg-primary text-white">
                            <h4><i class="bi bi-list-check"></i> Mes Demandes de Stage</h4>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($stages)): ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>N° Demande</th>
                                                <th>Type</th>
                                                <th>Période</th>
                                                <th>Année</th>
                                                <th>Statut</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($stages as $stage): ?>
                                                <tr>
                                                    <td><?= escapeHtml($stage['id']) ?></td>
                                                    <td><?= ucfirst(escapeHtml($stage['type_stage'])) ?></td>
                                                    <td><?= ucfirst(escapeHtml($stage['periode'])) ?></td>
                                                    <td><?= escapeHtml($stage['annee_scolaire']) ?></td>
                                                    <td>
                                                        <span class="badge badge-<?= str_replace(['é', 'ê'], ['e', 'e'], $stage['statut']) ?>">
                                                            <?= escapeHtml($stage['statut']) ?>
                                                        </span>
                                                    </td>
                                                    <td><?= date('d/m/Y', strtotime($stage['date_creation'])) ?></td>
                                                    <td>
                                                        <button onclick="genererPDF(<?= htmlspecialchars(json_encode([
                                                            'etudiant' => [
                                                                'nom' => $etudiant['nom'],
                                                                'prenom' => $etudiant['prenom'],
                                                                'cin' => $etudiant['cin'],
                                                                'nom_department' => $etudiant['nom_department'],
                                                                'classe' => $etudiant['classe'],
                                                                'adresse' => $etudiant['adresse'] ?? '',
                                                                'ville' => $etudiant['ville'] ?? '',
                                                                'code_postal' => $etudiant['code_postal'] ?? '',
                                                                'telephone' => $etudiant['telephone'] ?? '',
                                                                'email' => $etudiant['email'] ?? ''
                                                            ],
                                                            'stage' => [
                                                                'id' => $stage['id'],
                                                                'type_stage' => $stage['type_stage'],
                                                                'periode' => $stage['periode'],
                                                                'annee_scolaire' => $stage['annee_scolaire'],
                                                                'statut' => $stage['statut'],
                                                                'date_creation' => $stage['date_creation']
                                                            ]
                                                        ]), ENT_QUOTES, 'UTF-8') ?>)" 
                                                        class="btn btn-sm btn-print">
                                                            <i class="bi bi-file-earmark-pdf"></i> PDF
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> Aucune demande de stage enregistrée.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script>
    function genererPDF(data) {
        try {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            // Configuration du document
            doc.setProperties({
                title: `Demande de Stage - ${data.etudiant.nom} ${data.etudiant.prenom}`,
                subject: 'Demande de stage universitaire',
                author: 'ISET Gabès'
            });

            // En-tête avec numéro de demande
            doc.setFontSize(12);
            doc.text(`N° Demande: ${data.stage.id}`, 20, 20);
            doc.setFontSize(16);
            doc.setTextColor(40);
            doc.text("Année Universitaire: " + data.stage.annee_scolaire, 105, 15, { align: 'center' });
            
            // Section Etudiant
            doc.setFontSize(14);
            doc.text("Etudiant(e)", 20, 30);
            
            doc.setFontSize(12);
            doc.text(`Nom: ${data.etudiant.nom}`, 20, 40);
            doc.text(`Prénom: ${data.etudiant.prenom}`, 20, 47);
            doc.text(`N° CIN: ${data.etudiant.cin || 'Non renseigné'}`, 20, 54);
            doc.text(`Département: ${data.etudiant.nom_department}`, 20, 68);
            doc.text(`Classe: ${data.etudiant.classe}`, 20, 75);
            
            // Ajout des informations de contact dans le PDF
            if (data.etudiant.adresse || data.etudiant.ville || data.etudiant.code_postal) {
                doc.text(`Adresse: ${data.etudiant.adresse || ''} ${data.etudiant.code_postal || ''} ${data.etudiant.ville || ''}`, 20, 82);
            }
            if (data.etudiant.telephone) {
                doc.text(`Téléphone: ${data.etudiant.telephone}`, 20, 89);
            }
            if (data.etudiant.email) {
                doc.text(`Email: ${data.etudiant.email}`, 20, 96);
            }
            
            doc.text(`Type Stage: ${data.stage.type_stage}`, 20, 103);
            doc.text(`Période proposée: ${data.stage.periode} au [À compléter]`, 20, 110);
            doc.text("Cachet et signature du Service des Stages et RE", 20, 117);
            
            // Signature étudiant
            doc.text("Fait à ...... le : ......", 20, 132);
            
            // Section Entreprise (vide)
            doc.setFontSize(14);
            doc.text("Entreprise", 20, 147);
            
            doc.setFontSize(12);
            doc.text("Nom de l'entreprise: [À compléter]", 20, 157);
            doc.text("Adresse: [À compléter]", 20, 164);
            doc.text("Gouvernorat: [À compléter]", 20, 171);
            doc.text("Période: du [À compléter] au [À compléter]", 20, 178);
            
            // Signature entreprise
            doc.text("Fait à ...... le : ......", 20, 193);
            
            // Section ISET Gabès
            doc.setFontSize(14);
            doc.text("ISET de Gabès", 20, 208);
            
            doc.setFontSize(10);
            const texteISET = "Ce stage est obligatoire pour compléter la formation de l'étudiant(e). Durant la période de stage, vous êtes assuré(e) par la Mutuelle Accidents Scolaires et Universitaires - MASU - sous le N° SUP 22. En cas d'accident, veuillez informer l'ISET de Gabès le jour même. L'étudiant(e) stagiaire est tenu(e) de se conformer aux directives qui lui seront données et à la discipline la plus stricte au sein de l'établissement d'accueil. A la fin du stage, l'étudiant(e) est appelé(e) à remettre à l'ISET de Gabès l'original du rapport du stage, une copie de l'attestation délivrée par l'entreprise ainsi que le journal de stage dûment rempli et signé par le responsable encadreur du stagiaire au sein de l'entreprise.";
            
            // Diviser le texte en plusieurs lignes
            const splitText = doc.splitTextToSize(texteISET, 170);
            doc.text(splitText, 20, 218);
            
            // Pied de page
            doc.setFontSize(10);
            doc.text("Institut Supérieur des Etudes Technologiques de Gabès - Route de Médenine - Gabès - 6011", 20, 280);
            doc.text("Tél: 75 290 053 - 292 353 | Fax: 75 290 041", 20, 287);
            
            // Sauvegarder le PDF
            doc.save(`Demande_Stage_${data.etudiant.nom}_${data.etudiant.prenom}.pdf`);
            
        } catch (error) {
            console.error("Erreur génération PDF:", error);
            alert("Erreur lors de la génération du PDF");
        }
    }
    </script>
</body>
</html>