<?php

class Model
{
    protected $db;

    public function __construct()
    {
        $this->db = new mysqli(
            "localhost",
            "u284534360_admin",     // the real user
            "IlearnManagement123@",
            "u284534360_ilearn"     // the database
        );

        if ($this->db->connect_error) {
            die("Database connection failed");
        }
    }

}
