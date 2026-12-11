<?php
declare(strict_types=1);

require_once 'db.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$mensagem = '';
$tipoMensagem = 'success';

function limparCpf(string $cpf): string {
    return preg_replace('/\D+/', '', $cpf) ?? '';
}

function validarCpfLocal(string $cpf): bool {
    $cpf = limparCpf($cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) return false;
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) $soma += (int)$cpf[$i] * (($t + 1) - $i);
        $digito = ((10 * $soma) % 11) % 10;
        if ((int)$cpf[$t] !== $digito) return false;
    }
    return true;
}

function pessoaPorCliente(mysqli $conn, int $clienteId): ?array {
    $stmt = $conn->prepare('SELECT c.id, c.pessoa_id, c.nome, c.cpf, c.telefone, c.email, c.rg, c.nome_genitora, c.created_at, p.id AS api_pessoa_id FROM clientes c LEFT JOIN pessoas p ON p.id = c.pessoa_id WHERE c.id = ? LIMIT 1');
    $stmt->bind_param('i', $clienteId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $nome = trim((string)($_POST['nome'] ?? ''));
    $cpfFormatado = trim((string)($_POST['cpf'] ?? ''));
    $cpf = limparCpf($cpfFormatado);
    $telefone = trim((string)($_POST['telefone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $rg = trim((string)($_POST['rg'] ?? ''));
    $nomeGenitora = preg_replace('/\s+/u', ' ', trim((string)($_POST['nome_genitora'] ?? ''))) ?? '';

    try {
        if ($action === 'delete') {
            $cliente = pessoaPorCliente($conn, $id);
            if (!$cliente) throw new RuntimeException('Cliente não encontrado.');

            $conn->begin_transaction();
            $delCliente = $conn->prepare('DELETE FROM clientes WHERE id = ?');
            $delCliente->bind_param('i', $id);
            $delCliente->execute();

            if (!empty($cliente['pessoa_id'])) {
                $delPessoa = $conn->prepare('DELETE FROM pessoas WHERE id = ?');
                $pessoaId = (int)$cliente['pessoa_id'];
                $delPessoa->bind_param('i', $pessoaId);
                $delPessoa->execute();
            }
            $conn->commit();
            $mensagem = 'Cliente excluído com sucesso.';
        } elseif ($action === 'add' || $action === 'edit') {
            if ($nome === '' || mb_strlen($nome) < 3 || mb_strlen($nome) > 120) throw new RuntimeException('O nome deve ter entre 3 e 120 caracteres.');
            if (!validarCpfLocal($cpf)) throw new RuntimeException('O CPF informado é inválido.');
            if ($rg === '' || mb_strlen($rg) < 4 || mb_strlen($rg) > 20 || preg_match('#^[A-Za-z0-9./\- ]+$#', $rg) !== 1) throw new RuntimeException('O RG deve ter entre 4 e 20 caracteres válidos.');
            if ($nomeGenitora === '' || mb_strlen($nomeGenitora) < 3 || mb_strlen($nomeGenitora) > 120) throw new RuntimeException('O nome da genitora deve ter entre 3 e 120 caracteres.');
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('O e-mail informado é inválido.');

            $conn->begin_transaction();

            if ($action === 'add') {
                // A API pode já ter uma pessoa com este CPF. Nesse caso, não
                // bloqueamos o cadastro do cliente: reaproveitamos a pessoa
                // existente e criamos/vinculamos o registro de clientes.
                $check = $conn->prepare('SELECT id, nome, cpf, rg, nome_genitora FROM pessoas WHERE cpf = ? LIMIT 1');
                $check->bind_param('s', $cpf);
                $check->execute();
                $pessoaExistente = $check->get_result()->fetch_assoc();

                if ($pessoaExistente) {
                    $pessoaId = (int)$pessoaExistente['id'];
                    $clienteExistente = $conn->prepare('SELECT id FROM clientes WHERE pessoa_id = ? OR cpf = ? LIMIT 1');
                    $clienteExistente->bind_param('is', $pessoaId, $cpf);
                    $clienteExistente->execute();
                    $clienteRow = $clienteExistente->get_result()->fetch_assoc();

                    if ($clienteRow) {
                        throw new RuntimeException('Este CPF já possui um cliente cadastrado. Consulte a lista de clientes para editar o cadastro.');
                    }

                    $cliente = $conn->prepare('INSERT INTO clientes (pessoa_id, nome, cpf, telefone, email, rg, nome_genitora, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
                    $cliente->bind_param('issssss', $pessoaId, $nome, $cpf, $telefone, $email, $rg, $nomeGenitora);
                    $cliente->execute();
                    $mensagem = 'Pessoa existente na API vinculada como cliente com sucesso.';
                } else {
                    $pessoa = $conn->prepare('INSERT INTO pessoas (nome, cpf, rg, nome_genitora) VALUES (?, ?, ?, ?)');
                    $pessoa->bind_param('ssss', $nome, $cpf, $rg, $nomeGenitora);
                    $pessoa->execute();
                    $pessoaId = $conn->insert_id;

                    $cliente = $conn->prepare('INSERT INTO clientes (pessoa_id, nome, cpf, telefone, email, rg, nome_genitora, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
                    $cliente->bind_param('issssss', $pessoaId, $nome, $cpf, $telefone, $email, $rg, $nomeGenitora);
                    $cliente->execute();
                    $mensagem = 'Cliente cadastrado com sucesso e integrado à API.';
                }
            } else {
                $atual = pessoaPorCliente($conn, $id);
                if (!$atual) throw new RuntimeException('Cliente não encontrado.');

                $check = $conn->prepare('SELECT id FROM pessoas WHERE cpf = ? AND id <> ? LIMIT 1');
                $apiPessoaId = (int)($atual['pessoa_id'] ?? 0);
                $check->bind_param('si', $cpf, $apiPessoaId);
                $check->execute();
                if ($check->get_result()->fetch_assoc()) throw new RuntimeException('Já existe uma pessoa cadastrada com este CPF.');

                if ($apiPessoaId > 0) {
                    $pessoa = $conn->prepare('UPDATE pessoas SET nome=?, cpf=?, rg=?, nome_genitora=?, atualizado_em=CURRENT_TIMESTAMP WHERE id=?');
                    $pessoa->bind_param('ssssi', $nome, $cpf, $rg, $nomeGenitora, $apiPessoaId);
                    $pessoa->execute();
                } else {
                    $pessoa = $conn->prepare('INSERT INTO pessoas (nome, cpf, rg, nome_genitora) VALUES (?, ?, ?, ?)');
                    $pessoa->bind_param('ssss', $nome, $cpf, $rg, $nomeGenitora);
                    $pessoa->execute();
                    $apiPessoaId = $conn->insert_id;
                }

                $cliente = $conn->prepare('UPDATE clientes SET pessoa_id=?, nome=?, cpf=?, telefone=?, email=?, rg=?, nome_genitora=? WHERE id=?');
                $cliente->bind_param('issssssi', $apiPessoaId, $nome, $cpf, $telefone, $email, $rg, $nomeGenitora, $id);
                $cliente->execute();
                $mensagem = 'Cliente atualizado com sucesso e sincronizado com a API.';
            }

            $conn->commit();
        } else {
            throw new RuntimeException('Ação inválida.');
        }
    } catch (Throwable $e) {
        if ($conn->errno === 0) {
            // sem operação ativa; não faz nada
        }
        try { $conn->rollback(); } catch (Throwable $ignored) {}
        $mensagem = $e->getMessage();
        $tipoMensagem = 'danger';
    }
}

// Reconciliacao automatica: TODAS as pessoas existentes na API entram na
// aba Clientes/API. O COLLATE explícito evita o erro de mistura de collations
// quando o banco antigo foi criado com utf8mb4_0900_ai_ci.
$conn->query("UPDATE clientes c
              INNER JOIN pessoas p ON CONVERT(p.cpf USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(c.cpf USING utf8mb4) COLLATE utf8mb4_general_ci
              SET c.pessoa_id = p.id, c.nome = p.nome, c.rg = p.rg, c.nome_genitora = p.nome_genitora
              WHERE c.pessoa_id IS NULL");
$conn->query("INSERT INTO clientes (pessoa_id, nome, cpf, rg, nome_genitora, created_at)
              SELECT p.id, p.nome, p.cpf, p.rg, p.nome_genitora, NOW()
              FROM pessoas p
              LEFT JOIN clientes c ON c.pessoa_id = p.id
              WHERE c.id IS NULL");

$busca = trim((string)($_GET['busca'] ?? ''));
if ($busca !== '') {
    $like = '%' . $busca . '%';
    $stmtLista = $conn->prepare('SELECT c.*, p.id AS api_pessoa_id FROM clientes c LEFT JOIN pessoas p ON p.id = c.pessoa_id WHERE c.nome LIKE ? OR c.cpf LIKE ? OR c.rg LIKE ? OR c.nome_genitora LIKE ? ORDER BY c.created_at DESC, c.id DESC');
    $stmtLista->bind_param('ssss', $like, $like, $like, $like);
    $stmtLista->execute();
    $clientes = $stmtLista->get_result();
} else {
    $clientes = $conn->query('SELECT c.*, p.id AS api_pessoa_id FROM clientes c LEFT JOIN pessoas p ON p.id = c.pessoa_id ORDER BY c.created_at DESC, c.id DESC');
}

// A aba API mostra diretamente TODOS os registros da tabela usada pelo endpoint
// /api/pessoas, inclusive aqueles que acabaram de ser sincronizados.
if ($busca !== '') {
    $apiLike = '%' . $busca . '%';
    $stmtApi = $conn->prepare('SELECT p.*, c.id AS cliente_id, c.telefone, c.email FROM pessoas p LEFT JOIN clientes c ON c.pessoa_id = p.id WHERE p.nome LIKE ? OR p.cpf LIKE ? OR p.rg LIKE ? OR p.nome_genitora LIKE ? ORDER BY p.id DESC');
    $stmtApi->bind_param('ssss', $apiLike, $apiLike, $apiLike, $apiLike);
    $stmtApi->execute();
    $pessoasApi = $stmtApi->get_result();
} else {
    $pessoasApi = $conn->query('SELECT p.*, c.id AS cliente_id, c.telefone, c.email FROM pessoas p LEFT JOIN clientes c ON c.pessoa_id = p.id ORDER BY p.id DESC');
}

include 'header.php';
?>

<div class="container-fluid mt-4">
  <?php if ($mensagem !== ''): ?>
    <div class="alert alert-<?= htmlspecialchars($tipoMensagem) ?> alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($mensagem) ?>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
    <div>
      <h2 class="text-white m-0">Clientes</h2>
      <small class="text-muted">Cadastro completo integrado à API REST de Pessoas e ao módulo de Locações.</small>
    </div>
    <button class="btn btn-success" onclick="openForm('add')">
      <i class="fa-solid fa-plus"></i> Novo Cliente
    </button>
  </div>

  <div class="card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <strong class="text-white"><i class="fa-solid fa-link me-2"></i>Cadastro unificado</strong>
        <div class="small">Nome, CPF, RG e genitora seguem as mesmas regras de validação da API. Telefone e e-mail continuam disponíveis para locações.</div>
      </div>
      <span class="badge bg-success-subtle text-success-emphasis">API /api/pessoas integrada</span>
    </div>
  </div>

  <form method="get" class="row g-2 mb-3">
    <div class="col-md-9">
      <input class="form-control bg-dark text-white border-secondary" name="busca" value="<?= htmlspecialchars($busca) ?>" placeholder="Consultar por nome, CPF, RG ou nome da genitora...">
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button class="btn btn-primary flex-fill" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Consultar</button>
      <?php if ($busca !== ''): ?><a class="btn btn-outline-light" href="clientes.php" title="Limpar busca"><i class="fa-solid fa-xmark"></i></a><?php endif; ?>
    </div>
  </form>

  <ul class="nav nav-tabs mb-3" id="clientesTabs" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active" id="clientes-tab" data-bs-toggle="tab" data-bs-target="#clientes-pane" type="button" role="tab">
        <i class="fa-solid fa-users me-1"></i> Clientes
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="api-tab" data-bs-toggle="tab" data-bs-target="#api-pane" type="button" role="tab">
        <i class="fa-solid fa-code me-1"></i> API / Pessoas <span class="badge bg-info text-dark ms-1"><?= (int)$pessoasApi->num_rows ?></span>
      </button>
    </li>
  </ul>

  <div class="tab-content">
    <div class="tab-pane fade show active" id="clientes-pane" role="tabpanel" aria-labelledby="clientes-tab">
  <div class="table-responsive">
    <table class="table table-dark table-hover align-middle">
      <thead>
        <tr>
          <th>#</th>
          <th>Nome</th>
          <th>CPF</th>
          <th>RG</th>
          <th>Telefone</th>
          <th>E-mail</th>
          <th>Genitora</th>
          <th>API</th>
          <th>Cadastrado em</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
      <?php if ($clientes->num_rows > 0): ?>
        <?php while ($c = $clientes->fetch_assoc()): ?>
          <tr>
            <td><?= (int)$c['id'] ?></td>
            <td><?= htmlspecialchars($c['nome'] ?? '') ?></td>
            <td><?= htmlspecialchars($c['cpf'] ?? '') ?></td>
            <td><?= htmlspecialchars($c['rg'] ?? '') ?></td>
            <td><?= htmlspecialchars($c['telefone'] ?? '') ?></td>
            <td><?= htmlspecialchars($c['email'] ?? '') ?></td>
            <td><?= htmlspecialchars($c['nome_genitora'] ?? '') ?></td>
            <td>
              <?php if (!empty($c['api_pessoa_id'])): ?>
                <span class="badge bg-success">Integrado</span>
              <?php else: ?>
                <span class="badge bg-warning text-dark">Não vinculado</span>
              <?php endif; ?>
            </td>
            <td><?= !empty($c['created_at']) ? date('d/m/Y H:i', strtotime($c['created_at'])) : '-' ?></td>
            <td>
              <div class="d-flex gap-1">
                <button class="btn btn-sm btn-primary" onclick='openForm("edit", <?= json_encode($c, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)' title="Editar">
                  <i class="fa fa-pen"></i>
                </button>
                <button class="btn btn-sm btn-danger" onclick='confirmDelete(<?= (int)$c['id'] ?>)' title="Excluir">
                  <i class="fa fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr><td colspan="10" class="text-center text-muted py-4">Nenhum cliente cadastrado.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
    </div>

    <div class="tab-pane fade" id="api-pane" role="tabpanel" aria-labelledby="api-tab">
      <div class="card border-info">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
              <h5 class="text-white mb-1"><i class="fa-solid fa-database me-2"></i>Pessoas cadastradas na API</h5>
              <small class="text-muted">Esta lista vem diretamente da mesma tabela usada pelo endpoint <code>/api/pessoas</code>. Todos os registros aparecem aqui.</small>
            </div>
            <span class="badge bg-info text-dark">Total: <?= (int)$pessoasApi->num_rows ?></span>
          </div>
          <div class="table-responsive">
            <table class="table table-dark table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th>ID API</th>
                  <th>Nome</th>
                  <th>CPF</th>
                  <th>RG</th>
                  <th>Genitora</th>
                  <th>Cliente</th>
                  <th>Cadastrado em</th>
                </tr>
              </thead>
              <tbody>
              <?php if ($pessoasApi->num_rows > 0): ?>
                <?php while ($p = $pessoasApi->fetch_assoc()): ?>
                  <tr>
                    <td><span class="badge bg-secondary">#<?= (int)$p['id'] ?></span></td>
                    <td><?= htmlspecialchars($p['nome'] ?? '') ?></td>
                    <td><?= htmlspecialchars($p['cpf'] ?? '') ?></td>
                    <td><?= htmlspecialchars($p['rg'] ?? '') ?></td>
                    <td><?= htmlspecialchars($p['nome_genitora'] ?? '') ?></td>
                    <td>
                      <?php if (!empty($p['cliente_id'])): ?>
                        <span class="badge bg-success">Vinculado #<?= (int)$p['cliente_id'] ?></span>
                      <?php else: ?>
                        <span class="badge bg-warning text-dark">Somente API</span>
                      <?php endif; ?>
                    </td>
                    <td><?= !empty($p['criado_em']) ? date('d/m/Y H:i', strtotime($p['criado_em'])) : '-' ?></td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Nenhuma pessoa cadastrada na API.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div id="modal" class="modal fade" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content bg-dark text-white">
      <div class="modal-header border-secondary">
        <h5 id="modal-title" class="modal-title"></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="modal-form" method="post">
        <div class="modal-body">
          <input type="hidden" name="action" id="form-action">
          <input type="hidden" name="id" id="form-id">

          <h6 class="text-success mb-3"><i class="fa-solid fa-id-card me-2"></i>Dados pessoais / API</h6>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Nome completo</label>
              <input class="form-control bg-secondary text-white border-0" name="nome" id="form-nome" maxlength="120" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">CPF</label>
              <input class="form-control bg-secondary text-white border-0" name="cpf" id="form-cpf" placeholder="000.000.000-00" maxlength="14" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">RG</label>
              <input class="form-control bg-secondary text-white border-0" name="rg" id="form-rg" maxlength="20" placeholder="12.345.678-9" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Nome da genitora</label>
              <input class="form-control bg-secondary text-white border-0" name="nome_genitora" id="form-nome-genitora" maxlength="120" required>
            </div>
          </div>

          <h6 class="text-success mb-3 mt-2"><i class="fa-solid fa-address-book me-2"></i>Dados de contato / locação</h6>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Telefone</label>
              <input class="form-control bg-secondary text-white border-0" name="telefone" id="form-telefone">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">E-mail</label>
              <input class="form-control bg-secondary text-white border-0" type="email" name="email" id="form-email">
            </div>
          </div>
        </div>
        <div class="modal-footer border-secondary">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk"></i> Salvar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openForm(mode, data){
  const modal = new bootstrap.Modal(document.getElementById('modal'));
  document.getElementById('form-action').value = mode === 'add' ? 'add' : 'edit';
  document.getElementById('modal-title').innerText = mode === 'add' ? 'Novo Cliente' : 'Editar Cliente';

  document.getElementById('form-id').value = mode === 'edit' && data ? (data.id || '') : '';
  document.getElementById('form-nome').value = mode === 'edit' && data ? (data.nome || '') : '';
  document.getElementById('form-cpf').value = mode === 'edit' && data ? (data.cpf || '') : '';
  document.getElementById('form-rg').value = mode === 'edit' && data ? (data.rg || '') : '';
  document.getElementById('form-nome-genitora').value = mode === 'edit' && data ? (data.nome_genitora || '') : '';
  document.getElementById('form-telefone').value = mode === 'edit' && data ? (data.telefone || '') : '';
  document.getElementById('form-email').value = mode === 'edit' && data ? (data.email || '') : '';

  modal.show();
}

function confirmDelete(id){
  if(confirm('Excluir este cliente? O cadastro correspondente na API também será removido.')){
    const f = document.createElement('form');
    f.method = 'post';
    f.innerHTML = '<input name="action" value="delete"><input name="id" value="'+id+'">';
    document.body.appendChild(f);
    f.submit();
  }
}

(function(){
  const cpf = document.getElementById('form-cpf');
  if (!cpf) return;
  cpf.addEventListener('input', function(){
    let v = this.value.replace(/\D/g,'').slice(0,11);
    if (v.length > 9) v = v.replace(/(\d{3})(\d{3})(\d{3})(\d{1,2})/, '$1.$2.$3-$4');
    else if (v.length > 6) v = v.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
    else if (v.length > 3) v = v.replace(/(\d{3})(\d{1,3})/, '$1.$2');
    this.value = v;
  });
})();
</script>

<?php include 'footer.php'; ?>
