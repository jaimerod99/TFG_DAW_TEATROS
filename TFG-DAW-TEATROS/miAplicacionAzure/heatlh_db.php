<?php
// health_db.php (temporal)
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h3>Diagnóstico Azure SQL</h3>";

echo "<b>PHP:</b> " . PHP_VERSION . "<br>";
echo "<b>PDO drivers:</b> " . implode(", ", PDO::getAvailableDrivers()) . "<br><br>";

$host = getenv('DB_HOST');
$db   = getenv('DB_NAME');
$user = getenv('DB_USER');
$pass = getenv('DB_PASS');

echo "<b>DB_HOST:</b> " . htmlspecialchars($host ?: "(vacío)") . "<br>";
echo "<b>DB_NAME:</b> " . htmlspecialchars($db ?: "(vacío)") . "<br>";
echo "<b>DB_USER:</b> " . htmlspecialchars($user ?: "(vacío)") . "<br>";
echo "<b>DB_PASS:</b> " . ($pass ? "set (oculto)" : "(vacío)") . "<br><br>";

try {
    if (in_array('sqlsrv', PDO::getAvailableDrivers(), true)) {
        echo "Intento con <b>pdo_sqlsrv</b>...<br>";
        $pdo = new PDO("sqlsrv:Server=tcp:$host,1433;Database=$db", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $c = $pdo->query("SELECT COUNT(*) AS c FROM dbo.teatros")->fetch(PDO::FETCH_ASSOC);
        echo "<b>OK sqlsrv</b> - teatros=" . $c["c"];
        exit;
    }

    if (in_array('odbc', PDO::getAvailableDrivers(), true)) {
        echo "Intento con <b>PDO_ODBC</b>...<br>";
        $dsn = "odbc:Driver={ODBC Driver 18 for SQL Server};Server=tcp:$host,1433;Database=$db;Encrypt=yes;TrustServerCertificate=no;";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $c = $pdo->query("SELECT COUNT(*) AS c FROM dbo.teatros")->fetch(PDO::FETCH_ASSOC);
        echo "<b>OK odbc</b> - teatros=" . $c["c"];
        exit;
    }

    echo "<b>ERROR:</b> no hay drivers sqlsrv ni odbc en este App Service.";
} catch (Throwable $e) {
    echo "<b>EXCEPCIÓN:</b> " . htmlspecialchars($e->getMessage());
}