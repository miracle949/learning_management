<?php

class Model {
    protected $db;
    private static $connection = null;

    public function __construct() {
        if (self::$connection === null) {
            $isLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1']);

            if ($isLocal) {
                $host = "localhost"; $user = "root"; $pass = ""; $name = "ilearn_database";
            } else {
                $host = "localhost"; $user = "u284534360_admin"; $pass = "IlearnManagement123@"; $name = "u284534360_ilearn";
            }

            mysqli_report(MYSQLI_REPORT_OFF); // avoid uncaught exceptions
            self::$connection = new mysqli($host, $user, $pass, $name);

            if (self::$connection->connect_error) {
                error_log("DB connection failed: " . self::$connection->connect_error);
                die("Database connection failed. Please try again in a moment.");
            }

            self::$connection->set_charset("utf8mb4");
        }

        $this->db = self::$connection;
    }
}