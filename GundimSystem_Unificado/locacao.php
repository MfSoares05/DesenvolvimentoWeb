<?php
require_once 'db.php';
include 'header.php';

// ===========================================
// AÇÕES DE LOCAÇÃO (ADICIONAR / DEVOLVER / EXCLUIR)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['action_type'])) {
        $action = $_POST['action_type'];
        $locacao_id = intval($_POST['locacao_id'] ?? 0);

        // -------- DEVOLVER LOCAÇÃO --------
        if ($action === 'devolver' && $locacao_id) {

            $conn->query("UPDATE locacoes 
                          SET status='concluida', data_devolucao=NOW() 
                          WHERE id=$locacao_id");

            $itens = $conn->query("SELECT equipamento_id, quantidade 
                                   FROM locacao_itens 
                                   WHERE locacao_id=$locacao_id");

            while ($item = $itens->fetch_assoc()) {
                $eq = $conn->query("SELECT quantidade 
                                    FROM equipamentos 
                                    WHERE id={$item['equipamento_id']}")->fetch_assoc();

                $newQuant = $eq['quantidade'] + $item['quantidade'];

                $conn->query("UPDATE equipamentos 
                              SET quantidade=$newQuant, disponivel=1 
                              WHERE id={$item['equipamento_id']}");
            }

            echo "<script>alert('Locação devolvida com sucesso!'); window.location='locacao.php';</script>";
            exit;
        }

        // -------- EXCLUIR LOCAÇÃO --------
        if ($action === 'excluir' && $locacao_id) {

            $itens = $conn->query("SELECT equipamento_id, quantidade 
                                   FROM locacao_itens 
                                   WHERE locacao_id=$locacao_id");

            while ($item = $itens->fetch_assoc()) {
                $eq = $conn->query("SELECT quantidade 
                                    FROM equipamentos 
                                    WHERE id={$item['equipamento_id']}")->fetch_assoc();

                $newQuant = $eq['quantidade'] + $item['quantidade'];

                $conn->query("UPDATE equipamentos 
                              SET quantidade=$newQuant, disponivel=1 
                              WHERE id={$item['equipamento_id']}");
            }

            $conn->query("DELETE FROM locacao_itens WHERE locacao_id=$locacao_id");
            $conn->query("DELETE FROM locacoes WHERE id=$locacao_id");

            echo "<script>alert('Locação excluída com sucesso!'); window.location='locacao.php';</script>";
            exit;
        }

    } else {
        // -------- NOVA LOCAÇÃO --------
        $cliente_id  = intval($_POST['cliente_id']);
        $data_inicio = $_POST['data_inicio'];
        $data_fim    = $_POST['data_fim'];
        $endereco    = $conn->real_escape_string($_POST['endereco']);
        $status      = 'ativa';
        $total       = floatval(str_replace(',', '.', $_POST['total'] ?? 0));

        $conn->query("INSERT INTO locacoes (cliente_id, data_inicio, data_fim, endereco, total, status, created_at)
                      VALUES ('$cliente_id', '$data_inicio', '$data_fim', '$endereco', '$total', '$status', NOW())");

        $locacao_id = $conn->insert_id;

        foreach ($_POST['equipamento_id'] as $i => $equipamento_id) {
            $equipamento_id = intval($equipamento_id);
            $quantidade     = intval($_POST['quantidade'][$i]);
            $valor_unitario = floatval(str_replace(',', '.', $_POST['valor_unitario'][$i]));

            $conn->query("INSERT INTO locacao_itens (locacao_id, equipamento_id, quantidade, valor_unitario)
                          VALUES ('$locacao_id', '$equipamento_id', '$quantidade', '$valor_unitario')");

            $eq = $conn->query("SELECT quantidade FROM equipamentos WHERE id = $equipamento_id")->fetch_assoc();
            $newQuant = max($eq['quantidade'] - $quantidade, 0);
            $dispon   = $newQuant > 0 ? 1 : 0;

            $conn->query("UPDATE equipamentos 
                          SET quantidade = $newQuant, disponivel = $dispon 
                          WHERE id = $equipamento_id");
        }

        echo "<script>alert('Locação registrada com sucesso!'); window.location='locacao.php';</script>";
        exit;
    }
}

// ===========================================
// CONSULTAS GERAIS
// ===========================================
$locacoes = $conn->query("
    SELECT l.*, c.nome AS cliente_nome, c.cpf AS cliente_cpf
    FROM locacoes l
    LEFT JOIN clientes c ON l.cliente_id = c.id
    ORDER BY l.created_at DESC
");
$clientes = $conn->query("SELECT id, nome FROM clientes ORDER BY nome");
$equipamentos = $conn->query("SELECT id, nome, valor_diaria, quantidade, disponivel FROM equipamentos WHERE disponivel > 0");
?>

<div class="container mt-4">
    <h2 class="mb-4">Gerenciar Locações</h2>

    <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#novaLocacaoModal">
        <i class="fa-solid fa-plus"></i> Nova Locação
    </button>

    <div class="table-responsive">
        <table class="table table-dark table-hover align-middle text-center" id="tabelaLocacoes">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Cliente</th>
                    <th>CPF</th>
                    <th>Período</th>
                    <th>Data Devolução</th>
                    <th>Endereço</th>
                    <th>Total (R$)</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($l = $locacoes->fetch_assoc()) { ?>
                    <tr class="linha-locacao" data-id="<?= $l['id'] ?>" style="cursor:pointer;">
                        <td><?= $l['id'] ?></td>
                        <td><?= htmlspecialchars($l['cliente_nome']) ?></td>
                        <td><?= htmlspecialchars($l['cliente_cpf'] ?? '-') ?></td>
                        <td><?= date('d/m/Y', strtotime($l['data_inicio'])) ?> - <?= date('d/m/Y', strtotime($l['data_fim'])) ?></td>
                        <td><?= $l['data_devolucao'] ? date('d/m/Y H:i', strtotime($l['data_devolucao'])) : '-' ?></td>
                        <td><?= htmlspecialchars($l['endereco']) ?></td>
                        <td><?= number_format($l['total'], 2, ',', '.') ?></td>
                        <td>
                            <?php
                            $color = $l['status'] === 'ativa' ? 'warning' :
                                     ($l['status'] === 'concluida' ? 'success' : 'danger');
                            ?>
                            <span class="badge bg-<?= $color ?>"><?= ucfirst($l['status']) ?></span>
                        </td>
                        <td>
                            <?php if ($l['status'] === 'ativa') { ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action_type" value="devolver">
                                    <input type="hidden" name="locacao_id" value="<?= $l['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-success">Devolver</button>
                                </form>
                            <?php } ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action_type" value="excluir">
                                <input type="hidden" name="locacao_id" value="<?= $l['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger"
                                    onclick="return confirm('Tem certeza que deseja excluir esta locação?')">
                                    Excluir
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL NOVA LOCAÇÃO -->
<div class="modal fade" id="novaLocacaoModal" tabindex="-1" aria-labelledby="novaLocacaoModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content bg-dark text-white border-light">
      <div class="modal-header">
        <h5 class="modal-title" id="novaLocacaoModalLabel">
          <i class="fa-solid fa-plus"></i> Nova Locação
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>

      <form method="POST" id="formNovaLocacao">
        <div class="modal-body">

          <div class="row mb-3">
            <div class="col-md-6">
              <label class="form-label">Cliente</label>
              <select name="cliente_id" class="form-select bg-dark text-white border-secondary" required>
                <option value="">Selecione...</option>
                <?php $clientes->data_seek(0); while ($cli = $clientes->fetch_assoc()) { ?>
                  <option value="<?= $cli['id'] ?>"><?= htmlspecialchars($cli['nome']) ?></option>
                <?php } ?>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Data Início</label>
              <input type="date" name="data_inicio" id="data_inicio" class="form-control bg-dark text-white border-secondary" required>
            </div>
            <div class="col-md-3">
              <label class="form-label">Data Fim</label>
              <input type="date" name="data_fim" id="data_fim" class="form-control bg-dark text-white border-secondary" required>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Endereço</label>
            <input type="text" name="endereco" class="form-control bg-dark text-white border-secondary" placeholder="Endereço de entrega/uso" required>
          </div>

          <hr class="border-secondary">

          <h5 class="mb-3"><i class="fa-solid fa-toolbox"></i> Equipamentos</h5>
          <div id="lista-equipamentos">
            <div class="equipamento-item row g-2 align-items-end mb-2">
              <div class="col-md-5">
                <label class="form-label">Equipamento</label>
                <select name="equipamento_id[]" class="form-select bg-dark text-white border-secondary equipamento-select" required>
                  <option value="">Selecione...</option>
                  <?php $equipamentos->data_seek(0); while ($eq = $equipamentos->fetch_assoc()) { ?>
                    <option value="<?= $eq['id'] ?>" data-valor="<?= number_format($eq['valor_diaria'], 2, ',', '.') ?>">
                      <?= htmlspecialchars($eq['nome']) ?> (<?= $eq['quantidade'] ?> disp.)
                    </option>
                  <?php } ?>
                </select>
              </div>
              <div class="col-md-3">
                <label class="form-label">Quantidade</label>
                <input type="number" name="quantidade[]" class="form-control bg-dark text-white border-secondary quantidade" min="1" required>
              </div>
              <div class="col-md-3">
                <label class="form-label">Valor Unitário (R$)</label>
                <input type="text" name="valor_unitario[]" class="form-control bg-dark text-white border-secondary valor-unitario" required>
              </div>
              <div class="col-md-1 text-center">
                <button type="button" class="btn btn-outline-danger btn-sm remover-item">
                  <i class="fa-solid fa-times"></i>
                </button>
              </div>
            </div>
          </div>

          <button type="button" class="btn btn-outline-light btn-sm mt-2" id="addEquipamento">
            <i class="fa-solid fa-plus"></i> Adicionar Equipamento
          </button>

          <hr class="border-secondary mt-4">

          <div class="mb-3">
            <label class="form-label">Total (R$)</label>
            <input type="text" name="total" id="total" class="form-control bg-dark text-white border-secondary" placeholder="0,00" required>
          </div>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="fa-solid fa-xmark"></i> Cancelar
          </button>
          <button type="submit" class="btn btn-success">
            <i class="fa-solid fa-check"></i> Salvar Locação
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- MODAL DETALHES LOCAÇÃO -->
<div class="modal fade" id="detalhesLocacaoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content bg-dark text-white">
      <div class="modal-header">
        <h5 class="modal-title">Detalhes da Locação</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body" id="detalhesConteudo">
        <p class="text-center text-muted">Carregando...</p>
      </div>
    </div>
  </div>
</div>

<script>
// ======= ABRIR MODAL DETALHES =======
document.querySelectorAll('.linha-locacao').forEach(row => {
    row.addEventListener('click', () => {
        const id = row.getAttribute('data-id');
        const modalBody = document.getElementById('detalhesConteudo');
        modalBody.innerHTML = '<p class="text-center text-muted">Carregando...</p>';
        const modal = new bootstrap.Modal(document.getElementById('detalhesLocacaoModal'));
        modal.show();

        fetch(`detalhes_locacao.php?id=${id}`)
            .then(res => res.text())
            .then(html => modalBody.innerHTML = html)
            .catch(() => modalBody.innerHTML = '<p class="text-danger text-center">Erro ao carregar detalhes.</p>');
    });
});

// ======= CÁLCULO AUTOMÁTICO DE DIÁRIAS =======
function calcularTotal() {
  const dataInicio = document.getElementById('data_inicio').value;
  const dataFim = document.getElementById('data_fim').value;
  let dias = 0;

  if (dataInicio && dataFim) {
    const inicio = new Date(dataInicio);
    const fim = new Date(dataFim);
    dias = Math.floor((fim - inicio) / (1000 * 60 * 60 * 24));
    if (dias < 1) dias = 1;
  } else {
    dias = 1;
  }

  let total = 0;
  document.querySelectorAll('#lista-equipamentos .equipamento-item').forEach(item => {
    const qtd = parseFloat(item.querySelector('.quantidade').value) || 0;
    const valor = parseFloat(item.querySelector('.valor-unitario').value.replace(',', '.')) || 0;
    total += qtd * valor * dias;
  });

  document.getElementById('total').value = total.toFixed(2).replace('.', ',');
}

// Atualiza valor unitário ao selecionar equipamento
document.addEventListener('change', e => {
  if (e.target.classList.contains('equipamento-select')) {
    const valor = e.target.selectedOptions[0].dataset.valor || '0,00';
    e.target.closest('.equipamento-item').querySelector('.valor-unitario').value = valor;
    calcularTotal();
  }
});

// Recalcula total ao alterar datas, quantidades ou valores
['change', 'keyup'].forEach(evt => {
  document.addEventListener(evt, e => {
    if (
      e.target.id === 'data_inicio' ||
      e.target.id === 'data_fim' ||
      e.target.classList.contains('quantidade') ||
      e.target.classList.contains('valor-unitario')
    ) {
      calcularTotal();
    }
  });
});

// Adicionar/remover equipamentos dinamicamente
document.getElementById('addEquipamento').addEventListener('click', () => {
  const lista = document.getElementById('lista-equipamentos');
  const item = lista.firstElementChild.cloneNode(true);
  item.querySelectorAll('input, select').forEach(el => el.value = '');
  lista.appendChild(item);
});
document.addEventListener('click', e => {
  if (e.target.closest('.remover-item')) {
    const item = e.target.closest('.equipamento-item');
    const lista = document.getElementById('lista-equipamentos');
    if (lista.children.length > 1) item.remove();
    calcularTotal();
  }
});
</script>

<?php include 'footer.php'; ?>
