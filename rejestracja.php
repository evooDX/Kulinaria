<?php
$host = "localhost";
$baza = "kulinaria";
$uzytkownik = "root";
$haslo = "student";

$conn = new mysqli($host, $uzytkownik, $haslo, $baza);

if ($conn->connect_error) {
    die("Błąd połączenia z bazą: " . $conn->connect_error);
}

$komunikat = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login = trim($_POST["login"]);
    $haslo = trim($_POST["haslo"]);
    $powtorz = trim($_POST["powtorz_haslo"]);

    if (empty($login) || empty($haslo) || empty($powtorz)) {
        $komunikat = "Uzupełnij wszystkie pola!";
    } elseif ($haslo !== $powtorz) {
        $komunikat = "Hasła nie są identyczne!";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $komunikat = "Ten login jest już zajęty!";
        } else {
            $hash = password_hash($haslo, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password_hash) VALUES (?, ?)");
            $stmt->bind_param("ss", $login, $hash);

            if ($stmt->execute()) {
                $komunikat = "Rejestracja przebiegła pomyślnie!.";
            } else {
                $komunikat = "Wystąpił błąd przy rejestracji.";
            }
        }

        $stmt->close();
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
                    <h2>Zarejestruj się</h2>
                </article>

                <article class="loginowy">
                    <p>Login</p>
                    <input type="text" name="login" class="input_login" placeholder="Wprowadź swój login">
                </article>

                <article class="haslowy">
                    <p>Hasło</p>
                    <input type="password" name="haslo" class="input_hasło" placeholder="Wprowadź swoje hasło">
                </article>

                <article class="haslowy">
                    <p>Powtórz hasło</p>
                    <input type="password" name="powtorz_haslo" class="input_hasło" placeholder="Powtórz swoje hasło">
                </article>

                <article class="submitowy">
                    <input type="submit" class="zaloguj" value="Zarejestruj się">
                </article>

                <?php if (!empty($komunikat)): ?>
                    <p style="text-align:center;">
                        <?= $komunikat ?>
                    </p>
                <?php endif; ?>

                <div class="dolny">
                    <a href="main.php"></a>
                    <article class="zarejestrowy">
                        <p>Masz już konto?</p>
                        <a href="logowanie.php">Zaloguj się!</a>
                    </article>
                </div>
            </form>
            </section>
        </main>
</body>
</html>