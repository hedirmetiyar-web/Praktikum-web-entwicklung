<?php
session_start();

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

    // Vérification stage d'initiation validé
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM stages WHERE etudiant_id = ? AND type_stage = 'initiation' AND statut = 'validé'");
    $stmt->execute([$etudiant['id']]);
    $initiation_valide = $stmt->fetchColumn();

} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}

// Traitement du formulaire
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

        $stmt = $pdo->prepare("INSERT INTO stages (
            etudiant_id, type_stage, periode, annee_scolaire, statut, date_creation
        ) VALUES (?, ?, ?, ?, 'en_attente', NOW())");
        
        $stmt->execute([
            $etudiant['id'],
            $_POST['type_stage'],
            $_POST['periode'],
            $annee_scolaire
        ]);

        $_SESSION['success_message'] = "Demande de stage enregistrée avec succès!";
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
    <title>Nouvelle Demande de Stage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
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
    </style>
</head>
<body class="bg-light">
    <div class="container py-4">
        <div class="row">
            <div class="col-md-12">
                <h1 class="mb-4"><i class="bi bi-plus-circle"></i> Nouvelle Demande de Stage</h1>
                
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

                <div class="card shadow-sm">
                    <div class="card-body">
                        <form method="POST" action="affiche22.php">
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
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-send"></i> Soumettre la demande
                                </button>
                                <a href="affiche22.php" class="btn btn-outline-secondary mt-2">
                                    <i class="bi bi-arrow-left"></i> Rsetour
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>