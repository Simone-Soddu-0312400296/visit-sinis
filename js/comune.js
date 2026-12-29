async function api(percorso, metodo = 'GET', dati = null) {
    const opzioni = { method: metodo, headers: {} };
    if (dati) {
        opzioni.headers['Content-Type'] = 'application/json';
        opzioni.body = JSON.stringify(dati);
    }
    const [risorsa, filtri] = percorso.split('?');
    const indirizzo = 'api/index.php?percorso=' + risorsa + (filtri ? '&' + filtri : '');
    const risposta = await fetch(indirizzo, opzioni);
    const json = await risposta.json();
    if (!risposta.ok) {
        throw new Error(json.errore || 'Errore imprevisto');
    }
    return json;
}

// Converte il testo in HTML sicuro, evitando che il codice scritto dagli utenti venga eseguito
function testo(valore) {
    const div = document.createElement('div');
    div.textContent = valore ?? '';
    return div.innerHTML;
}

function data(valore) {
    const [anno, mese, giorno] = valore.split('-');
    return giorno + '/' + mese + '/' + anno;
}

function ora(valore) {
    return valore.slice(0, 5);
}

function euro(valore) {
    return Number(valore).toFixed(2).replace('.', ',') + ' €';
}

function oggi() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}

function messaggio(id, testoMessaggio, tipo = 'errore') {
    const box = document.getElementById(id);
    box.className = 'messaggio ' + tipo;
    box.textContent = testoMessaggio;
}

async function utenteCollegato() {
    try {
        return await api('auth/io');
    } catch (errore) {
        return null;
    }
}

const esci = document.getElementById('esci');
if (esci) {
    esci.addEventListener('click', async (e) => {
        e.preventDefault();
        await api('auth/logout', 'POST');
        location.href = 'index.html';
    });
}
