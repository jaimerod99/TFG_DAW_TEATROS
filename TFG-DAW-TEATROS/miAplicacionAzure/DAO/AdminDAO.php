<?php
// app/DAO/AdminDAO.php
declare(strict_types=1);

require_once __DIR__ . '/../models/Admin.php';

final class AdminDAO {
  private PDO $pdo;

  public function __construct(PDO $pdo) { $this->pdo = $pdo; }

  public function buscarPorEmail(string $email): ?array {
    // ✅ SQL Server: TOP 1 (en vez de LIMIT 1)
    $sql = "SELECT TOP (1) * FROM dbo.admins WHERE Email = ?";
    $st = $this->pdo->prepare($sql);
    $st->execute([$email]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
  }

  public function insertar(Admin $a): bool {
    $sql = "INSERT INTO dbo.admins (Nombre, Email, PasswordHash) VALUES (?, ?, ?)";
    $st = $this->pdo->prepare($sql);

    $ok = $st->execute([
      $a->getNombre(),
      $a->getEmail(),
      $a->getPasswordHash()
    ]);

    if ($ok) {
      // ✅ Con SQL Server + PDO sqlsrv, lastInsertId suele funcionar con IDENTITY
      $a->setIdAdmin((int)$this->pdo->lastInsertId());
    }

    return $ok;
  }

  public function actualizarUltimoLogin(int $idAdmin): void {
    // ✅ SQL Server: SYSUTCDATETIME() (en vez de NOW())
    $sql = "UPDATE dbo.admins SET ultimo_login = SYSUTCDATETIME() WHERE idAdmin = ?";
    $st = $this->pdo->prepare($sql);
    $st->execute([$idAdmin]);
  }
}