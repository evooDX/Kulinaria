<?php
session_start();

$host = "localhost";
$baza = "kulinaria";
$uzytkownik = "root";
$haslo = "student";

$conn = mysqli_connect($host, $uzytkownik, $haslo, $baza);
if (!$conn) {
    die("Połączenie nieudane: " . mysqli_connect_error());
}

// CIASTECZKO
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    $user_id = $_COOKIE['remember_me'];
    $sql = "SELECT id, username FROM users WHERE id = '$user_id'";
    $result = mysqli_query($conn, $sql);
    if ($row = mysqli_fetch_assoc($result)) {
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['username'] = $row['username'];
    }
}

if (!isset($_SESSION['user_id'])) {
    header("Location: logowanie.php");
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    setcookie("remember_me", "", time() - 3600, "/");
    header("Location: logowanie.php");
    exit;
}

    if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_przepisy') {
        header('Content-Type: application/json');
        
        $sql = "SELECT * FROM przepisy WHERE 1=1";

        if (isset($_GET['kategoria']) && is_array($_GET['kategoria'])) {
            $kategorie = $_GET['kategoria'];
            if (!empty($kategorie)) {
                $kategorie_escaped = array_map(function($kat) use ($conn) {
                    return "'" . mysqli_real_escape_string($conn, $kat) . "'";
                }, $kategorie);
                $kategorie_string = implode(",", $kategorie_escaped);
                $sql .= " AND kategoria IN ($kategorie_string)";
            }
        }

    if (isset($_GET['prep_time']) && !empty($_GET['prep_time'])) {
        $prep_time = mysqli_real_escape_string($conn, $_GET['prep_time']);
        if ($prep_time == '15') {
            $sql .= " AND czas_przygotowania <= 15";
        } elseif ($prep_time == '30') {
            $sql .= " AND czas_przygotowania <= 30";
        } elseif ($prep_time == '999') {
            $sql .= " AND czas_przygotowania > 30";
        }
    }

    $sql .= " ORDER BY tytul ASC";
    $result = mysqli_query($conn, $sql);
    
    $przepisy = [];
    while($row = mysqli_fetch_assoc($result)) {
        $przepisy[] = $row;
    }
    
    echo json_encode($przepisy);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['zapisz_przepis'])) {
    $przepis_id = $_POST['przepis_id'];
    $user_id = $_SESSION['user_id'];

    $check_sql = "SELECT id FROM ulubione WHERE user_id = '$user_id' AND przepis_id = '$przepis_id'";
    $check_result = mysqli_query($conn, $check_sql);

    if (mysqli_num_rows($check_result) === 0) {
        $insert_sql = "INSERT INTO ulubione (user_id, przepis_id) VALUES ('$user_id', '$przepis_id')";
        mysqli_query($conn, $insert_sql);
        echo json_encode(['status' => 'added']);
    } else {
        $delete_sql = "DELETE FROM ulubione WHERE user_id = '$user_id' AND przepis_id = '$przepis_id'";
        mysqli_query($conn, $delete_sql);
        echo json_encode(['status' => 'removed']);
    }
    exit;
}

