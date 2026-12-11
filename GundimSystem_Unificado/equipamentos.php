<?php 
require_once 'db.php'; 
session_start(); 

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// --- AÇÕES DO FORMULÁRIO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') { 
    $action = $_POST['action'] ?? ''; 

    if ($action === 'add') { 
        $nome = $_POST['nome']; 
        $desc = $_POST['descricao']; 
        $quant = intval($_POST['quantidade'] ?? 1); 
        $valor = floatval(str_replace(',','.',$_POST['valor_diaria'] ?? 0)); 

        $check = $conn->prepare("SELECT id, quantidade FROM equipamentos WHERE nome=? LIMIT 1");
        $check->bind_param('s', $nome);
        $check->execute();
        $res = $check->get_result();

        if($res->num_rows > 0){
            $e = $res->fetch_assoc();
            $newQuant = $e['quantidade'] + $quant;
            $dispon = $newQuant > 0 ? 1 : 0;
            $up = $conn->prepare("UPDATE equipamentos SET quantidade=?, disponivel=?, descricao=?, valor_diaria=? WHERE id=?");
            $up->bind_param('iisdi', $newQuant, $dispon, $desc, $valor, $e['id']);
            $up->execute();
        } else {
            $dispon = $quant>0 ? 1 : 0;
            $ins = $conn->prepare("INSERT INTO equipamentos (nome,descricao,quantidade,disponivel,valor_diaria,created_at) VALUES (?,?,?,?,?,NOW())"); 
            $ins->bind_param('ssids', $nome, $desc, $quant, $dispon, $valor); 
            $ins->execute(); 
        }
    } 
    elseif ($action === 'edit') { 
        $id = intval($_POST['id']); 
        $nome = $_POST['nome']; 
        $desc = $_POST['descricao']; 
        $quant = intval($_POST['quantidade'] ?? 1); 
        $valor = floatval(str_replace(',','.',$_POST['valor_diaria'] ?? 0)); 
        $dispon = $quant>0 ? 1 : 0;

        $up = $conn->prepare("UPDATE equipamentos SET nome=?, descricao=?, quantidade=?, disponivel=?, valor_diaria=? WHERE id=?"); 
        $up->bind_param('ssisdi', $nome, $desc, $quant, $dispon, $valor, $id); 
        $up->execute(); 
    } 
    elseif ($action === 'delete') { 
        $id = intval($_POST['id']); 
        $del = $conn->prepare("DELETE FROM equipamentos WHERE id = ?"); 
        $del->bind_param('i',$id); 
        $del->execute(); 
    } 
    elseif ($action === 'rent') { 
        $id = intval($_POST['id']); 
        $quantRent = intval($_POST['quantidade'] ?? 1);

        $res = $conn->prepare("SELECT quantidade FROM equipamentos WHERE id=? LIMIT 1");
        $res->bind_param('i', $id);
        $res->execute();
        $r = $res->get_result()->fetch_assoc();

        $newQuant = max($r['quantidade'] - $quantRent, 0);
        $dispon = $newQuant > 0 ? 1 : 0;

        $up = $conn->prepare("UPDATE equipamentos SET quantidade=?, disponivel=? WHERE id=?");
        $up->bind_param('iii', $newQuant, $dispon, $id);
        $up->execute();
    }

    header("Location: equipamentos.php"); 
    exit; 
}

// --- BUSCAR EQUIPAMENTOS ---
$eqs = $conn->query("SELECT * FROM equipamentos ORDER BY created_at DESC"); 

include 'header.php'; 
?>

<div class="container mt-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h2 class="text-white m-0">Equipamentos</h2>
      <small class="text-muted">Cadastre e gerencie o estoque</small>
    </div>
    <button class="btn btn-success" onclick="openForm('add')">
      <i class="fa-solid fa-plus"></i> Novo Equipamento
    </button>
  </div>

  <!-- TABELA -->
  <div class="table-responsive">
    <table class="table table-dark table-hover align-middle">
      <thead>
        <tr>
          <th>#</th>
          <th>Nome</th>
          <th>Descrição</th>
          <th>Qtd</th>
          <th>Valor/Dia (R$)</th>
          <th>Criado em</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($eqs->num_rows > 0): ?>
          <?php while($e = $eqs->fetch_assoc()): ?>
            <tr>
              <td><?= $e['id'] ?></td>
              <td><?= htmlspecialchars($e['nome']) ?></td>
              <td><?= htmlspecialchars(substr($e['descricao'], 0, 80)) ?></td>
              <td>
                <?php if ($e['quantidade'] > 0): ?>
                  <span class="badge bg-success"><?= $e['quantidade'] ?></span>
                <?php else: ?>
                  <span class="badge bg-danger">0</span>
                <?php endif; ?>
              </td>
              <td><?= number_format($e['valor_diaria'], 2, ',', '.') ?></td>
              <td><?= date('d/m/Y H:i', strtotime($e['created_at'])) ?></td>
              <td>
                <button class="btn btn-sm btn-primary" onclick='openForm("edit", <?=json_encode($e)?>)'>
                  <i class="fa fa-pen"></i>
                </button>
                <button class="btn btn-sm btn-danger" onclick='confirmDelete(<?=$e['id']?>)'>
                  <i class="fa fa-trash"></i>
                </button>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="7" class="text-center text-muted">Nenhum equipamento cadastrado.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- MODAL -->
<div id="modal" class="modal fade" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content bg-dark text-white">
      <div class="modal-header border-secondary">
        <h5 id="modal-title" class="modal-title"></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <form id="modal-form" method="post">
        <div class="modal-body">
          <input type="hidden" name="action" id="form-action">
          <input type="hidden" name="id" id="form-id">

          <div class="mb-3">
            <label class="form-label">Nome</label>
            <input class="form-control bg-secondary text-white border-0" name="nome" id="form-nome" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Descrição</label>
            <textarea class="form-control bg-secondary text-white border-0" name="descricao" id="form-descricao" rows="3"></textarea>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">Quantidade</label>
              <input type="number" class="form-control bg-secondary text-white border-0" name="quantidade" id="form-quantidade" min="1" required>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">Valor por diária (R$)</label>
              <input class="form-control bg-secondary text-white border-0" name="valor_diaria" id="form-valor" required>
            </div>
          </div>
        </div>

        <div class="modal-footer border-secondary">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success">Salvar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function openForm(mode, data){
  const modal = new bootstrap.Modal(document.getElementById('modal'));
  document.getElementById('form-action').value = mode === 'add' ? 'add' : 'edit';
  document.getElementById('modal-title').innerText = mode === 'add' ? 'Novo Equipamento' : 'Editar Equipamento';

  if(mode === 'edit' && data){
    document.getElementById('form-id').value = data.id;
    document.getElementById('form-nome').value = data.nome;
    document.getElementById('form-descricao').value = data.descricao;
    document.getElementById('form-quantidade').value = data.quantidade;
    document.getElementById('form-valor').value = data.valor_diaria;
  } else {
    document.getElementById('form-id').value = '';
    document.getElementById('form-nome').value = '';
    document.getElementById('form-descricao').value = '';
    document.getElementById('form-quantidade').value = 1;
    document.getElementById('form-valor').value = '';
  }

  modal.show();
}

function confirmDelete(id){
  if(confirm('Excluir este equipamento?')){
    const f=document.createElement('form');
    f.method='post';
    f.innerHTML='<input name="action" value="delete"><input name="id" value="'+id+'">';
    document.body.appendChild(f);
    f.submit();
  }
}
</script>

<?php include 'footer.php'; ?>
