const filtroSito = document.getElementById('filtro-sito');
const filtroEpoca = document.getElementById('filtro-epoca');
const coloriEpoca = { 'Età punica': 'punica', 'Età romana': 'romana' };

function figura(r) {
    if (r.immagine) {
        return `<img class="reperto-foto" src="img/reperti/${testo(r.immagine)}" alt="${testo(r.nome)}">`;
    }
    return `<div class="reperto-figura ${coloriEpoca[r.epoca] || ''}" aria-hidden="true">${testo(r.nome.charAt(0))}</div>`;
}

async function caricaReperti() {
    const reperti = await api('reperti?sito=' + filtroSito.value + '&epoca=' + encodeURIComponent(filtroEpoca.value));
    const contenitore = document.getElementById('reperti');

    if (reperti.length === 0) {
        contenitore.innerHTML = '<p>Nessun reperto per questi filtri. Prova con un altro luogo o un\'altra epoca.</p>';
        return;
    }

    contenitore.innerHTML = reperti.map(r => `
        <article class="reperto">
            ${figura(r)}
            <div class="reperto-testo">
                <span class="reperto-epoca">${testo(r.epoca)}</span>
                <h3>${testo(r.nome)}</h3>
                <p>${testo(r.descrizione)}</p>
                <p class="piccolo">${testo(r.materiale)}, ${testo(r.sito)}</p>
            </div>
        </article>
    `).join('');
}

filtroSito.addEventListener('change', caricaReperti);
filtroEpoca.addEventListener('change', caricaReperti);
caricaReperti();
