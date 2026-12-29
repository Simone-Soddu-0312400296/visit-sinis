const torna = new URLSearchParams(location.search).get('torna');

function vaiAvanti(utente) {
    if (utente.ruolo === 'admin') {
        location.href = 'admin.html';
    } else if (utente.ruolo === 'operatore') {
        location.href = 'operatore.html';
    } else {
        location.href = torna || 'profilo.html';
    }
}

document.getElementById('login').addEventListener('submit', async (e) => {
    e.preventDefault();
    const dati = Object.fromEntries(new FormData(e.target));
    try {
        vaiAvanti(await api('auth/login', 'POST', dati));
    } catch (errore) {
        messaggio('esito-login', errore.message);
    }
});

document.getElementById('registrazione').addEventListener('submit', async (e) => {
    e.preventDefault();
    const dati = Object.fromEntries(new FormData(e.target));
    try {
        vaiAvanti(await api('auth/registrazione', 'POST', dati));
    } catch (errore) {
        messaggio('esito-registrazione', errore.message);
    }
});
