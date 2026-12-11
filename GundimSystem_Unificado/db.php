<?php
// db.php
// Ajuste aqui caso seu MySQL use outro usuário/senha
$DB_HOST = getenv('DB_HOST') ?: 'localhost';
$DB_USER = getenv('DB_USER') ?: 'root';
$DB_PASS = getenv('DB_PASS') ?: '123456';
$DB_NAME = getenv('DB_NAME') ?: 'locadora_db';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS);
if ($conn->connect_error) {
    die("Erro ao conectar ao banco: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// cria DB se não existir
$conn->query("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;");
$conn->select_db($DB_NAME);

// Padroniza a collation do banco para evitar "Illegal mix of collations"
// em instalações existentes que vieram do MySQL 8 com utf8mb4_0900_ai_ci.
$conn->query("ALTER DATABASE `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");

// cria tabelas se não existirem (estrutura suportada pelo sistema)
$conn->query("
CREATE TABLE IF NOT EXISTS usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pessoa_id INT UNSIGNED NULL,
  nome VARCHAR(191),
  email VARCHAR(191) UNIQUE,
  senha VARCHAR(255),
  created_at DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$conn->query("
CREATE TABLE IF NOT EXISTS clientes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(191),
  cpf VARCHAR(20),
  telefone VARCHAR(50),
  email VARCHAR(191),
  rg VARCHAR(20),
  nome_genitora VARCHAR(120),
  observacao TEXT,
  created_at DATETIME DEFAULT NOW()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$conn->query("
CREATE TABLE IF NOT EXISTS equipamentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(191),
  descricao TEXT,
  quantidade INT DEFAULT 1,
  disponivel TINYINT(1) DEFAULT 1,
  valor_diaria DECIMAL(10,2) DEFAULT 0,
  created_at DATETIME DEFAULT NOW()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$conn->query("
CREATE TABLE IF NOT EXISTS locacoes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  cliente_id INT,
  data_inicio DATE,
  data_fim DATE,
  data_devolucao DATETIME NULL,
  endereco VARCHAR(255),
  total DECIMAL(10,2),
  status ENUM('ativa','concluida','cancelada') DEFAULT 'ativa',
  created_at DATETIME DEFAULT NOW(),
  FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

$conn->query("
CREATE TABLE IF NOT EXISTS locacao_itens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  locacao_id INT,
  equipamento_id INT,
  quantidade INT DEFAULT 1,
  valor_unitario DECIMAL(10,2),
  subtotal DECIMAL(10,2),
  FOREIGN KEY (locacao_id) REFERENCES locacoes(id) ON DELETE CASCADE,
  FOREIGN KEY (equipamento_id) REFERENCES equipamentos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");


$conn->query("
CREATE TABLE IF NOT EXISTS pessoas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(120) NOT NULL,
  cpf VARCHAR(11) NOT NULL UNIQUE,
  rg VARCHAR(20) NOT NULL,
  nome_genitora VARCHAR(120) NOT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
");


// Compatibilidade com bancos já existentes: adiciona os campos do cadastro unificado.
$colunasClientes = [];
$cols = $conn->query("SHOW COLUMNS FROM clientes");
while ($col = $cols->fetch_assoc()) $colunasClientes[$col['Field']] = true;
if (!isset($colunasClientes['pessoa_id'])) {
    $conn->query("ALTER TABLE clientes ADD COLUMN pessoa_id INT UNSIGNED NULL AFTER id");
}
if (!isset($colunasClientes['rg'])) {
    $conn->query("ALTER TABLE clientes ADD COLUMN rg VARCHAR(20) NULL AFTER email");
}
if (!isset($colunasClientes['nome_genitora'])) {
    $conn->query("ALTER TABLE clientes ADD COLUMN nome_genitora VARCHAR(120) NULL AFTER rg");
}
try {
    $conn->query("CREATE INDEX idx_clientes_pessoa_id ON clientes (pessoa_id)");
} catch (Throwable $e) {
    // Índice já existente.
}

// Bancos antigos podem ter tabelas com collations diferentes. Converte
// clientes e pessoas para a mesma collation para que os JOINs por CPF
// funcionem normalmente.
$conn->query("ALTER TABLE clientes CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
$conn->query("ALTER TABLE pessoas CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");

// cria usuário admin inicial se não existir (senha: admin123 — você pode excluir ou alterar)
$res = $conn->query("SELECT COUNT(*) as c FROM usuarios");
$row = $res->fetch_assoc();
if (intval($row['c']) === 0) {
    $nome = 'Admin';
    $email = 'admin@local.test';
    $senha = password_hash('admin123', PASSWORD_DEFAULT); // senha inicial: admin123
    $stmt = $conn->prepare("INSERT INTO usuarios (nome,email,senha,created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param('sss', $nome, $email, $senha);
    $stmt->execute();
}
?>
