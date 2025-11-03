function zaladujPrzepisy() {
    const params = new URLSearchParams();
    params.append('ajax', 'get_przepisy');

    document.querySelectorAll('input[name="kategoria[]"]:checked')
        .forEach(cb => params.append('kategoria[]', cb.value));

    const czasRadio = document.querySelector('input[name="prep_time"]:checked');
    if (czasRadio) params.append('prep_time', czasRadio.value);

    fetch('main.php?' + params.toString())
        .then(res => res.json())
        .then(przepisy => {
            wyswietlPrzepisy(przepisy);
            document.getElementById('ladowanie').style.display = 'none';
        })
        .catch(err => {
            console.error('Błąd:', err);
            document.getElementById('ladowanie').style.display = 'none';
        });
}

function wyswietlPrzepisy(przepisy) {
    const container = document.getElementById('przepisy');
    if (przepisy.length === 0) {
        container.innerHTML = '<p class="brak-przepisow">Brak przepisów spełniających kryteria wyszukiwania.</p>';
        return;
    }

    let html = '<div class="przepisy-grid">';
    przepisy.forEach(przepis => {
        const isFavorite = ulubioneIds.includes(parseInt(przepis.id));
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
                    <button type="button" onclick="toggleUlubione(${przepis.id})" class="${isFavorite ? 'zapisany' : ''}">
                        ${isFavorite ? '✓ Zapisano' : 'Zapisz przepis'}
                    </button>
                </div>
                <h2 class="nazwa_potrawy">${przepis.tytul}</h2>
            </div>
        `;
    });
    html += '</div>';
    container.innerHTML = html;
}
