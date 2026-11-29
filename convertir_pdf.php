<?php
require_once 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_GET['file'])) {
    die("Fichier introuvable.");
}

$temp_word_file = $_GET['file'];

// Charger Word et convertir en HTML
$phpWord = \PhpOffice\PhpWord\IOFactory::load($temp_word_file, 'Word2007');
$htmlWriter = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'HTML');

// Sauvegarder le HTML temporaire
$temp_html_file = str_replace('.docx', '.html', $temp_word_file);
$htmlWriter->save($temp_html_file);

// Lire HTML
$html_content = file_get_contents($temp_html_file);

// Charger HTML dans DomPDF
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html_content);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Envoyer le PDF
$dompdf->stream('demande_stage.pdf', ['Attachment' => false]);

// Nettoyer fichiers temporaires
unlink($temp_word_file);
unlink($temp_html_file);

exit;
?>
