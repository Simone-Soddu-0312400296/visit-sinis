<?php

class Feedback
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function crea($utenteId, $dati)
    {
        $visitaId = (int) ($dati['visita_id'] ?? 0);
        $voto = (int) ($dati['voto'] ?? 0);
        $commento = trim($dati['commento'] ?? '');

        if ($voto < 1 || $voto > 5) {
            throw new Exception('Il voto va da 1 a 5', 400);
        }

        // Si può lasciare un parere solo se l'operatore ha confermato l'ingresso
        $st = $this->db->prepare(
            'SELECT COUNT(*) FROM prenotazione p JOIN fascia f ON f.id = p.fascia_id
             WHERE p.utente_id = ? AND f.visita_id = ? AND p.stato = \'confermata\' AND p.ingressi > 0'
        );
        $st->execute([$utenteId, $visitaId]);
        if ($st->fetchColumn() == 0) {
            throw new Exception('Puoi recensire solo visite che hai fatto', 403);
        }

        $st = $this->db->prepare('SELECT id FROM feedback WHERE utente_id = ? AND visita_id = ?');
        $st->execute([$utenteId, $visitaId]);
        if ($st->fetch()) {
            throw new Exception('Hai già recensito questa visita', 409);
        }

        $st = $this->db->prepare('INSERT INTO feedback (utente_id, visita_id, voto, commento) VALUES (?, ?, ?, ?)');
        $st->execute([$utenteId, $visitaId, $voto, $commento]);
        return ['id' => (int) $this->db->lastInsertId()];
    }
}
