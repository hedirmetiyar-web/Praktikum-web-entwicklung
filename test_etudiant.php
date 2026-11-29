<?php
require 'db.php';
session_start();
$_SESSION['utilisateur_id'] = 1; // ID existant dans votre DB
$_POST = [
    'submit_demande' => 1,
    'type_stage' => 'initiation',
    'periode' => 'été'
];
require 'etudiant.php';