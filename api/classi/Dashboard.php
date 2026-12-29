<?php

class Dashboard
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function dati()
    {
        $totali = $this->db->query(
            'SELECT COUNT(*) AS prenotazioni, COALESCE(SUM(p.ingressi), 0) AS visitatori
             FROM prenotazione p JOIN fascia f ON f.id = p.fascia_id
             WHERE p.stato = \'confermata\' AND f.data <= CURDATE()'
        )->fetch();

        $riempimento = $this->db->query(
            'SELECT ROUND(AVG(x.occupati / x.capienza) * 100) FROM (
                SELECT f.capienza, COALESCE(SUM(p.num_persone), 0) AS occupati
                FROM fascia f
                LEFT JOIN prenotazione p ON p.fascia_id = f.id AND p.stato = \'confermata\'
                WHERE f.data <= CURDATE()
                GROUP BY f.id
             ) x'
        )->fetchColumn();

        $voto = $this->db->query('SELECT ROUND(AVG(voto), 1) FROM feedback')->fetchColumn();

        $perSito = $this->db->query(
            'SELECT s.nome AS sito, COALESCE(SUM(p.ingressi), 0) AS visitatori
             FROM sito s
             LEFT JOIN visita v ON v.sito_id = s.id
             LEFT JOIN fascia f ON f.visita_id = v.id AND f.data <= CURDATE()
             LEFT JOIN prenotazione p ON p.fascia_id = f.id AND p.stato = \'confermata\'
             GROUP BY s.id
             ORDER BY visitatori DESC'
        )->fetchAll();

        $ultimiFeedback = $this->db->query(
            'SELECT fb.voto, fb.commento, fb.creato_il, v.titolo, u.nome
             FROM feedback fb
             JOIN visita v ON v.id = fb.visita_id
             JOIN utente u ON u.id = fb.utente_id
             ORDER BY fb.creato_il DESC
             LIMIT 5'
        )->fetchAll();

        return [
            'prenotazioni' => (int) $totali['prenotazioni'],
            'visitatori' => (int) $totali['visitatori'],
            'riempimento' => (int) $riempimento,
            'voto_medio' => (float) $voto,
            'per_sito' => $perSito,
            'ultimi_feedback' => $ultimiFeedback,
        ];
    }
}
