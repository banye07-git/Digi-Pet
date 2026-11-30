<?php
// Start the session so this page can check who signed in.
session_start();

// Send visitors to sign in if they do not have a signed-in session.
if (!isset($_SESSION['user_id'])) {
    header('Location: sign_in.php');
    exit;
}

// Escape the username before displaying it on the page.
$username = htmlspecialchars($_SESSION['username'] ?? 'friend', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Digi-Pet Home</title>
    <link rel="stylesheet" href="form_style.css">
</head>
<body>
    <main id="Login">
        <h1>Welcome, <?= $username ?>!</h1>
        <p class="intro">Your account is signed in.</p>
        <!-- Open the other parts of Digi-Pet from the homepage. -->
        <p><a href="journal.php">Open your journal</a></p>
        <p><a href="dino.html">Play the Dino game</a></p>
    </main>
</body>
</html>
