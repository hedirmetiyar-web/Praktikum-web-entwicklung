<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = $_POST['login'];
    $mot_de_passe = $_POST['mot_de_passe'];

    $stmt = $pdo->prepare('SELECT * FROM users WHERE login = ?');
    $stmt->execute([$login]);
    $utilisateur = $stmt->fetch();

    if ($utilisateur && $mot_de_passe === $utilisateur['mot_de_passe']) {
        $_SESSION['utilisateur_id'] = $utilisateur['id'];
        $_SESSION['role'] = $utilisateur['role'];
        $_SESSION['login'] = $utilisateur['login'];

        switch ($utilisateur['role']) {
            case 'admin':
                header('Location: admin.php');
                break;
            case 'etudiant':
                header('Location: etudiant.php');
                break;
            case 'agent_de_stage':
                header('Location: agent.php');
                break;
            default:
                header('Location: index.php');
                break;
        }
        exit();
    } else {
        $erreur = "Login ou mot de passe incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - ENET'COM</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --enetcom-blue: #0056b3;
            --enetcom-light-blue: #007bff;
            --enetcom-orange: #fd7e14;
            --enetcom-white: #ffffff;
            --enetcom-light-gray: #f8f9fa;
            --enetcom-dark-gray: #343a40;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--enetcom-light-gray);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            color: var(--enetcom-dark-gray);
        }

        .header {
            background-color: var(--enetcom-white);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 1rem 0;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .logo-container {
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }

        .logo {
            height: 80px;
            margin-right: 1rem;
        }

        .institution-name {
            text-align: center;
        }

        .institution-name h1 {
            color: var(--enetcom-blue);
            font-size: 1.8rem;
            margin-bottom: 0.2rem;
        }

        .institution-name p {
            color: var(--enetcom-orange);
            font-size: 1rem;
            font-weight: 500;
        }

        .main-content {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-grow: 1;
            padding: 2rem 0;
            background: linear-gradient(135deg, rgba(0, 86, 179, 0.1) 0%, rgba(253, 126, 20, 0.1) 100%);
        }

        .login-container {
            display: flex;
            max-width: 1000px;
            width: 100%;
            background-color: var(--enetcom-white);
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .login-image {
            flex: 1;
            background: url('logo.png') center/cover no-repeat;
            display: none;
        }

        .login-form {
            flex: 1;
            padding: 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .login-header {
            margin-bottom: 2rem;
            text-align: center;
        }

        .login-header h2 {
            color: var(--enetcom-blue);
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .login-header p {
            color: var(--enetcom-dark-gray);
            opacity: 0.8;
        }

        .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--enetcom-blue);
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 2.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            border-color: var(--enetcom-light-blue);
            box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.25);
            outline: none;
        }

        .input-icon {
            position: absolute;
            left: 1rem;
            top: 2.5rem;
            color: var(--enetcom-blue);
        }

        .btn {
            background-color: var(--enetcom-orange);
            color: white;
            border: none;
            padding: 0.8rem;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn:hover {
            background-color: #e06c00;
            transform: translateY(-2px);
        }

        .btn i {
            margin-right: 0.5rem;
        }

        .erreur {
            color: #dc3545;
            background-color: #f8d7da;
            border: 1px solid #f5c6cb;
            padding: 0.8rem;
            border-radius: 5px;
            margin-bottom: 1.5rem;
            text-align: center;
            font-size: 0.9rem;
        }

        .footer {
            background-color: var(--enetcom-dark-gray);
            color: var(--enetcom-white);
            text-align: center;
            padding: 1.5rem 0;
            font-size: 0.9rem;
        }

        @media (min-width: 768px) {
            .login-image {
                display: block;
            }

            .logo-container {
                justify-content: flex-start;
            }

            .institution-name {
                text-align: left;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="logo-container">
                <!-- Remplace 'logo.png' par ton propre logo -->
                <img src="logo.png" alt="Logo ENET'COM" class="logo">
                <div class="institution-name">
                    <h1>ENET'COM</h1>
                    <p>École Nationale d'Électronique et de Télécommunications</p>
                </div>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="login-container">
            <div class="login-image"></div>
            <div class="login-form">
                <div class="login-header">
                    <h2>Connexion</h2>
                    <p>Accédez à votre espace personnel</p>
                </div>

                <?php if (isset($erreur)) : ?>
                    <div class="erreur"><?= $erreur ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="login">Login</label>
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" id="login" name="login" class="form-control" placeholder="Entrez votre identifiant" required>
                    </div>

                    <div class="form-group">
                        <label for="mot_de_passe">Mot de passe</label>
                        <i class="fas fa-lock input-icon"></i>
                        <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control" placeholder="Entrez votre mot de passe" required>
                    </div>

                    <button type="submit" class="btn">
                        <i class="fas fa-sign-in-alt"></i> Se connecter
                    </button>
                </form>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> ENET'COM - Tous droits réservés</p>
            <p>Plateforme de gestion des stages</p>
        </div>
    </footer>
</body>
<body>
    <p style="color: red; font-size: 24px;">TEST MODIFICATION</p>
</html>
