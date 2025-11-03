<?php
$host = "localhost";
$baza = "kulinaria";
$uzytkownik = "root";
$haslo = "student";

$conn = new mysqli($host, $uzytkownik, $haslo, $baza);

if ($conn->connect_error) {
    die("Błąd połączenia z bazą: " . $conn->connect_error);
}

session_start();
$komunikat = "";
if (isset($_COOKIE['remember_me']) && !isset($_SESSION['user_id'])) {
    $user_id = $_COOKIE['remember_me'];
    $stmt = $conn->prepare("SELECT id, username FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($id, $username);
    if ($stmt->fetch()) {
        $_SESSION['user_id'] = $id;
        $_SESSION['username'] = $username;
    }
    $stmt->close();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login = trim($_POST["login"]);
    $haslo = trim($_POST["haslo"]);
    $zapamietaj = isset($_POST["remember"]);

    if ($login && $haslo) {
        $stmt = $conn->prepare("SELECT id, password_hash FROM users WHERE username = ?");
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $stmt->bind_result($id, $hash);

        if ($stmt->fetch()) {
            if (password_verify($haslo, $hash)) {
                // logowanie poprawne
                $_SESSION["user_id"] = $id;
                $_SESSION["username"] = $login;

                // zapamiętaj użytkownika przez 7 dni
                if ($zapamietaj) {
                    setcookie("remember_me", $id, time() + (7 * 24 * 60 * 60), "/");
                }

                header("Location: main.php");
                exit;
            } else {
                $error = "Nieprawidłowe hasło.";
            }
        } else {
            $error = "Nie znaleziono użytkownika.";
        }

        $stmt->close();
    } else {
        $error = "Wprowadź login i hasło.";
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="style2.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">

</head>
<body>
        <main>
            <section class="wszystko">
        <form method="POST">
            <article class="headerowy">
                <h2>Zaloguj się teraz</h2>
            </article>
            <article class="loginowy">
                <p>Login</p>
                <input type="text" name="login" class="input_login" placeholder="Wprowadź swój login">
            </article>
            <article class="haslowy">
                <p>Hasło</p>
                <input type="password" name="haslo" class="input_hasło" placeholder="Wprowadź swoje hasło">
            </article>
            <article class="submitowy">
                <label><input type="checkbox">Zapamiętaj mnie</label>
                <input type="submit" class="zaloguj" value="Zaloguj się">
            </article>
            <?php if ($komunikat): ?>
                <p style="color:red; text-align:center;"><?= htmlspecialchars($komunikat) ?></p>
            <?php endif; ?>
            <div class="dolny">
                <a href="main.php"></a>
                <article class="zarejestrowy">
                    <p>Nie masz konta?</p>
                    <a href="rejestracja.php">Zarejestruj się!</a>
                </article>
            </div>
        </form>
            </section>
        </main>
</body>
</html>