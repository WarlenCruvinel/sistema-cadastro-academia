<?php

declare(strict_types=1);

use App\Config\Config;
use App\Database\Connection;

require dirname(__DIR__) . '/src/autoload.php';

$dbPath = Config::dbPath();
$dbDir = dirname($dbPath);

if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
    fwrite(STDERR, sprintf("[init-db] Não foi possível criar o diretório: %s%s", $dbDir, PHP_EOL));
    exit(1);
}

$schema = file_get_contents(dirname(__DIR__) . '/database/schema.sql');

if ($schema === false) {
    fwrite(STDERR, "[init-db] Arquivo database/schema.sql não encontrado." . PHP_EOL);
    exit(1);
}

$pdo = Connection::create($dbPath);
$pdo->exec($schema);
// Atualiza bancos já existentes sem apagar os cadastros anteriores.
$colunas = array_column($pdo->query('PRAGMA table_info(pessoas)')->fetchAll(\PDO::FETCH_ASSOC), 'name');
$migracoes = [
    'telefone' => "TEXT NOT NULL DEFAULT ''",
    'data_nascimento' => "TEXT NOT NULL DEFAULT ''",
    'plano' => "TEXT NOT NULL DEFAULT 'Mensal'",
    'objetivo' => "TEXT NOT NULL DEFAULT ''",
    'status' => "TEXT NOT NULL DEFAULT 'Ativo'",
];
foreach ($migracoes as $coluna => $definicao) {
    if (!in_array($coluna, $colunas, true)) {
        $pdo->exec("ALTER TABLE pessoas ADD COLUMN {$coluna} {$definicao}");
    }
}

fwrite(STDOUT, sprintf("[init-db] Banco pronto em %s%s", $dbPath, PHP_EOL));
