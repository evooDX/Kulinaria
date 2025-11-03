

function toggleUlubione(przepisId) {
    const formData = new FormData();
    formData.append('zapisz_przepis', 'true');
    formData.append('przepis_id', przepisId);

    fetch('main.php', { method: 'POST', body: formData })
        .then(response => response.json())
        .then(data => {
            const index = ulubioneIds.indexOf(przepisId);

            if (data.status === 'added' && index === -1) ulubioneIds.push(przepisId);
            if (data.status === 'removed' && index > -1) ulubioneIds.splice(index, 1);

            const button = document.querySelector(`button[onclick="toggleUlubione(${przepisId})"]`);
            if (button) {
                const isNowFavorite = ulubioneIds.includes(przepisId);
                button.textContent = isNowFavorite ? '✓ Zapisano' : 'Zapisz przepis';
                button.className = isNowFavorite ? 'zapisany' : '';
            }
        });
}
