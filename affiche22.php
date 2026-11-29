<?php
require_once 'vendor/autoload.php';

use PhpOffice\PhpWord\TemplateProcessor;

// Connexion à la base de données
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "stage";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connexion échouée : " . $conn->connect_error);
}

// Récupération des informations de l'étudiant
$student_id = 5; // ID de l'étudiant
$sql = "SELECT * FROM etudiants WHERE ID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$etudiant = $result->fetch_assoc();
//$stmt->close();
//$conn->close();
$id_dep=$etudiant['departement_id'];
$sql = "SELECT * FROM departments WHERE ID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_dep);
$stmt->execute();
$result = $stmt->get_result();
$dep = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$etudiant) {
    die("Étudiant non trouvé.");
}
$dd=date("d/m/Y");


$templateProcessor = new TemplateProcessor('demande.docx');

// Remplacer les balises
$templateProcessor->setValue('nom', $etudiant['nom']);
$templateProcessor->setValue('prenom', $etudiant['prenom']);
$templateProcessor->setValue('cin', $etudiant['cin']);
$templateProcessor->setValue('adresse', $etudiant['adresse']);
$templateProcessor->setValue('tel', $etudiant['telephone']);
$templateProcessor->setValue('nomdep', $dep['nom_department']); 
$templateProcessor->setValue('dd', $dd);
// Sauvegarder dans un fichier temporaire
$temp_file = 'temp/demande_remplie_'.$etudiant_id.'.docx';
if (!is_dir('temp')) {
    mkdir('temp'); // Créer le dossier temp s'il n'existe pas
}
$templateProcessor->saveAs($temp_file);

// Rediriger pour convertir en PDF
header("Location: convertir_pdf.php?file=" . urlencode($temp_file));

exit; // Arrêter l'exécution après le téléchargement
?>
