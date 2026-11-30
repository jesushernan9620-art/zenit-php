<?php
declare(strict_types=1);

/** Almacena sesiones en MySQL para que sobrevivan reinicios del contenedor. */
final class PdoSessionHandler implements SessionHandlerInterface
{
    public function __construct(private readonly PDO $pdo, private readonly int $lifetime)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $st = $this->pdo->prepare('SELECT datos FROM sesiones WHERE id = :id AND expira > :ahora');
        $st->execute([':id' => $id, ':ahora' => time()]);
        $datos = $st->fetchColumn();
        return $datos === false ? '' : (string) $datos;
    }

    public function write(string $id, string $data): bool
    {
        $st = $this->pdo->prepare(
            'INSERT INTO sesiones (id, datos, expira) VALUES (:id, :datos, :expira)
             ON DUPLICATE KEY UPDATE datos = VALUES(datos), expira = VALUES(expira)'
        );
        return $st->execute([
            ':id' => $id,
            ':datos' => $data,
            ':expira' => time() + $this->lifetime,
        ]);
    }

    public function destroy(string $id): bool
    {
        $st = $this->pdo->prepare('DELETE FROM sesiones WHERE id = :id');
        return $st->execute([':id' => $id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $st = $this->pdo->prepare('DELETE FROM sesiones WHERE expira <= :ahora');
        $st->execute([':ahora' => time()]);
        return $st->rowCount();
    }
}
