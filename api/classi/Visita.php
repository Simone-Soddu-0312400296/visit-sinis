<?php

class Visita
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function tutte($sito)
    {
        $sql = 'SELECT v.*, s.nome AS sito FROM visita v JOIN sito s ON s.id = v.sito_id';
        $parametri = [];

        if ($sito) {
            $sql .= ' WHERE v.sito_id = ?';
            $parametri[] = $sito;
        }

        $st = $this->db->prepare($sql . ' ORDER BY v.sito_id, v.id');
        $st->execute($parametri);
        return $st->fetchAll();
    }

    public function trova($id)
    {
        $st = $this->db->prepare('SELECT v.*, s.nome AS sito FROM visita v JOIN sito s ON s.id = v.sito_id WHERE v.id = ?');
        $st->execute([$id]);
        $visita = $st->fetch();
        if (!$visita) {
            throw new Exception('Visita non trovata', 404);
        }
        return $visita;
    }
}
