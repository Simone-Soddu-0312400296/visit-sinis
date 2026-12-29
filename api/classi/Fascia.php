<?php

class Fascia
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function disponibili($visitaId)
    {
        $st = $this->db->prepare(
            'SELECT f.id, f.data, f.ora_inizio, f.capienza,
                    f.capienza - COALESCE(SUM(p.num_persone), 0) AS posti_liberi
             FROM fascia f
             LEFT JOIN prenotazione p ON p.fascia_id = f.id AND p.stato = \'confermata\'
             WHERE f.visita_id = ? AND f.data >= CURDATE()
             GROUP BY f.id
             ORDER BY f.data, f.ora_inizio'
        );
        $st->execute([$visitaId]);
        return $st->fetchAll();
    }

    public function future()
    {
        return $this->db->query(
            'SELECT f.id, f.data, f.ora_inizio, f.capienza, v.titolo AS visita,
                    COALESCE(SUM(p.num_persone), 0) AS prenotati
             FROM fascia f
             JOIN visita v ON v.id = f.visita_id
             LEFT JOIN prenotazione p ON p.fascia_id = f.id AND p.stato = \'confermata\'
             WHERE f.data BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY
             GROUP BY f.id
             ORDER BY f.data, f.ora_inizio, v.id'
        )->fetchAll();
    }

    public function crea($dati)
    {
        $capienza = (int) ($dati['capienza'] ?? 0);
        if (empty($dati['visita_id']) || empty($dati['data']) || empty($dati['ora_inizio']) || $capienza < 1) {
            throw new Exception('Compila tutti i campi', 400);
        }
        if ($dati['data'] < date('Y-m-d')) {
            throw new Exception('La data è già passata', 400);
        }

        $st = $this->db->prepare('INSERT INTO fascia (visita_id, data, ora_inizio, capienza) VALUES (?, ?, ?, ?)');
        $st->execute([$dati['visita_id'], $dati['data'], $dati['ora_inizio'], $capienza]);
        return ['id' => (int) $this->db->lastInsertId()];
    }

    public function elimina($id)
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM prenotazione WHERE fascia_id = ?');
        $st->execute([$id]);
        if ($st->fetchColumn() > 0) {
            throw new Exception('Ci sono prenotazioni su questa fascia', 409);
        }

        $st = $this->db->prepare('DELETE FROM fascia WHERE id = ?');
        $st->execute([$id]);
    }
}
