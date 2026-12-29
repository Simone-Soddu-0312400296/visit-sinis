<?php

class Reperto
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function cerca($sito, $epoca)
    {
        $sql = 'SELECT r.*, s.nome AS sito FROM reperto r JOIN sito s ON s.id = r.sito_id WHERE 1 = 1';
        $parametri = [];

        if ($sito) {
            $sql .= ' AND r.sito_id = ?';
            $parametri[] = $sito;
        }
        if ($epoca) {
            $sql .= ' AND r.epoca = ?';
            $parametri[] = $epoca;
        }

        $st = $this->db->prepare($sql . ' ORDER BY r.sito_id, r.nome');
        $st->execute($parametri);
        return $st->fetchAll();
    }

    public function crea($dati)
    {
        $this->controlla($dati);

        $st = $this->db->prepare('INSERT INTO reperto (sito_id, nome, epoca, materiale, descrizione, immagine) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$dati['sito_id'], trim($dati['nome']), $dati['epoca'], trim($dati['materiale'] ?? ''), trim($dati['descrizione'] ?? ''), trim($dati['immagine'] ?? '')]);
        return ['id' => (int) $this->db->lastInsertId()];
    }

    public function modifica($id, $dati)
    {
        $this->controlla($dati);

        $st = $this->db->prepare('UPDATE reperto SET sito_id = ?, nome = ?, epoca = ?, materiale = ?, descrizione = ?, immagine = ? WHERE id = ?');
        $st->execute([$dati['sito_id'], trim($dati['nome']), $dati['epoca'], trim($dati['materiale'] ?? ''), trim($dati['descrizione'] ?? ''), trim($dati['immagine'] ?? ''), $id]);
        if ($st->rowCount() === 0 && !$this->esiste($id)) {
            throw new Exception('Reperto non trovato', 404);
        }
    }

    public function elimina($id)
    {
        $st = $this->db->prepare('DELETE FROM reperto WHERE id = ?');
        $st->execute([$id]);
        if ($st->rowCount() === 0) {
            throw new Exception('Reperto non trovato', 404);
        }
    }

    public function caricaImmagine($file)
    {
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Caricamento non riuscito', 400);
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception('L\'immagine non può superare i 2 MB', 400);
        }

        $tipi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        // Controlla il contenuto del file e non solo l'estensione
        $info = getimagesize($file['tmp_name']);
        if (!$info || !isset($tipi[$info['mime']])) {
            throw new Exception('Sono ammesse solo immagini JPG, PNG o WebP', 400);
        }

        $nome = bin2hex(random_bytes(8)) . '.' . $tipi[$info['mime']];
        if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../../img/reperti/' . $nome)) {
            throw new Exception('Impossibile salvare l\'immagine sul server', 500);
        }
        return $nome;
    }

    private function esiste($id)
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM reperto WHERE id = ?');
        $st->execute([$id]);
        return $st->fetchColumn() > 0;
    }

    private function controlla($dati)
    {
        if (empty($dati['sito_id']) || trim($dati['nome'] ?? '') === '' || empty($dati['epoca'])) {
            throw new Exception('Luogo, nome ed epoca sono obbligatori', 400);
        }
    }
}
