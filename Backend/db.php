

<?php

class Db
{
    private static ?PDO $connection = null;

    public static function connect(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        self::$connection = new PDO(
            "mysql:host=127.0.0.1;dbname=velocity;charset=utf8mb4",
            "velocity_user",
            //velocityisbestrev
            getenv("VELOCITY_DB_PASSWORD") ?: "",
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );

        return self::$connection;
    }
}

if (isset($_SERVER["SCRIPT_FILENAME"]) &&
    realpath($_SERVER["SCRIPT_FILENAME"]) === __FILE__) {

    try {
        $db = Db::connect();

        echo "Database connected successfully!\n";

    } catch (Throwable $e) {
        fwrite(STDERR, "Database connection failed..\n");
        exit(1);
    }
}
