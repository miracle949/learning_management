<?php

class Model {
    protected $db;

    public function __construct(){
        $isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1']);

        if ($isLocal) {
            $host = "localhost"; $user = "root"; $pass = ""; $name = "ilearn_database";
        } else {
            $host = "localhost"; $user = "u284534360_admin"; $pass = "IlearnManagement123@"; $name = "u284534360_ilearn";
        }

        $this->db = new mysqli($host, $user, $pass, $name);

        if ($this->db->connect_error) {
            die("Database connection failed");
        }
    }
}