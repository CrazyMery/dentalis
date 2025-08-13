<?php
// Inclusion du header
include 'header.php';

// URL de l'API
$apiUrl = 'http://localhost/api-dentalis/public/api/appointments/upcoming'; // Remplace par l'URL exacte

// Récupération des rendez-vous à venir
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
$response = curl_exec($ch);
curl_close($ch);

$appointments = json_decode($response, true);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="CSS/style.css">
    <title>Cabinet Dentaire</title>
</head>
<body>
    <section class="bienvenue">
        <h1>Bienvenue au Cabinet Dentaire Farid Cabiner</h1>
        <p>Offrez à votre sourire le soin qu'il mérite !</p>
        <button class="btn-rdv" onclick="window.location.href='gestionRdv1.php'">Prendre un rendez-vous</button>
    </section>

    <!-- About Section -->
    <section id="about" class="about">
        <h2>À propos de nous</h2>
        <p>
            Notre cabinet dentaire, situé au cœur de la ville, vous offre des soins dentaires de qualité 
            avec une équipe passionnée et expérimentée. Nous mettons un point d'honneur à vous offrir 
            une expérience confortable et à répondre à tous vos besoins.
        </p>
    </section>

    <!-- Reviews Section -->
    <section id="reviews" class="reviews">
        <h2>Avis de nos patients</h2>
        <ul class="review-list">
            <li>
                <blockquote>
                    "Commentaire1" 
                    <span>- Client1</span>
                </blockquote>
            </li>
        </ul>
    </section>
</body>
</html>
