<?php
require_once 'db.php';

if (isset($_GET['cin'])) {
    $cin = $_GET['cin'];
    $stmt = $pdo->prepare("SELECT nom, prenom FROM etudiants WHERE cin = ?");
    $stmt->execute([$cin]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        echo json_encode($student);
    } else {
        echo json_encode(null);
    }
}
?>
