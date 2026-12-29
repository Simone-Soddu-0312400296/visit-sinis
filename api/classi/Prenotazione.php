<?php

class Prenotazione
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function crea($utenteId, $fasciaId, $persone)
    {
        $persone = (int) $persone;
        if ($persone < 1 || $persone > 10) {
            throw new Exception('Puoi prenotare da 1 a 10 persone', 400);
        }

        $this->db->beginTransaction();
        try {
            // Blocca la fascia, due prenotazioni contemporanee non possono superare la capienza
            $st = $this->db->prepare('SELECT capienza, data FROM fascia WHERE id = ? FOR UPDATE');
            $st->execute([$fasciaId]);
            $fascia = $st->fetch();

            if (!$fascia) {
                throw new Exception('Fascia non trovata', 404);
            }
            if ($fascia['data'] < date('Y-m-d')) {
                throw new Exception('Questa fascia è già passata', 400);
            }

            $st = $this->db->prepare('SELECT COALESCE(SUM(num_persone), 0) FROM prenotazione WHERE fascia_id = ? AND stato = \'confermata\'');
            $st->execute([$fasciaId]);
            $occupati = (int) $st->fetchColumn();

            if ($occupati + $persone > $fascia['capienza']) {
                throw new Exception('Posti esauriti: ne restano ' . ($fascia['capienza'] - $occupati), 409);
            }

            $codice = 'SH' . strtoupper(bin2hex(random_bytes(4)));
            $st = $this->db->prepare('INSERT INTO prenotazione (utente_id, fascia_id, codice, num_persone) VALUES (?, ?, ?, ?)');
            $st->execute([$utenteId, $fasciaId, $codice, $persone]);
            $id = (int) $this->db->lastInsertId();

            $this->db->commit();
            return ['id' => $id, 'codice' => $codice];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function mie($utenteId)
    {
        $st = $this->db->prepare(
            'SELECT p.id, p.codice, p.num_persone, p.stato, p.ingressi,
                    f.data, f.ora_inizio, v.id AS visita_id, v.titolo, s.nome AS sito,
                    (SELECT COUNT(*) FROM feedback fb WHERE fb.utente_id = p.utente_id AND fb.visita_id = v.id) AS recensita
             FROM prenotazione p
             JOIN fascia f ON f.id = p.fascia_id
             JOIN visita v ON v.id = f.visita_id
             JOIN sito s ON s.id = v.sito_id
             WHERE p.utente_id = ?
             ORDER BY f.data DESC, f.ora_inizio DESC'
        );
        $st->execute([$utenteId]);
        return $st->fetchAll();
    }

    public function annulla($id, $utenteId)
    {
        $st = $this->db->prepare(
            'SELECT p.stato, p.ingressi, f.data FROM prenotazione p JOIN fascia f ON f.id = p.fascia_id
             WHERE p.id = ? AND p.utente_id = ?'
        );
        $st->execute([$id, $utenteId]);
        $prenotazione = $st->fetch();

        if (!$prenotazione) {
            throw new Exception('Prenotazione non trovata', 404);
        }
        if ($prenotazione['stato'] === 'annullata') {
            throw new Exception('Prenotazione già annullata', 400);
        }
        if ($prenotazione['data'] < date('Y-m-d')) {
            throw new Exception('Non puoi annullare una visita passata', 400);
        }
        if ($prenotazione['ingressi'] > 0) {
            throw new Exception('Non puoi annullare una visita già effettuata', 400);
        }

        $st = $this->db->prepare('UPDATE prenotazione SET stato = \'annullata\' WHERE id = ?');
        $st->execute([$id]);
    }

    public function delGiorno($data, $sitoId)
    {
        $sql = 'SELECT p.id, p.codice, p.num_persone, p.ingressi, f.ora_inizio, v.titolo, s.nome AS sito,
                       CONCAT(u.nome, \' \', u.cognome) AS cliente
                FROM prenotazione p
                JOIN fascia f ON f.id = p.fascia_id
                JOIN visita v ON v.id = f.visita_id
                JOIN sito s ON s.id = v.sito_id
                JOIN utente u ON u.id = p.utente_id
                WHERE p.stato = \'confermata\' AND f.data = ?';
        $parametri = [$data];

        if ($sitoId) {
            $sql .= ' AND s.id = ?';
            $parametri[] = $sitoId;
        }

        $st = $this->db->prepare($sql . ' ORDER BY f.ora_inizio, v.titolo');
        $st->execute($parametri);
        return $st->fetchAll();
    }

    public function registraIngressi($id, $ingressi)
    {
        $st = $this->db->prepare('SELECT num_persone FROM prenotazione WHERE id = ? AND stato = \'confermata\'');
        $st->execute([$id]);
        $persone = $st->fetchColumn();

        if ($persone === false) {
            throw new Exception('Prenotazione non trovata', 404);
        }
        $ingressi = (int) $ingressi;
        if ($ingressi < 0 || $ingressi > $persone) {
            throw new Exception('Numero di ingressi non valido', 400);
        }

        $st = $this->db->prepare('UPDATE prenotazione SET ingressi = ? WHERE id = ?');
        $st->execute([$ingressi, $id]);
    }
}
