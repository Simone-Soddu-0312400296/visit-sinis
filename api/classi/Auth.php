<?php

class Auth
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function login($email, $password)
    {
        $st = $this->db->prepare('SELECT * FROM utente WHERE email = ?');
        $st->execute([trim($email)]);
        $utente = $st->fetch();

        if (!$utente || !password_verify($password, $utente['password_hash'])) {
            throw new Exception('Email o password errate', 401);
        }

        $_SESSION['utente'] = [
            'id' => (int) $utente['id'],
            'nome' => $utente['nome'],
            'cognome' => $utente['cognome'],
            'email' => $utente['email'],
            'ruolo' => $utente['ruolo'],
        ];
        return $_SESSION['utente'];
    }

    public function registra($dati)
    {
        $nome = trim($dati['nome'] ?? '');
        $cognome = trim($dati['cognome'] ?? '');
        $email = trim($dati['email'] ?? '');
        $password = $dati['password'] ?? '';

        if ($nome === '' || $cognome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Dati non validi', 400);
        }
        if (strlen($password) < 8) {
            throw new Exception('La password deve avere almeno 8 caratteri', 400);
        }

        $st = $this->db->prepare('SELECT id FROM utente WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) {
            throw new Exception('Email già registrata', 409);
        }

        $st = $this->db->prepare('INSERT INTO utente (nome, cognome, email, password_hash) VALUES (?, ?, ?, ?)');
        $st->execute([$nome, $cognome, $email, password_hash($password, PASSWORD_DEFAULT)]);

        return $this->login($email, $password);
    }

    public function logout()
    {
        $_SESSION = [];
        session_destroy();
    }

    public function utente()
    {
        return $_SESSION['utente'] ?? null;
    }

    public function richiedi(...$ruoli)
    {
        $utente = $this->utente();
        if (!$utente) {
            throw new Exception('Devi effettuare l\'accesso', 401);
        }
        if ($ruoli && !in_array($utente['ruolo'], $ruoli)) {
            throw new Exception('Non hai i permessi', 403);
        }
        return $utente;
    }
}
