let visitaDaRecensire = null;
let elenco = [];

async function caricaPrenotazioni() {
    const prenotazioni = await api('prenotazioni/mie');
    elenco = prenotazioni;
    const contenitore = document.getElementById('prenotazioni');

    if (prenotazioni.length === 0) {
        contenitore.innerHTML = '<p>Non hai ancora prenotazioni. <a href="index.html#visite">Scegli una visita</a>.</p>';
        return;
    }

    contenitore.innerHTML = prenotazioni.map(p => {
        const futura = p.data >= oggi();
        const [anno, mese, giorno] = p.data.split('-');
        let azione = '';

        if (p.stato === 'annullata') {
            azione = '<span class="stato">Annullata</span>';
        } else if (p.ingressi > 0 && p.recensita == 0) {
            azione = `<button onclick="apriFeedback(${p.visita_id})">Lascia un parere</button>`;
        } else if (p.ingressi > 0) {
            azione = '<span class="stato">Parere inviato</span>';
        } else if (futura) {
            azione = `<button class="secondario" onclick="annulla(${p.id})">Annulla</button>`;
        } else {
            azione = '<span class="stato">Visita non effettuata</span>';
        }

        return `
            <article class="mia ${p.stato === 'annullata' ? 'annullata' : ''}">
                <div class="mia-data">${giorno}/${mese}<span>${anno}, ore ${ora(p.ora_inizio)}</span></div>
                <div>
                    <h3>${testo(p.titolo)}</h3>
                    <p class="piccolo">${testo(p.sito)}, ${p.num_persone} ${p.num_persone == 1 ? 'persona' : 'persone'}, codice <strong>${testo(p.codice)}</strong></p>
                </div>
                <div>${azione}</div>
            </article>
        `;
    }).join('');
}

async function annulla(id) {
    if (!confirm('Vuoi annullare questa prenotazione?')) {
        return;
    }
    try {
        await api('prenotazioni/' + id, 'DELETE');
        messaggio('esito', 'Prenotazione annullata.', 'successo');
        caricaPrenotazioni();
    } catch (errore) {
        messaggio('esito', errore.message);
    }
}

function apriFeedback(visitaId) {
    visitaDaRecensire = visitaId;
    const titolo = elenco.find(p => p.visita_id == visitaId).titolo;
    document.getElementById('titolo-feedback').textContent = 'Com\'è andata "' + titolo + '"?';
    document.getElementById('box-feedback').hidden = false;
    document.getElementById('box-feedback').scrollIntoView({ behavior: 'smooth' });
}

document.getElementById('feedback').addEventListener('submit', async (e) => {
    e.preventDefault();
    const dati = Object.fromEntries(new FormData(e.target));
    dati.visita_id = visitaDaRecensire;
    try {
        await api('feedback', 'POST', dati);
        messaggio('esito', 'Parere inviato. Grazie!', 'successo');
        document.getElementById('box-feedback').hidden = true;
        e.target.reset();
        caricaPrenotazioni();
    } catch (errore) {
        messaggio('esito', errore.message);
    }
});

async function avvio() {
    const utente = await utenteCollegato();
    if (!utente) {
        location.href = 'accesso.html?torna=profilo.html';
        return;
    }

    if (utente.ruolo === 'admin') {
        location.href = 'admin.html';
        return;
    }
    if (utente.ruolo === 'operatore') {
        location.href = 'operatore.html';
        return;
    }

    document.getElementById('nome').textContent = 'Ciao, ' + utente.nome;
    document.getElementById('email').textContent = utente.email;
    caricaPrenotazioni();
}

avvio();
