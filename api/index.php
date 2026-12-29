<?php

session_start();

spl_autoload_register(function ($classe) {
    require __DIR__ . '/classi/' . $classe . '.php';
});

function rispondi($dati, $codice = 200)
{
    http_response_code($codice);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dati, JSON_UNESCAPED_UNICODE);
    exit;
}

$percorso = trim($_GET['percorso'] ?? '', '/');
// Trasforma "prenotazioni/123" in "prenotazioni/{id}" per confrontarlo con le rotte dello switch
$rotta = $_SERVER['REQUEST_METHOD'] . ' ' . preg_replace('#/\d+#', '/{id}', $percorso);
$id = preg_match('#/(\d+)#', $percorso, $m) ? (int) $m[1] : null;
$dati = json_decode(file_get_contents('php://input'), true) ?: [];

try {
    $db = Database::connessione();
    $auth = new Auth($db);

    switch ($rotta) {
        case 'POST auth/login':
            rispondi($auth->login($dati['email'] ?? '', $dati['password'] ?? ''));

        case 'POST auth/registrazione':
            rispondi($auth->registra($dati), 201);

        case 'POST auth/logout':
            $auth->logout();
            rispondi(['ok' => true]);

        case 'GET auth/io':
            rispondi($auth->utente());

        case 'GET siti':
            rispondi((new Sito($db))->tutti());

        case 'GET reperti':
            rispondi((new Reperto($db))->cerca($_GET['sito'] ?? null, $_GET['epoca'] ?? null));

        case 'GET visite':
            rispondi((new Visita($db))->tutte($_GET['sito'] ?? null));

        case 'GET visite/{id}':
            rispondi((new Visita($db))->trova($id));

        case 'GET visite/{id}/fasce':
            rispondi((new Fascia($db))->disponibili($id));

        case 'POST prenotazioni':
            $utente = $auth->richiedi('visitatore');
            rispondi((new Prenotazione($db))->crea($utente['id'], $dati['fascia_id'] ?? 0, $dati['num_persone'] ?? 0), 201);

        case 'GET prenotazioni/mie':
            $utente = $auth->richiedi('visitatore');
            rispondi((new Prenotazione($db))->mie($utente['id']));

        case 'DELETE prenotazioni/{id}':
            $utente = $auth->richiedi('visitatore');
            (new Prenotazione($db))->annulla($id, $utente['id']);
            rispondi(['ok' => true]);

        case 'POST feedback':
            $utente = $auth->richiedi('visitatore');
            rispondi((new Feedback($db))->crea($utente['id'], $dati), 201);

        case 'GET operatore/prenotazioni':
            $auth->richiedi('operatore', 'admin');
            rispondi((new Prenotazione($db))->delGiorno($_GET['data'] ?? date('Y-m-d'), $_GET['sito'] ?? null));

        case 'PATCH operatore/prenotazioni/{id}/ingresso':
            $auth->richiedi('operatore', 'admin');
            (new Prenotazione($db))->registraIngressi($id, $dati['ingressi'] ?? 0);
            rispondi(['ok' => true]);

        case 'GET admin/dashboard':
            $auth->richiedi('admin');
            rispondi((new Dashboard($db))->dati());

        case 'GET admin/fasce':
            $auth->richiedi('admin');
            rispondi((new Fascia($db))->future());

        case 'POST admin/fasce':
            $auth->richiedi('admin');
            rispondi((new Fascia($db))->crea($dati), 201);

        case 'DELETE admin/fasce/{id}':
            $auth->richiedi('admin');
            (new Fascia($db))->elimina($id);
            rispondi(['ok' => true]);

        case 'POST admin/reperti':
            $auth->richiedi('admin');
            rispondi((new Reperto($db))->crea($dati), 201);

        case 'POST admin/immagini':
            $auth->richiedi('admin');
            rispondi(['immagine' => (new Reperto($db))->caricaImmagine($_FILES['immagine'] ?? null)], 201);

        case 'PUT admin/reperti/{id}':
            $auth->richiedi('admin');
            (new Reperto($db))->modifica($id, $dati);
            rispondi(['ok' => true]);

        case 'DELETE admin/reperti/{id}':
            $auth->richiedi('admin');
            (new Reperto($db))->elimina($id);
            rispondi(['ok' => true]);

        default:
            rispondi(['errore' => 'Risorsa non trovata'], 404);
    }
} catch (PDOException $e) {
    rispondi(['errore' => 'Errore del database'], 500);
} catch (Exception $e) {
    $codice = $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 500;
    rispondi(['errore' => $e->getMessage()], $codice);
}
