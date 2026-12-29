<?php

class Sito
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function tutti()
    {
        return $this->db->query('SELECT * FROM sito ORDER BY id')->fetchAll();
    }
}
