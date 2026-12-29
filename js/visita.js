const id = new URLSearchParams(location.search).get('id');
const persone = document.getElementById('persone');
let visita = null;
let fasciaScelta = null;

const giorniSettimana = ['domenica', 'lunedì', 'martedì', 'mercoledì', 'giovedì', 'venerdì', 'sabato'];
const mesi = ['gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];

function giornoEsteso(valore) {
    const d = new Date(valore + 'T12:00:00');
    return giorniSettimana[d.getDay()] + ' ' + d.getDate() + ' ' + mesi[d.getMonth()];
}

function aggiornaTotale() {
    document.getElementById('totale').textContent = euro(visita.prezzo * persone.value);
}

async function caricaFasce() {
    const fasce = await api('visite/' + id + '/fasce');
    const contenitore = document.getElementById('giorni');

    if (fasce.length === 0) {
        contenitore.innerHTML = '<p>Al momento non ci sono date disponibili per questa visita.</p>';
        return;
    }

    const perGiorno = {};
    fasce.forEach(f => {
        perGiorno[f.data] = perGiorno[f.data] || [];
        perGiorno[f.data].push(f);
    });

    contenitore.innerHTML = Object.keys(perGiorno).map(giorno => `
        <div class="giorno">
            <h3>${giornoEsteso(giorno)}</h3>
            <div class="fasce">
                ${perGiorno[giorno].map(f => `
                    <button type="button" class="fascia" data-id="${f.id}" ${f.posti_liberi <= 0 ? 'disabled' : ''}>
                        <strong>${ora(f.ora_inizio)}</strong><br>
                        <span class="piccolo">${f.posti_liberi > 0 ? f.posti_liberi + ' posti liberi' : 'Completo'}</span>
                    </button>
                `).join('')}
            </div>
        </div>
    `).join('');

    contenitore.querySelectorAll('.fascia').forEach(bottone => {
        bottone.addEventListener('click', () => {
            contenitore.querySelectorAll('.fascia').forEach(b => b.classList.remove('scelta'));
            bottone.classList.add('scelta');
            fasciaScelta = bottone.dataset.id;
            const f = fasce.find(x => x.id == fasciaScelta);
            document.getElementById('scelta').textContent = giornoEsteso(f.data) + ', ore ' + ora(f.ora_inizio);
            persone.max = Math.min(10, f.posti_liberi);
        });
    });
}

async function avvio() {
    const utente = await utenteCollegato();

    visita = await api('visite/' + id);
    document.title = 'Visit Sinis – ' + visita.titolo;
    document.getElementById('sito').textContent = visita.sito;
    document.getElementById('titolo').textContent = visita.titolo;
    document.getElementById('descrizione').textContent = visita.descrizione;
    document.getElementById('dettagli').innerHTML = `
        <li><strong>${visita.durata_min}</strong> minuti</li>
        <li>${visita.guidata == 1 ? 'Con guida' : 'Senza guida'}</li>
        <li><strong>${euro(visita.prezzo)}</strong> a persona</li>
    `;

    if (!utente) {
        document.getElementById('prenota').innerHTML = '<h2>La tua prenotazione</h2><p>Per prenotare <a href="accesso.html?torna=' + encodeURIComponent('visita.html?id=' + id) + '">accedi o crea un account</a>. Ci vuole un minuto.</p>';
    } else if (utente.ruolo !== 'visitatore') {
        document.getElementById('prenota').innerHTML = '<h2>La tua prenotazione</h2><p>Le prenotazioni si fanno con un account visitatore.</p>';
    } else {
        aggiornaTotale();
        persone.addEventListener('input', aggiornaTotale);
        document.getElementById('modulo').addEventListener('submit', prenota);
    }

    caricaFasce();
}

async function prenota(e) {
    e.preventDefault();

    if (!fasciaScelta) {
        messaggio('esito', 'Scegli prima un orario dall\'elenco.');
        return;
    }

    try {
        const risultato = await api('prenotazioni', 'POST', { fascia_id: fasciaScelta, num_persone: persone.value });
        messaggio('esito', 'Prenotazione confermata. Il tuo codice è ' + risultato.codice + ': lo trovi anche nel tuo profilo.', 'successo');
        fasciaScelta = null;
        document.getElementById('scelta').textContent = 'Scegli un orario dall\'elenco.';
        caricaFasce();
    } catch (errore) {
        messaggio('esito', errore.message);
    }
}

avvio();
