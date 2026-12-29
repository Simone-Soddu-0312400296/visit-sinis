async function caricaDashboard() {
    const d = await api('admin/dashboard');

    document.getElementById('n-prenotazioni').textContent = d.prenotazioni;
    document.getElementById('n-visitatori').textContent = d.visitatori;
    document.getElementById('n-riempimento').textContent = d.riempimento + '%';
    document.getElementById('n-voto').textContent = d.voto_medio ? d.voto_medio.toString().replace('.', ',') + ' / 5' : '–';

    const massimo = Math.max(...d.per_sito.map(s => s.visitatori), 1);
    document.getElementById('per-sito').innerHTML = d.per_sito.map(s => `
        <div class="barra">
            <span>${testo(s.sito)}</span>
            <div style="width: ${s.visitatori / massimo * 100}%"></div>
            <strong>${s.visitatori}</strong>
        </div>
    `).join('');

    if (d.ultimi_feedback.length === 0) {
        document.getElementById('feedback').innerHTML = '<p>Nessun parere ricevuto.</p>';
        return;
    }

    document.getElementById('feedback').innerHTML = `
        <table>
            <tr><th>Visita</th><th>Voto</th><th>Commento</th><th>Visitatore</th></tr>
            ${d.ultimi_feedback.map(f => `
                <tr>
                    <td>${testo(f.titolo)}</td>
                    <td>${f.voto}/5</td>
                    <td>${testo(f.commento)}</td>
                    <td>${testo(f.nome)}</td>
                </tr>
            `).join('')}
        </table>
    `;
}

async function caricaFasce() {
    const fasce = await api('admin/fasce');
    document.getElementById('fasce').innerHTML = `
        <table>
            <tr><th>Data</th><th>Ora</th><th>Visita</th><th>Prenotati</th><th></th></tr>
            ${fasce.map(f => `
                <tr>
                    <td>${data(f.data)}</td>
                    <td>${ora(f.ora_inizio)}</td>
                    <td>${testo(f.visita)}</td>
                    <td>${f.prenotati} / ${f.capienza}</td>
                    <td>${f.prenotati == 0 ? `<button class="secondario" onclick="eliminaFascia(${f.id})">Elimina</button>` : ''}</td>
                </tr>
            `).join('')}
        </table>
    `;
}

async function eliminaFascia(id) {
    if (!confirm('Eliminare questa fascia?')) {
        return;
    }
    try {
        await api('admin/fasce/' + id, 'DELETE');
        messaggio('esito', 'Fascia eliminata.', 'successo');
        caricaFasce();
    } catch (errore) {
        messaggio('esito', errore.message);
    }
}

document.getElementById('nuova-fascia').addEventListener('submit', async (e) => {
    e.preventDefault();
    try {
        await api('admin/fasce', 'POST', Object.fromEntries(new FormData(e.target)));
        messaggio('esito', 'Fascia aggiunta.', 'successo');
        caricaFasce();
    } catch (errore) {
        messaggio('esito', errore.message);
    }
});

let reperti = [];
const moduloReperto = document.getElementById('modulo-reperto');

async function caricaReperti() {
    reperti = await api('reperti');
    document.getElementById('reperti').innerHTML = `
        <table>
            <tr><th>Nome</th><th>Luogo</th><th>Epoca</th><th></th></tr>
            ${reperti.map(r => `
                <tr>
                    <td>${testo(r.nome)}</td>
                    <td>${testo(r.sito)}</td>
                    <td>${testo(r.epoca)}</td>
                    <td>
                        <button class="secondario" onclick="modificaReperto(${r.id})">Modifica</button>
                        <button class="secondario" onclick="eliminaReperto(${r.id})">Elimina</button>
                    </td>
                </tr>
            `).join('')}
        </table>
    `;
}

function modificaReperto(id) {
    const r = reperti.find(x => x.id == id);
    for (const campo of ['id', 'sito_id', 'nome', 'epoca', 'materiale', 'descrizione', 'immagine']) {
        moduloReperto.elements[campo].value = r[campo] ?? '';
    }
    document.getElementById('titolo-reperto').textContent = 'Modifica reperto';
    document.getElementById('annulla-modifica').hidden = false;
    document.getElementById('titolo-reperto').scrollIntoView({ behavior: 'smooth' });
}

function nuovoReperto() {
    moduloReperto.reset();
    document.getElementById('titolo-reperto').textContent = 'Nuovo reperto';
    document.getElementById('annulla-modifica').hidden = true;
}

async function eliminaReperto(id) {
    if (!confirm('Eliminare questo reperto dal catalogo?')) {
        return;
    }
    try {
        await api('admin/reperti/' + id, 'DELETE');
        messaggio('esito-reperti', 'Reperto eliminato.', 'successo');
        caricaReperti();
    } catch (errore) {
        messaggio('esito-reperti', errore.message);
    }
}

document.getElementById('annulla-modifica').addEventListener('click', nuovoReperto);

moduloReperto.addEventListener('submit', async (e) => {
    e.preventDefault();
    const dati = Object.fromEntries(new FormData(moduloReperto));
    const file = document.getElementById('file-immagine').files[0];
    try {
        if (file) {
            const invio = new FormData();
            invio.append('immagine', file);
            const risposta = await fetch('api/index.php?percorso=admin/immagini', { method: 'POST', body: invio });
            const json = await risposta.json();
            if (!risposta.ok) {
                throw new Error(json.errore);
            }
            dati.immagine = json.immagine;
        }
        if (dati.id) {
            await api('admin/reperti/' + dati.id, 'PUT', dati);
            messaggio('esito-reperti', 'Reperto aggiornato.', 'successo');
        } else {
            await api('admin/reperti', 'POST', dati);
            messaggio('esito-reperti', 'Reperto aggiunto al catalogo.', 'successo');
        }
        nuovoReperto();
        caricaReperti();
    } catch (errore) {
        messaggio('esito-reperti', errore.message);
    }
});

async function avvio() {
    const utente = await utenteCollegato();
    if (!utente || utente.ruolo !== 'admin') {
        location.href = utente ? 'operatore.html' : 'accesso.html';
        return;
    }

    caricaDashboard();
    caricaFasce();
    caricaReperti();
}

avvio();