$user_id = $_SESSION['user_id'];
$fav_sql = "SELECT przepis_id FROM ulubione WHERE user_id = '$user_id'";
$fav_result = mysqli_query($conn, $fav_sql);
$ulubione_ids = [];
while($row = mysqli_fetch_assoc($fav_result)) {
    $ulubione_ids[] = $row['przepis_id'];
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kulinaria - Przepisy</title>
    <link rel="stylesheet" href="style.css">
    <>
    <link href="https://fonts.googleapis.com/css2?family=EB+Garamond:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body>
    <header>
        <div class="header-lewo">  
            <a href="?logout=1">
                <button class="przycisk_login">Wyloguj</button>
            </a>
            <a href="ulubione.php">
                <button class="przycisk_ulubione">Zapisane przepisy</button>
            </a>
            <a href="sklep.php">
                <button class="przycisk_sklep">Sklep</button>
            </a>
        </div>        
        <div class="header-srodek">
            <img src="logo.png" class="logo">
        </div>
        <div class="header-prawo">
            <h1>Witaj, <?php echo $_SESSION['username'];?></h1>
        </div>
        </div>
    </header>    
    <main>
        <aside>
            <form id="formularz_filtrow">
                <div class="gorny_aside">
                    <h3 class="filtruj">Filtruj</h3>
                    <a href="javascript:void(0)" class="zresetuj_link" onclick="resetujFiltry()">
                        <p class="zresetuj">Zresetuj filtry</p>
                    </a>
                </div>
                
                <div class="box_filtru">
                    <div class="header_box">
                        <p>Kategoria</p>
                        <span class="material-icons">arrow_drop_down</span>
                    </div>
                    <ul class="dropdown">
                        <li><input type="checkbox" name="kategoria[]" value="Śniadanie" id="kat_sniadanie"> Śniadanie</li>
                        <li><input type="checkbox" name="kategoria[]" value="Obiad" id="kat_obiad"> Obiad</li>
                        <li><input type="checkbox" name="kategoria[]" value="Lunch" id="kat_lunch"> Lunch</li>
                        <li><input type="checkbox" name="kategoria[]" value="Deser" id="kat_deser"> Deser</li>
                        <li><input type="checkbox" name="kategoria[]" value="Napój" id="kat_napoj"> Napój</li>
                    </ul>
                </div>
                
                <div class="box_filtru">
                    <div class="header_box">
                        <p>Czas przygotowania</p>
                        <span class="material-icons">arrow_drop_down</span>
                    </div>
                    <ul class="dropdown">
                        <li><input type="radio" name="prep_time" value="15" id="czas_15"> Poniżej 15 minut</li>
                        <li><input type="radio" name="prep_time" value="30" id="czas_30"> do 30 minut</li>
                        <li><input type="radio" name="prep_time" value="999" id="czas_999"> Powyżej 30 minut</li>
                    </ul>
                </div>
            </form>
        </aside>
        <section class="sklep-container">
            <h2>Nasze Produkty</h2>
                <iframe src="bknwh7-pe.myshopify.com" 
                    width="100%" 
                    height="800px"
                    style="border: none; border-radius: 10px;"
                    id="shopify-frame">
                </iframe>
        </section>
    </main>

    <script>

        // Funkcja do zapisywania i usuwania z ulubionych
        function toggleUlubione(przepisId) {
            const formData = new FormData();
            formData.append('zapisz_przepis', 'true');
            formData.append('przepis_id', przepisId);

            fetch('main.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const index = ulubioneIds.indexOf(przepisId);
                
                if (data.status === 'added') {
                    // Dodajemy do ulubionych
                    if (index === -1) {
                        ulubioneIds.push(przepisId);
                    }
                } else if (data.status === 'removed') {
                    // Usuwamy z ulubionych
                    if (index > -1) {
                        ulubioneIds.splice(index, 1);
                    }
                }
                
                // Aktualizujemy wygląd przycisku
                const button = document.querySelector(`button[onclick="toggleUlubione(${przepisId})"]`);
                if (button) {
                    const isNowFavorite = ulubioneIds.includes(przepisId);
                    button.textContent = isNowFavorite ? '✓ Zapisano' : 'Zapisz przepis';
                    button.className = isNowFavorite ? 'zapisany' : '';
                }

            });
        }

        // Funkcja do resetowania filtrów
        function resetujFiltry() {
            document.querySelectorAll('input[name="kategoria[]"]').forEach(checkbox => {
                checkbox.checked = false;
            });
            document.querySelectorAll('input[name="prep_time"]').forEach(radio => {
                radio.checked = false;
            });
            zaladujPrzepisy();
        }

        // Funkcja do wyszukiwania
        function szukajPrzepisy() {
            alert('Funkcja wyszukiwania będzie dodana później');
        }

        // Inicjalizacja po załadowaniu strony
        document.addEventListener('DOMContentLoaded', function() {
            
            // Ustawiamy dropdowny jako zwinięte na starcie
            document.querySelectorAll('.box_filtru').forEach(box => {
                const dropdown = box.querySelector('.dropdown');
                dropdown.style.maxHeight = null;
            });

            // Ładujemy początkowe przepisy
            zaladujPrzepisy();

            // Dodajemy nasłuchiwanie zmian w filtrach
            document.querySelectorAll('input[name="kategoria[]"], input[name="prep_time"]').forEach(input => {
                input.addEventListener('change', zaladujPrzepisy);
            });

            // Enter w polu wyszukiwania
            document.getElementById('szukaj_input').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    szukajPrzepisy();
                }
            });
        });

        // Obsługa rozwijania i zwijania dropdownów
        const boxes = document.querySelectorAll('.box_filtru');
        boxes.forEach(box => {
            const header = box.querySelector('.header_box');
            const dropdown = box.querySelector('.dropdown');

            header.addEventListener('click', () => {
                if (dropdown.style.maxHeight) {
                    dropdown.style.maxHeight = null;
                } else {
                    dropdown.style.maxHeight = dropdown.scrollHeight + "px";
                }
            });
        });
    </script>
</body>
</html>