<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Entidade de domínio: não conhece HTTP nem banco de dados.
 */
final class Pessoa
{
    public function __construct(
        private readonly ?int $id,
        private readonly string $nome,
        private readonly Cpf $cpf,
        private readonly string $rg,
        private readonly string $nomeGenitora,
        private readonly string $telefone = '',
        private readonly string $dataNascimento = '',
        private readonly string $plano = 'Mensal',
        private readonly string $objetivo = '',
        private readonly string $status = 'Ativo',
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function nome(): string
    {
        return $this->nome;
    }

    public function cpf(): Cpf
    {
        return $this->cpf;
    }

    public function rg(): string
    {
        return $this->rg;
    }

    public function nomeGenitora(): string { return $this->nomeGenitora; }
    public function telefone(): string { return $this->telefone; }
    public function dataNascimento(): string { return $this->dataNascimento; }
    public function plano(): string { return $this->plano; }
    public function objetivo(): string { return $this->objetivo; }
    public function status(): string { return $this->status; }

    /**
     * Devolve uma cópia com o identificador atribuído pela persistência.
     * Mantém a entidade imutável, sem expor setter.
     */
    public function comId(int $id): self
    {
        return new self($id, $this->nome, $this->cpf, $this->rg, $this->nomeGenitora, $this->telefone, $this->dataNascimento, $this->plano, $this->objetivo, $this->status);
    }
}
