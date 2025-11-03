function resetujFiltry() {
    document.querySelectorAll('input[name="kategoria[]"]').forEach(cb => cb.checked = false);
    document.querySelectorAll('input[name="prep_time"]').forEach(radio => radio.checked = false);
    zaladujPrzepisy();
}

function szukajPrzepisy() {
    alert('Funkcja wyszukiwania będzie dodana później');
}

function initFiltry() {
    document.querySelectorAll('input[name="kategoria[]"], input[name="prep_time"]')
        .forEach(input => input.addEventListener('change', zaladujPrzepisy));

    document.getElementById('szukaj_input').addEventListener('keypress', e => {
        if (e.key === 'Enter') szukajPrzepisy();
    });

    const boxes = document.querySelectorAll('.box_filtru');
    boxes.forEach(box => {
        const header = box.querySelector('.header_box');
        const dropdown = box.querySelector('.dropdown');
        dropdown.style.maxHeight = null;

        header.addEventListener('click', () => {
            dropdown.style.maxHeight = dropdown.style.maxHeight ? null : dropdown.scrollHeight + "px";
        });
    });
}
