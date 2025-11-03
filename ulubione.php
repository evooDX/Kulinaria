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
if (isset($_GET['ajax']) && $_GET['ajax'] == 'get_ulubione') {
    header('Content-Type: application/json');
    
    $user_id = $_SESSION['user_id'];
    $sql = "SELECT p.* FROM przepisy p 
            INNER JOIN ulubione u ON p.id = u.przepis_id
            WHERE u.user_id = '$user_id'";

    if (isset($_GET['kategoria']) && is_array($_GET['kategoria'])) {
        $kategorie = $_GET['kategoria'];
        if (!empty($kategorie)) {
            $kategorie_escaped = array_map(function($kat) use ($conn) {
                return "'" . mysqli_real_escape_string($conn, $kat) . "'";
            }, $kategorie);
            $kategorie_string = implode(",", $kategorie_escaped);
            $sql .= " AND p.kategoria IN ($kategorie_string)";
        }
    }

    if (isset($_GET['prep_time']) && !empty($_GET['prep_time'])) {
        $prep_time = mysqli_real_escape_string($conn, $_GET['prep_time']);
        if ($prep_time == '15') {
            $sql .= " AND    p.czas_przygotowania <= 15";
        } elseif ($prep_time == '30') {
            $sql .= " AND p.czas_przygotowania <= 30";
        } elseif ($prep_time == '999') {
            $sql .= " AND p.czas_przygotowania > 30";
        }
    }

    $sql .= " ORDER BY p.tytul ASC";
    $result = mysqli_query($conn, $sql);
    
    $przepisy = [];
    while($row = mysqli_fetch_assoc($result)) {
        $przepisy[] = $row;
    }
    
    echo json_encode($przepisy);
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
    <title>Kulinaria - Zapisane przepisy</title>
    <link rel="stylesheet" href="style.css">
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
        <a href="main.php">
            <button class="przycisk_ulubione">Wszystkie przepisy</button>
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
                    <li><input type="checkbox" name="kategoria[]" value="Śniadanie"> Śniadanie</li>
                    <li><input type="checkbox" name="kategoria[]" value="Obiad"> Obiad</li>
                    <li><input type="checkbox" name="kategoria[]" value="Lunch"> Lunch</li>
                    <li><input type="checkbox" name="kategoria[]" value="Deser"> Deser</li>
                    <li><input type="checkbox" name="kategoria[]" value="Napój"> Napój</li>
                </ul>
            </div>
            
            <div class="box_filtru">
                <div class="header_box">
                    <p>Czas przygotowania</p>
                    <span class="material-icons">arrow_drop_down</span>
                </div>
                <ul class="dropdown">
                    <li><input type="radio" name="prep_time" value="15"> Poniżej 15 minut</li>
                    <li><input type="radio" name="prep_time" value="30"> do 30 minut</li>
                    <li><input type="radio" name="prep_time" value="999"> Powyżej 30 minut</li>
                </ul>
            </div>
        </form>
    </aside>
    
    <section id="sekcja_przepisow">
        <div id="ladowanie" style="display:none;">
            <p>Ładowanie przepisów...</p>
        </div>
        <div id="przepisy_container"></div>
    </section>
</main>

<script>
let ulubioneIds = <?php echo json_encode($ulubione_ids); ?>;

function zaladujPrzepisy() {
    document.getElementById('ladowanie').style.display = 'block';
    document.getElementById('przepisy_container').innerHTML = '';

    const params = new URLSearchParams();
    params.append('ajax', 'get_ulubione');

    document.querySelectorAll('input[name="kategoria[]"]:checked').forEach(cb => {
        params.append('kategoria[]', cb.value);
    });

    const czasRadio = document.querySelector('input[name="prep_time"]:checked');
    if (czasRadio) params.append('prep_time', czasRadio.value);

    fetch('ulubione.php?' + params.toString())
        .then(res => res.json())
        .then(przepisy => {
            wyswietlPrzepisy(przepisy);
            document.getElementById('ladowanie').style.display = 'none';
        })
        .catch(err => {
            console.error(err);
            document.getElementById('ladowanie').style.display = 'none';
        });
}

function wyswietlPrzepisy(przepisy) {
    const container = document.getElementById('przepisy_container');
    if (przepisy.length === 0) {
        container.innerHTML = '<p class="brak-przepisow">Brak zapisanych przepisów.</p>';
        return;
    }

    let html = '<div class="przepisy-grid">';
    przepisy.forEach(przepis => {
        const isFav = ulubioneIds.includes(parseInt(przepis.id));
        html += `
            <div class="zdjecie">
                <div class="ostre_krawedzie">
                    <img src="${przepis.obrazek}" alt="${przepis.tytul}" class="zdjecie_zdjecia">
                    <div class="overlay">
                        <p>${przepis.opis}</p>
                        <p><strong>Czas:</strong> ${przepis.czas_przygotowania} min</p>
                        <p><strong>Kategoria:</strong> ${przepis.kategoria}</p>
                    </div>
                </div>
                <div class="zapisz_rodzic">
                    <button type="button" onclick="toggleUlubione(${przepis.id})" class="${isFav ? 'zapisany' : ''}">
                        ${isFav ? '✓ Zapisano' : 'Usuń przepis'}
                    </button>
                </div>
                <h2 class="nazwa_potrawy">${przepis.tytul}</h2>
            </div>
        `;
    });
    html += '</div>';
    container.innerHTML = html;
}

function toggleUlubione(id) {
    const fd = new FormData();
    fd.append('zapisz_przepis', 'true');
    fd.append('przepis_id', id);

    fetch('main.php', { method: 'POST', body: fd })
        .then(res => res.json())
        .then(data => {
            const index = ulubioneIds.indexOf(id);
            if (data.status === 'added' && index === -1) ulubioneIds.push(id);
            else if (data.status === 'removed' && index > -1) ulubioneIds.splice(index, 1);

            const btn = document.querySelector(`button[onclick="toggleUlubione(${id})"]`);
            if (btn) {
                const nowFav = ulubioneIds.includes(id);
                btn.textContent = nowFav ? '✓ Zapisano' : 'Zapisz przepis';
                btn.className = nowFav ? 'zapisany' : '';
            }

            zaladujPrzepisy(); // odświeżamy listę po usunięciu
        });
}

function resetujFiltry() {
    document.querySelectorAll('input[name="kategoria[]"]').forEach(cb => cb.checked = false);
    document.querySelectorAll('input[name="prep_time"]').forEach(rb => rb.checked = false);
    zaladujPrzepisy();
}

document.addEventListener('DOMContentLoaded', function() {
    zaladujPrzepisy();
    document.querySelectorAll('input[name="kategoria[]"], input[name="prep_time"]').forEach(input => {
        input.addEventListener('change', zaladujPrzepisy);
    });
});

// Dropdowny
document.querySelectorAll('.box_filtru').forEach(box => {
    const header = box.querySelector('.header_box');
    const dropdown = box.querySelector('.dropdown');
    header.addEventListener('click', () => {
        dropdown.style.maxHeight = dropdown.style.maxHeight ? null : dropdown.scrollHeight + "px";
    });
});
</script>
</body>
</html>
