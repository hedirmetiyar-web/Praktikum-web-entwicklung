<?php
session_start();

if (!isset($_SESSION['lettre_data'])) {
    header('Location: admin.php');
    exit();
}

$data = $_SESSION['lettre_data'];
unset($_SESSION['lettre_data']);

// Traductions
$types_stage = [
    'initiation' => 'd\'initiation',
    'perfectionnement' => 'de perfectionnement',
    'pfe' => 'PFE'
];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Lettre d'affectation</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
        .content { margin: 30px 0; }
        .footer { margin-top: 50px; text-align: right; }
        .actions { text-align: center; margin: 30px 0; }
        .btn { background: #2c3e50; color: white; padding: 10px 15px; text-decoration: none; display: inline-block; margin: 0 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Université de [Votre Université]</h2>
        <h3>Département des Stages</h3>
    </div>

    <div class="content">
        <p>Date: <?= date('d/m/Y') ?></p>
        
        <p>À l'attention de:<br>
        <strong><?= $data['entreprise']['nom_entreprise'] ?></strong><br>
        <?= $data['entreprise']['adresse'] ?><br>
        <?= $data['entreprise']['gouvernorat'] ?></p>
        
        <p>Objet: Affectation de stage <?= $types_stage[$data['type_stage']] ?></p>
        
        <p>Madame, Monsieur,</p>
        
        <p>Nous avons le plaisir de vous informer que l'étudiant(e) <strong><?= $data['etudiant']['nom'] ?> <?= $data['etudiant']['prenom'] ?></strong>,
        numéro CIN: <?= $data['etudiant']['numcin'] ?>, a été affecté(e) dans votre entreprise pour effectuer un stage
        <?= $types_stage[$data['type_stage']] ?> dans le cadre de la période <?= $data['periode_stage'] ?> de l'année universitaire
        <?= $data['annee_univ'] ?>.</p>
        
        <p>Nous vous serions reconnaissants de bien vouloir lui accorder l'encadrement nécessaire et de nous faire parvenir
        en fin de stage une évaluation de son travail.</p>
        
        <p>Dans l'attente de votre réponse, nous vous prions d'agréer, Madame, Monsieur, l'expression de nos salutations distinguées.</p>
    </div>

    <div class="footer">
        <p>Le Responsable des Stages</p>
        <p>Université de [Votre Université]</p>
    </div>

    <div class="actions">
        <button onclick="window.print()" class="btn">Imprimer la lettre</button>
        <a href="admin.php?page=affectation_stage" class="btn">Nouvelle affectation</a>
        <a href="admin.php" class="btn">Retour au tableau de bord</a>
    </div>
</body>
</html>