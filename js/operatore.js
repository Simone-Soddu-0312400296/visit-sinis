const campoData = document.getElementById('data');
const campoSito = document.getElementById('sito');

async function caricaElenco() {
    const prenotazioni = await api('operatore/prenotazioni?data=' + campoData.value + '&sito=' + campoSito.value);
    const elenco = document.getElementById('elenco');

    if (prenotazioni.length === 0) {
        elenco.innerHTML = '<p>Nessuna prenotazione per questa data.</p>';
        return;
    }

    elenco.innerHTML = `
        <table>
            <tr><th>Ora</th><th>Visita</th><th>Cliente</th><th>Codice</th><th>Persone</th><th>Ingressi</th><th></th></tr>
            ${prenotazioni.map(p => `
                <tr>
                    <td>${ora(p.ora_inizio)}</td>
                    <td>${testo(p.titolo)}<br><span class="piccolo">${testo(p.sito)}</span></td>
                    <td>${testo(p.cliente)}</td>
                    <td>${testo(p.codice)}</td>
                    <td>${p.num_persone}</td>
                    <td><input type="number" id="ingressi-${p.id}" min="0" max="${p.num_persone}" value="${p.ingressi}" style="width: 70px"></td>
                    <td><button onclick="salvaIngressi(${p.id})">Salva</button></td>
                </tr>
            `).join('')}
        </table>
    `;
}

async function salvaIngressi(id) {
    const ingressi = document.getElementById('ingressi-' + id).value;
    try {
        await api('operatore/prenotazioni/' + id + '/ingresso', 'PATCH', { ingressi: ingressi });
        messaggio('esito', 'Ingressi registrati.', 'successo');
    } catch (errore) {
        messaggio('esito', errore.message);
    }
}

async function avvio() {
    const utente = await utenteCollegato();
    if (!utente || utente.ruolo === 'visitatore') {
        location.href = 'accesso.html';
        return;
    }

    document.getElementById('link-dashboard').hidden = utente.ruolo !== 'admin';

    campoData.value = oggi();

    campoData.addEventListener('change', caricaElenco);
    campoSito.addEventListener('change', caricaElenco);
    caricaElenco();
}

avvio();
