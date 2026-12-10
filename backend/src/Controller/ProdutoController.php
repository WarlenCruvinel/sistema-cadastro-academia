<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\HttpException;
use App\Exception\ValidationException;
use App\Http\Request;
use App\Http\Response;
use PDO;
use PDOException;

final class ProdutoController
{
    public function __construct(private readonly PDO $pdo) {}

    public function index(): Response
    {
        $rows = $this->pdo->query('SELECT id, sku, nome, descricao, categoria, preco_centavos, estoque, status, criado_em, atualizado_em FROM produtos ORDER BY nome COLLATE NOCASE, id')->fetchAll();
        return Response::json(['data' => array_map([$this, 'apresentar'], $rows), 'meta' => ['total' => count($rows)]]);
    }

    public function show(int $id): Response
    {
        return Response::json(['data' => $this->buscar($id)]);
    }

    public function store(Request $request): Response
    {
        $dados = $this->validar($request->json());
        try {
            $stmt = $this->pdo->prepare('INSERT INTO produtos (sku,nome,descricao,categoria,preco_centavos,estoque,status) VALUES (:sku,:nome,:descricao,:categoria,:preco,:estoque,:status)');
            $stmt->execute($dados);
        } catch (PDOException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique')) {
                throw new ValidationException(['sku' => 'Este SKU já está cadastrado.']);
            }
            throw $e;
        }
        $produto = $this->buscar((int) $this->pdo->lastInsertId());
        return Response::json(['data' => $produto], 201, ['Location' => '/produtos/' . $produto['id']]);
    }

    public function update(Request $request, int $id): Response
    {
        $this->buscar($id);
        $dados = $this->validar($request->json());
        try {
            $stmt = $this->pdo->prepare("UPDATE produtos SET sku=:sku,nome=:nome,descricao=:descricao,categoria=:categoria,preco_centavos=:preco,estoque=:estoque,status=:status,atualizado_em=strftime('%Y-%m-%dT%H:%M:%SZ','now') WHERE id=:id");
            $stmt->execute($dados + ['id' => $id]);
        } catch (PDOException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique')) {
                throw new ValidationException(['sku' => 'Este SKU já está cadastrado.']);
            }
            throw $e;
        }
        return Response::json(['data' => $this->buscar($id)]);
    }

    public function destroy(int $id): Response
    {
        $stmt = $this->pdo->prepare('DELETE FROM produtos WHERE id=:id');
        $stmt->execute(['id' => $id]);
        if (!$stmt->rowCount()) throw new HttpException(404, 'not_found', 'Produto não encontrado.');
        return Response::noContent();
    }

    private function buscar(int $id): array
    {
        $stmt = $this->pdo->prepare('SELECT id,sku,nome,descricao,categoria,preco_centavos,estoque,status,criado_em,atualizado_em FROM produtos WHERE id=:id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!$row) throw new HttpException(404, 'not_found', 'Produto não encontrado.');
        return $this->apresentar($row);
    }

    private function validar(array $entrada): array
    {
        $erros = [];
        $sku = strtoupper(trim((string)($entrada['sku'] ?? '')));
        $nome = trim((string)($entrada['nome'] ?? ''));
        $descricao = trim((string)($entrada['descricao'] ?? ''));
        $categoria = trim((string)($entrada['categoria'] ?? 'Geral'));
        $preco = $entrada['preco'] ?? null;
        $estoque = filter_var($entrada['estoque'] ?? null, FILTER_VALIDATE_INT);
        $status = (string)($entrada['status'] ?? 'ativo');

        if ($sku === '' || strlen($sku) > 40 || !preg_match('/^[A-Z0-9._-]+$/', $sku)) $erros['sku'] = 'Informe um SKU válido (letras, números, ponto, hífen ou sublinhado).';
        if (strlen($nome) < 2 || strlen($nome) > 150) $erros['nome'] = 'O nome deve ter entre 2 e 150 caracteres.';
        if (strlen($descricao) > 1000) $erros['descricao'] = 'A descrição deve ter no máximo 1000 caracteres.';
        if ($categoria === '' || strlen($categoria) > 80) $erros['categoria'] = 'Informe uma categoria de até 80 caracteres.';
        if (!is_numeric($preco) || !is_finite((float)$preco) || (float)$preco < 0 || (float)$preco > 99999999) $erros['preco'] = 'Informe um preço válido e não negativo.';
        if ($estoque === false || $estoque < 0 || $estoque > 100000000) $erros['estoque'] = 'O estoque deve ser um número inteiro não negativo.';
        if (!in_array($status, ['ativo','inativo'], true)) $erros['status'] = 'Status inválido.';
        if ($erros) throw new ValidationException($erros);

        return ['sku'=>$sku,'nome'=>$nome,'descricao'=>$descricao,'categoria'=>$categoria,'preco'=>(int)round((float)$preco*100),'estoque'=>$estoque,'status'=>$status];
    }

    private function apresentar(array $row): array
    {
        $row['id'] = (int)$row['id'];
        $row['preco_centavos'] = (int)$row['preco_centavos'];
        $row['preco'] = $row['preco_centavos'] / 100;
        $row['estoque'] = (int)$row['estoque'];
        return $row;
    }
}
