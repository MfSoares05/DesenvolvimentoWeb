<?php
declare(strict_types=1);

namespace App\Repository;

use App\Domain\Cpf;
use App\Domain\Pessoa;
use PDO;

final class PdoPessoaRepository implements PessoaRepository
{
    private const COLUMNS = 'p.id, p.nome, p.cpf, p.rg, p.nome_genitora';

    public function __construct(private readonly PDO $pdo) {}

    public function todos(): array
    {
        $statement = $this->pdo->query(
            'SELECT ' . self::COLUMNS . ' FROM pessoas p ORDER BY p.nome COLLATE utf8mb4_general_ci, p.id'
        );
        return array_map([$this, 'hydrate'], $statement->fetchAll());
    }

    public function buscar(int $id): ?Pessoa
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pessoas p WHERE p.id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $this->hydrate($row);
    }

    public function buscarPorCpf(string $cpf): ?Pessoa
    {
        $statement = $this->pdo->prepare('SELECT ' . self::COLUMNS . ' FROM pessoas p WHERE p.cpf = :cpf');
        $statement->execute(['cpf' => $cpf]);
        $row = $statement->fetch();
        return $row === false ? null : $this->hydrate($row);
    }

    public function criar(Pessoa $pessoa): Pessoa
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO pessoas (nome, cpf, rg, nome_genitora) VALUES (:nome, :cpf, :rg, :nome_genitora)'
            );
            $statement->execute($this->toParameters($pessoa));
            $pessoaId = (int) $this->pdo->lastInsertId();

            $cliente = $this->pdo->prepare(
                'INSERT INTO clientes (pessoa_id, nome, cpf, rg, nome_genitora, created_at)\n                 VALUES (:pessoa_id, :nome, :cpf, :rg, :nome_genitora, CURRENT_TIMESTAMP)'
            );
            $cliente->execute([
                'pessoa_id' => $pessoaId,
                'nome' => $pessoa->nome(),
                'cpf' => $pessoa->cpf()->digitos(),
                'rg' => $pessoa->rg(),
                'nome_genitora' => $pessoa->nomeGenitora(),
            ]);

            $this->pdo->commit();
            return $pessoa->comId($pessoaId);
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function atualizar(Pessoa $pessoa): bool
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'UPDATE pessoas SET nome = :nome, cpf = :cpf, rg = :rg, nome_genitora = :nome_genitora, atualizado_em = CURRENT_TIMESTAMP WHERE id = :id'
            );
            $statement->execute($this->toParameters($pessoa) + ['id' => $pessoa->id()]);

            if ($statement->rowCount() === 0) {
                $this->pdo->rollBack();
                return false;
            }

            $cliente = $this->pdo->prepare(
                'UPDATE clientes SET nome = :nome, cpf = :cpf, rg = :rg, nome_genitora = :nome_genitora WHERE pessoa_id = :pessoa_id'
            );
            $cliente->execute([
                'nome' => $pessoa->nome(),
                'cpf' => $pessoa->cpf()->digitos(),
                'rg' => $pessoa->rg(),
                'nome_genitora' => $pessoa->nomeGenitora(),
                'pessoa_id' => $pessoa->id(),
            ]);

            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function remover(int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
            $cliente = $this->pdo->prepare('DELETE FROM clientes WHERE pessoa_id = :id');
            $cliente->execute(['id' => $id]);

            $statement = $this->pdo->prepare('DELETE FROM pessoas WHERE id = :id');
            $statement->execute(['id' => $id]);
            $ok = $statement->rowCount() > 0;

            if ($ok) $this->pdo->commit();
            else $this->pdo->rollBack();
            return $ok;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function toParameters(Pessoa $pessoa): array
    {
        return [
            'nome' => $pessoa->nome(),
            'cpf' => $pessoa->cpf()->digitos(),
            'rg' => $pessoa->rg(),
            'nome_genitora' => $pessoa->nomeGenitora(),
        ];
    }

    private function hydrate(array $row): Pessoa
    {
        return new Pessoa(
            (int) $row['id'],
            (string) $row['nome'],
            new Cpf((string) $row['cpf']),
            (string) $row['rg'],
            (string) $row['nome_genitora']
        );
    }
}
