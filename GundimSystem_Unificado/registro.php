<?php
// registro.php
session_start();
require_once 'db.php';
if (isset($_SESSION['user_id'])) { header("Location: dashboard.php"); exit; }

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $senha2 = $_POST['senha2'] ?? '';

    if ($nome==='' || $email==='' || $senha==='' ) {
        $message = 'Preencha todos os campos.';
    } elseif ($senha !== $senha2) {
        $message = 'Senhas não conferem.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $message = 'E-mail já cadastrado.';
        } else {
            $hash = password_hash($senha, PASSWORD_DEFAULT);
            $ins = $conn->prepare("INSERT INTO usuarios (nome,email,senha,created_at) VALUES (?,?,?,NOW())");
            $ins->bind_param('sss', $nome, $email, $hash);
            if ($ins->execute()) {
                $_SESSION['user_id'] = $ins->insert_id;
                $_SESSION['user_name'] = $nome;
                header("Location: dashboard.php");
                exit;
            } else {
                $message = 'Erro ao criar conta.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Registrar — Locadora</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:linear-gradient(180deg,#050914,#071026);color:#fff;font-family:Inter,system-ui,Arial;display:flex;align-items:center;justify-content:center;height:100vh;margin:0}
.card{width:100%;max-width:520px;padding:28px;border-radius:12px;background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01))}
.input{background:transparent;border:1px solid rgba(255,255,255,0.04);color:#fff;border-radius:8px;padding:10px 12px}
.btn-accent{background:linear-gradient(90deg,#6ee7b7,#3dd9a0);color:#012018;border:none}
.small{color:#b9c5cf}
.message{background:rgba(255,0,0,0.06);color:#ffb5b5;padding:10px;border-radius:8px}
a.link{color:#6ee7b7}
</style>
</head>
<body>
<div class="card">
  <h3 style="margin:0 0 6px">Criar conta</h3>
  <p class="small">Cadastre-se para acessar o painel.</p>

  <?php if($message): ?><div class="message mb-3"><?=htmlspecialchars($message)?></div><?php endif; ?>

  <form method="post" class="d-flex flex-column gap-2">
    <input class="input" name="nome" placeholder="Nome completo" required>
    <input class="input" name="email" type="email" placeholder="E-mail" required>
    <input class="input" name="senha" type="password" placeholder="Senha" required>
    <input class="input" name="senha2" type="password" placeholder="Repita a senha" required>
    <div class="d-flex justify-content-between align-items-center mt-2">
      <button class="btn btn-accent">Registrar</button>
      <a class="link" href="index.php">Já tem conta? Entrar</a>
    </div>
  </form>
</div>
</body>
</html>
