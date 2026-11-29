<?php
session_start();
require 'db.php';

// Vérification admin
if (!isset($_SESSION['utilisateur_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$message = '';

// Vérification de la méthode de requête et ajout de stage
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajout_stage'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO stages (titre, description, entreprise_id, region, periode_id) 
                              VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $_POST['titre'],
            $_POST['description'],
            $_POST['entreprise_id'],
            $_POST['region'],
            $_POST['periode_id']
        ]);
        
        $_SESSION['message'] = "Stage ajouté avec succès !";
        header('Location: ?page=ajout_stage'); // Redirige vers la page d'ajout de stage
        exit();
    } catch (PDOException $e) {
        $message = "<div class='error'>Erreur : " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Récupérer les périodes
$periodes = $pdo->query("SELECT id, nom FROM periodes ORDER BY nom")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un nouveau stage</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .form-container {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input, textarea, select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        textarea {
            height: 100px;
        }
        button {
            background: #4CAF50;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <h1>Ajouter un nouveau stage</h1>

    <?= $message ?>

    <div class="form-container">
        <form method="POST">
            <div class="form-group">
                <label for="titre">Titre du stage</label>
                <input type="text" id="titre" name="titre" required>
            </div>

            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" required></textarea>
            </div>

            <div class="form-group">
                <label for="entreprise_id">ID Entreprise</label>
                <input type="number" id="entreprise_id" name="entreprise_id" required>
            </div>

            <div class="form-group">
                <label for="region">Région</label>
                <input type="text" id="region" name="region" required>
            </div>

            <div class="form-group">
                <label for="periode_id">Période</label>
                <select id="periode_id" name="periode_id" required>
                    <?php foreach ($periodes as $periode): ?>
                        <option value="<?= $periode['id'] ?>"><?= htmlspecialchars($periode['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" name="ajout_stage">Enregistrer</button>
            <a href="admin.php?page=ajout_stage" class="btn btn-primary">Retour</a>
        </form>
    </div>
</body>
</html>