<?php
if (!defined('PROFILE_PACIENTE_EVOLUCAO_PARCIAL')) {
  // Acesso direto pela URL: redireciona para o perfil do paciente, aba de evolução
  $idFichaRedirect = filter_input(INPUT_GET, 'id_fichamedica', FILTER_VALIDATE_INT);
  $urlPerfil = './profile_paciente.php';
  if ($idFichaRedirect && $idFichaRedirect > 0) {
    $urlPerfil .= '?id_fichamedica=' . $idFichaRedirect . '#evolucao';
  }
  header('Location: ' . $urlPerfil);
  exit;
}

// O parcial recebe estas informações do escopo de profile_paciente.php.
// Os fallbacks mantêm o arquivo seguro para análise isolada e para includes futuros.
$idFichaMedicaEvolucao = (int) ($id_fichamedica ?? filter_input(INPUT_GET, 'id_fichamedica', FILTER_VALIDATE_INT) ?? 0);
$idPessoaLogadaEvolucao = (int) ($id_pessoa ?? ($_SESSION['id_pessoa'] ?? 0));
$dataNascimentoEvolucao = (string) ($data_nasc_atendido ?? '1900-01-01');
?>
                <!-- aba de evolução -->
                <div id="evolucao" class="tab-pane">
                  <section class="panel">
                    <header class="panel-heading">
                      <div class="panel-actions">
                        <a href="#" class="fa fa-caret-down"></a>
                      </div>

                      <h2 class="panel-title">Evolução do paciente</h2>
                    </header>
                    <div class="panel-body">
                      <div class="form-group">

                        <div id="aviso-sem-especialidade-evolucao" class="alert alert-info" style="display: none;">
                          Você não está cadastrado como especialista em nenhuma especialidade e, por isso, não pode registrar evoluções. Ainda é possível consultar as evoluções existentes abaixo.
                        </div>
                        <form id='form-evolucao-paciente' novalidate>
                          <hr class="dotted short">
                          <div class="form-group">
                            <div class="col-md-6">
                              <h5 class="obrig">Campos Obrigatórios(*)</h5>
                            </div>
                          </div>

                          <div class="row">
                            <div class="col-xs-12 col-md-6 form-group">
                              <label for="especialidade-evolucao">Especialidade:<sup class="obrig">*</sup></label>
                              <select class="form-control" id="especialidade-evolucao" required>
                                <option value="">Carregando especialidades...</option>
                              </select>
                            </div>
                            <div class="col-xs-12 col-md-6 form-group">
                              <label for="data_registro">Data Registro:<sup class="obrig">*</sup></label>
                              <input type="date" class="form-control" maxlength="10" placeholder="dd/mm/aaaa" name="data_registro" id="data_registro" value="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" max="<?= htmlspecialchars(date('Y-m-d'), ENT_QUOTES, 'UTF-8') ?>" min="<?= htmlspecialchars($dataNascimentoEvolucao, ENT_QUOTES, 'UTF-8') ?>" required style="width: 100%;">
                            </div>
                            <div class="col-xs-12 mb-md">
                              <label for="editor-cadastro-evolucao">Descrição:<sup class="obrig">*</sup></label>
                              <div id="campo-cadastro-evolucao"></div>
                            </div>
                          </div>
                      <input type="hidden" id="id-fichamedica-evolucao" value="<?= $idFichaMedicaEvolucao ?>">
                      <div id="mensagem-evolucao-api" class="alert alert-danger alert-dismissible" role="alert" style="display: none;">
                        <button type="button" class="close" aria-label="Fechar" onclick="document.getElementById('mensagem-evolucao-api').style.display='none'; return false;">
                          <span aria-hidden="true">&times;</span>
                        </button>
                        <span id="mensagem-evolucao-api-texto"></span>
                      </div>
                      <input type="submit" class="btn btn-primary" value="Cadastrar Evolução" id="salvar_bd_evolucao" disabled>
                    </form>
                    </div>

                    <hr class="dotted short">

                    <div class="form-group" style="max-width: 420px; margin-top: 15px;">
                      <label for="filtro-especialidade-evolucao">Filtrar por especialidade</label>
                      <select class="form-control" id="filtro-especialidade-evolucao">
                        <option value="">Todas as especialidades</option>
                      </select>
                    </div>
                    <div class="table-responsive" style="overflow-x: auto;">
                      <table class="table table-bordered table-striped mb-none tabela-texto-limitado" id="tabela-evolucao">
                        <thead>
                          <tr style="font-size:15px;">
                            <th>Data do registro</th>
                            <th>Descrição</th>
                            <th>Especialista responsável</th>
                            <th>Especialidade</th>
                            <th>Status</th>
                            <th>Ações</th>
                          </tr>
                        </thead>
                        <tbody id="evolucao-tab" style="font-size:15px">

                        </tbody>
                      </table>
                      <p id="evolucao-sem-resultados" class="text-muted hidden" style="margin-top: 10px;">Nenhum registro de evolução encontrado.</p>
                    </div>

                    <div class="modal fade" id="modal-detalhes-evolucao" tabindex="-1" role="dialog" aria-labelledby="modalDetalhesEvolucaoLabel" aria-hidden="true">
                      <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
                        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button><h4 class="modal-title" id="modalDetalhesEvolucaoLabel">Detalhes da evolução</h4></div>
                        <div class="modal-body">
                          <p><strong>Data do registro:</strong> <span id="detalhe-evolucao-data"></span></p>
                          <p><strong>Especialista:</strong> <span id="detalhe-evolucao-especialista"></span></p>
                          <p><strong>Especialidade:</strong> <span id="detalhe-evolucao-especialidade"></span></p>
                          <p><strong>Status:</strong> <span id="detalhe-evolucao-status"></span></p>
                          <div><strong>Descrição:</strong><div id="detalhe-evolucao-descricao" class="well" style="white-space: pre-wrap; margin-top: 8px;"></div></div>
                          <div id="detalhe-evolucao-anulacao" class="hidden"><hr><p><strong>Anulada em:</strong> <span id="detalhe-evolucao-data-anulacao"></span></p><p><strong>Motivo:</strong> <span id="detalhe-evolucao-motivo"></span></p><p><strong>Funcionário responsável:</strong> <span id="detalhe-evolucao-anulador"></span></p></div>
                        </div>
                      </div></div>
                    </div>
                    <div class="modal fade" id="modal-editar-evolucao" tabindex="-1" role="dialog" aria-labelledby="modalEditarEvolucaoLabel" aria-hidden="true">
                      <div class="modal-dialog modal-lg" role="document"><div class="modal-content">
                        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button><h4 class="modal-title" id="modalEditarEvolucaoLabel">Editar evolução</h4></div>
                        <div class="modal-body"><label for="editor-edicao-evolucao">Descrição</label><div id="campo-edicao-evolucao"></div><p id="erro-editar-evolucao" class="text-danger hidden" style="margin-top:8px"></p></div>
                        <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button type="button" class="btn btn-primary" onclick="salvarEdicaoEvolucao()">Salvar alterações</button></div>
                      </div></div>
                    </div>
                    <div class="modal fade" id="modal-anular-evolucao" tabindex="-1" role="dialog" aria-labelledby="modalAnularEvolucaoLabel" aria-hidden="true">
                      <div class="modal-dialog" role="document"><div class="modal-content">
                        <div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button><h4 class="modal-title" id="modalAnularEvolucaoLabel">Anular evolução</h4></div>
                        <div class="modal-body"><input type="hidden" id="id-evolucao-anular"><p>Essa ação mantém o registro e o identifica como anulado.</p><label for="motivo-anulacao-evolucao">Motivo da anulação <sup class="obrig">*</sup></label><textarea class="form-control" id="motivo-anulacao-evolucao" rows="4" maxlength="255" required></textarea><p id="erro-anular-evolucao" class="text-danger hidden" style="margin-top:8px"></p></div>
                        <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button type="button" class="btn btn-warning" onclick="confirmarAnulacaoEvolucao()">Confirmar anulação</button></div>
                      </div></div>
                    </div>
                  </section>                
                </div>

                <style>
                  #tabela-evolucao { width: 100%; }
                  #tabela-evolucao th, #tabela-evolucao td { overflow-wrap: anywhere; word-break: break-word; white-space: normal; vertical-align: middle; }

                  /* Desktop: colunas com largura fixa para caber na página sem scroll horizontal.
                     Ficam restritas ao desktop para não deixar as células do cartão mobile estreitas. */
                  @media (min-width: 768px) {
                    #tabela-evolucao { table-layout: fixed; }
                    #tabela-evolucao th:nth-child(1), #tabela-evolucao td:nth-child(1) { width: 14%; }
                    #tabela-evolucao th:nth-child(2), #tabela-evolucao td:nth-child(2) { width: 26%; }
                    #tabela-evolucao th:nth-child(3), #tabela-evolucao td:nth-child(3) { width: 15%; }
                    #tabela-evolucao th:nth-child(4), #tabela-evolucao td:nth-child(4) { width: 13%; }
                    #tabela-evolucao th:nth-child(5), #tabela-evolucao td:nth-child(5) { width: 10%; }
                    #tabela-evolucao th:nth-child(6), #tabela-evolucao td:nth-child(6) { width: 12%; }
                  }
                  /* Ações: botões lado a lado, sem estourar a célula */
                  #tabela-evolucao td:last-child { padding: 4px 6px; }
                  #tabela-evolucao td:last-child .btn { padding: 2px 6px; font-size: 12px; margin: 0 0 0 2px; display: inline-block; }

                  /* Mobile: cada linha vira um cartão com pares rótulo/valor */
                  @media (max-width: 767px) {
                    #tabela-evolucao,
                    #tabela-evolucao tbody,
                    #tabela-evolucao tr { display: block; width: 100%; }
                    #tabela-evolucao thead { display: none; }
                    #tabela-evolucao tr { margin-bottom: 14px; border: 1px solid #ddd; border-radius: 6px; background: #fff; overflow: hidden; }
                    #tabela-evolucao td {
                      display: flex;
                      justify-content: space-between;
                      align-items: flex-start;
                      gap: 12px;
                      width: 100%;
                      border: none;
                      border-bottom: 1px solid #eee;
                      padding: 8px 12px;
                      text-align: right;
                    }
                    #tabela-evolucao td::before {
                      content: attr(data-rotulo);
                      flex: 0 0 38%;
                      text-align: left;
                      font-weight: bold;
                      font-size: 11px;
                      text-transform: uppercase;
                      color: #777;
                      line-height: 1.6;
                    }
                    /* Descrição: rótulo em cima; a descrição permanece limitada no cartão. */
                    #tabela-evolucao td[data-rotulo="Descrição"] { display: block; text-align: left; }
                    #tabela-evolucao td[data-rotulo="Descrição"]::before { display: block; margin-bottom: 4px; }
                    #tabela-evolucao td[data-rotulo="Descrição"] p:last-child { margin-bottom: 0; }
                    /* Ações: botões alinhados, sem rótulo */
                    #tabela-evolucao td:last-child { justify-content: flex-end; gap: 8px; border-bottom: none; background: #fafafa; padding: 8px 12px; }
                    #tabela-evolucao td:last-child::before { display: none; }
                    #tabela-evolucao td:last-child .btn { padding: 6px 12px; font-size: 14px; margin: 0; }
                  }
                </style>
                <?php require_once ROOT . '/Functions/authenticatedRequest.php'; ?>
                <script>
                  const fichaMedicaEvolucao = <?= $idFichaMedicaEvolucao ?>;
                  const pessoaAutenticadaEvolucao = <?= $idPessoaLogadaEvolucao ?>;
                  let evolucoesPaciente = [];

                  function mostrarAvisoEvolucao(mensagem, tipo = 'danger') {
                    const alerta = document.getElementById('mensagem-evolucao-api');
                    alerta.classList.remove('alert-danger', 'alert-success', 'alert-warning');
                    alerta.classList.add(`alert-${tipo}`);
                    alerta.querySelector('#mensagem-evolucao-api-texto').textContent = mensagem;
                    alerta.style.display = 'block';
                  }

                  async function requisicaoEvolucao(path, options = {}) {
                    const response = await authenticatedRequest(() => fetch(apiServer + path, {
                      credentials: 'include',
                      ...options,
                      headers: { 'Content-Type': 'application/json', ...(options.headers || {}) }
                    }));
                    let body = {};
                    try { body = await response.json(); } catch (_) {}
                    if (!response.ok) throw new Error(body.error || 'Não foi possível concluir a operação.');
                    return body;
                  }

                  function dataEvolucaoBr(valor) {
                    if (!valor) return '';
                    const data = new Date(String(valor).replace(' ', 'T'));
                    return Number.isNaN(data.getTime()) ? String(valor) : data.toLocaleString('pt-BR');
                  }

                  const editoresEvolucao = {};
                  let edicaoAtual = null;

                  function montarEditorEvolucao(tipo) {
                    if (!editoresEvolucao[tipo]) {
                      editoresEvolucao[tipo] = WegiaTinyMceEditor.mount(document.getElementById('campo-' + tipo + '-evolucao'), {
                        id: 'editor-' + tipo + '-evolucao',
                        name: 'descricao',
                        label: 'Descrição da evolução',
                        placeholder: 'Escreva a evolução do paciente...',
                        enableModelImport: false,
                        enableImages: false
                      }).catch(error => {
                        delete editoresEvolucao[tipo];
                        throw error;
                      });
                    }
                    return editoresEvolucao[tipo];
                  }

                  function obterDescricaoEvolucao(campo) {
                    const descricao = campo.getContent().trim();
                    if (!/[^\s\p{Cf}\p{Cc}]/u.test(descricaoSanitizada(descricao).textContent)) {
                      throw new Error('Informe a descrição.');
                    }
                    if (new TextEncoder().encode(descricao).length > 65535) {
                      throw new Error('A descrição formatada excede o limite de 65.535 bytes.');
                    }
                    return descricao;
                  }

                  // Remove scripts/eventos mas preserva formatação básica (negrito, itálico, etc.)
                  function descricaoSanitizada(valor) {
                    const documento = new DOMParser().parseFromString(String(valor || ''), 'text/html');
                    documento.querySelectorAll('script, style, iframe, object, embed, link, meta').forEach(el => el.remove());
                    documento.querySelectorAll('*').forEach(el => {
                      Array.from(el.attributes).forEach(attr => {
                        if (/^on/i.test(attr.name) || /^javascript:/i.test(attr.value)) el.removeAttribute(attr.name);
                      });
                    });
                    const container = document.createElement('div');
                    container.append(...documento.body.childNodes);
                    return container;
                  }

                  function preencherDescricaoHtml(elemento, valor) {
                    elemento.replaceChildren(descricaoSanitizada(valor));
                  }

                  // Na tabela, a descrição é truncada visualmente por CSS (texto completo
                  // fica no DOM); o conteúdo completo também é exibido no modal de detalhes.
                  function preencherDescricaoTabela(elemento, valor) {
                    const div = document.createElement('div');
                    div.className = 'descricao-tabela-limitada';
                    div.append(...descricaoSanitizada(valor).childNodes);
                    elemento.replaceChildren(div);
                  }

                  function popularEspecialidades(select, especialidades, textoInicial) {
                    select.replaceChildren();
                    const inicial = document.createElement('option');
                    inicial.value = '';
                    inicial.textContent = textoInicial;
                    select.appendChild(inicial);
                    especialidades.forEach(especialidade => {
                      const option = document.createElement('option');
                      option.value = especialidade.id;
                      option.textContent = especialidade.descricao;
                      select.appendChild(option);
                    });
                    if (select.id === 'especialidade-evolucao' && especialidades.length === 1) {
                      select.value = String(especialidades[0].id);
                    }
                  }

                  async function carregarEspecialidadesEvolucao() {
                    const [especialidades, especialidadesDoUsuario] = await Promise.all([
                      requisicaoEvolucao('saude/especialidades'),
                      requisicaoEvolucao('saude/evolucoes/especialidades')
                    ]);
                    popularEspecialidades(document.getElementById('especialidade-evolucao'), especialidadesDoUsuario, 'Selecione sua especialidade');
                    popularEspecialidades(document.getElementById('filtro-especialidade-evolucao'), especialidades, 'Todas as especialidades');
                    // Somente especialistas cadastrados podem registrar evoluções.
                    const formCadastro = document.getElementById('form-evolucao-paciente');
                    const avisoSemEspecialidade = document.getElementById('aviso-sem-especialidade-evolucao');
                    if (especialidadesDoUsuario.length === 0) {
                      if (formCadastro) formCadastro.style.display = 'none';
                      if (avisoSemEspecialidade) avisoSemEspecialidade.style.display = 'block';
                    }
                  }

                  async function carregarEvolucoesPaciente() {
                    const especialidade = document.getElementById('filtro-especialidade-evolucao').value;
                    const caminho = especialidade
                      ? `saude/evolucoes/ficha/${fichaMedicaEvolucao}/especialidade/${encodeURIComponent(especialidade)}`
                      : `saude/evolucoes/ficha/${fichaMedicaEvolucao}`;
                    evolucoesPaciente = await requisicaoEvolucao(caminho);
                    renderizarEvolucoesPaciente();
                  }

                  function renderizarEvolucoesPaciente() {
                    const tbody = document.getElementById('evolucao-tab');
                    tbody.replaceChildren();
                    evolucoesPaciente.forEach(item => {
                      const anulada = Number(item.anulado) === 1;
                      const linha = document.createElement('tr');
                      linha.style.cursor = 'pointer';
                      linha.addEventListener('click', () => abrirDetalhesEvolucao(item.id));
                      const celulas = [
                        { rotulo: 'Data do registro', valor: dataEvolucaoBr(item.data_registro) },
                        { rotulo: 'Descrição', valor: null },
                        { rotulo: 'Especialista responsável', valor: item.nome_especialista || '' },
                        { rotulo: 'Especialidade', valor: item.especialidade || '' },
                        { rotulo: 'Status', valor: anulada ? 'Anulada' : 'Ativa' },
                      ];
                      celulas.forEach(({ rotulo, valor }) => {
                        const celula = document.createElement('td');
                        celula.setAttribute('data-rotulo', rotulo);
                        celula.style.verticalAlign = 'middle';
                        if (valor === null) {
                          // Descrição: exibida truncada na tabela; o HTML completo (negrito, itálico etc.)
                          // só é renderizado no modal de detalhes, aberto ao clicar na linha.
                          preencherDescricaoTabela(celula, item.descricao);
                        } else {
                          celula.textContent = valor;
                        }
                        linha.appendChild(celula);
                      });

                      const acoes = document.createElement('td');
                      acoes.style.cssText = 'text-align:center;';
                      if (!anulada && Number(item.id_pessoa_especialista) === pessoaAutenticadaEvolucao) {
                        const editar = document.createElement('button');
                        editar.type = 'button';
                        editar.className = 'btn btn-primary btn-sm';
                        editar.title = 'Editar evolução';
                        editar.innerHTML = '<i class="glyphicon glyphicon-pencil" aria-hidden="true"></i>';
                        editar.addEventListener('click', event => {
                          event.stopPropagation();
                          atualizarEvolucao(item.id, item.descricao);
                        });
                        acoes.appendChild(editar);
                      }
                      if (!anulada) {
                        const anular = document.createElement('button');
                        anular.type = 'button';
                        anular.className = 'btn btn-warning btn-sm';
                        anular.title = 'Anular evolução';
                        anular.style.marginLeft = '5px';
                        anular.innerHTML = '<i class="glyphicon glyphicon-ban-circle" aria-hidden="true"></i>';
                        anular.addEventListener('click', event => {
                          event.stopPropagation();
                          anularEvolucao(item.id);
                        });
                        acoes.appendChild(anular);
                      }
                      acoes.setAttribute('data-rotulo', 'Ações');
                      linha.appendChild(acoes);
                      tbody.appendChild(linha);
                    });
                    document.getElementById('evolucao-sem-resultados').classList.toggle('hidden', evolucoesPaciente.length > 0);
                  }

                  async function abrirDetalhesEvolucao(id) {
                    try {
                      const item = await requisicaoEvolucao(`saude/evolucoes/${encodeURIComponent(id)}`);
                      document.getElementById('detalhe-evolucao-data').textContent = dataEvolucaoBr(item.data_registro);
                      document.getElementById('detalhe-evolucao-especialista').textContent = item.nome_especialista || '';
                      document.getElementById('detalhe-evolucao-especialidade').textContent = item.especialidade || '';
                      const anulada = Number(item.anulado) === 1;
                      document.getElementById('detalhe-evolucao-status').textContent = anulada ? 'Anulada' : 'Ativa';
                      preencherDescricaoHtml(document.getElementById('detalhe-evolucao-descricao'), item.descricao);
                      document.getElementById('detalhe-evolucao-anulacao').classList.toggle('hidden', !anulada);
                      document.getElementById('detalhe-evolucao-data-anulacao').textContent = dataEvolucaoBr(item.data_anulacao);
                      document.getElementById('detalhe-evolucao-motivo').textContent = item.motivo_anulacao || 'Não informado';
                      document.getElementById('detalhe-evolucao-anulador').textContent = item.nome_funcionario_anulacao || 'Não informado';
                      $('#modal-detalhes-evolucao').modal('show');
                    } catch (error) {
                      mostrarAvisoEvolucao(error.message);
                    }
                  }

                  const modalEdicao = document.getElementById('modal-editar-evolucao');
                  const botaoSalvarEdicao = modalEdicao.querySelector('.btn-primary');
                  const erroEdicao = document.getElementById('erro-editar-evolucao');

                  function atualizarEvolucao(id, descricao) {
                    edicaoAtual = { id, descricao };
                    erroEdicao.classList.add('hidden');
                    botaoSalvarEdicao.disabled = true;
                    $(modalEdicao).modal('show');
                  }

                  function mostrarErroEdicao(error) {
                    erroEdicao.textContent = error.message;
                    erroEdicao.classList.remove('hidden');
                  }

                  async function prepararEdicaoEvolucao() {
                    const edicao = edicaoAtual;
                    if (!edicao) return;
                    try {
                      const campo = await montarEditorEvolucao('edicao');
                      if (edicao !== edicaoAtual) return;
                      campo.editor.resetContent(String(edicao.descricao || ''));
                      botaoSalvarEdicao.disabled = false;
                    } catch (error) {
                      if (edicao === edicaoAtual) mostrarErroEdicao(error);
                    }
                  }

                  async function salvarEdicaoEvolucao() {
                    const edicao = edicaoAtual;
                    if (!edicao || botaoSalvarEdicao.disabled) return;
                    botaoSalvarEdicao.disabled = true;
                    try {
                      const descricao = obterDescricaoEvolucao(await editoresEvolucao.edicao);
                      await requisicaoEvolucao(`saude/evolucoes/${encodeURIComponent(edicao.id)}/edicao`, { method: 'POST', body: JSON.stringify({ descricao }) });
                      if (edicao === edicaoAtual) $(modalEdicao).modal('hide');
                      await carregarEvolucoesPaciente();
                      mostrarAvisoEvolucao('Evolução atualizada com sucesso.', 'success');
                    } catch (error) {
                      if (edicao === edicaoAtual) mostrarErroEdicao(error);
                      else mostrarAvisoEvolucao(error.message);
                    } finally {
                      if (edicao === edicaoAtual) botaoSalvarEdicao.disabled = false;
                    }
                  }

                  function anularEvolucao(id) {
                    document.getElementById('id-evolucao-anular').value = id;
                    document.getElementById('motivo-anulacao-evolucao').value = '';
                    document.getElementById('erro-anular-evolucao').classList.add('hidden');
                    $('#modal-anular-evolucao').modal('show');
                  }

                  async function confirmarAnulacaoEvolucao() {
                    const id = document.getElementById('id-evolucao-anular').value;
                    const motivo = document.getElementById('motivo-anulacao-evolucao').value.trim();
                    const erro = document.getElementById('erro-anular-evolucao');
                    if (!motivo) { erro.textContent = 'Informe o motivo da anulação.'; erro.classList.remove('hidden'); return; }
                    try {
                      await requisicaoEvolucao(`saude/evolucoes/${encodeURIComponent(id)}/anulacao`, { method: 'POST', body: JSON.stringify({ motivo_anulacao: motivo }) });
                      $('#modal-anular-evolucao').modal('hide');
                      await carregarEvolucoesPaciente();
                    } catch (error) { erro.textContent = error.message; erro.classList.remove('hidden'); }
                  }

                  document.addEventListener('DOMContentLoaded', async () => {
                    const form = document.getElementById('form-evolucao-paciente');
                    const cadastrar = document.getElementById('salvar_bd_evolucao');
                    async function prepararCadastro() {
                      if (!$('#evolucao').hasClass('active') || form.style.display === 'none') return;
                      try {
                        await montarEditorEvolucao('cadastro');
                        cadastrar.disabled = false;
                      } catch (error) {
                        mostrarAvisoEvolucao(error.message);
                      }
                    }

                    // Permite foco nos diálogos do TinyMCE sobre o modal do Bootstrap.
                    $(document).on('focusin', event => {
                      if (edicaoAtual && event.target.closest('.tox-tinymce-aux')) event.stopImmediatePropagation();
                    });
                    $(modalEdicao).on('shown.bs.modal', prepararEdicaoEvolucao).on('hide.bs.modal', () => {
                      edicaoAtual = null;
                      botaoSalvarEdicao.disabled = true;
                      editoresEvolucao.edicao?.then(campo => campo.editor.resetContent(''), () => {});
                    });

                    form.addEventListener('submit', async event => {
                      event.preventDefault();
                      if (cadastrar.disabled) return;
                      const dataRegistro = document.getElementById('data_registro').value;
                      const idEspecialidade = document.getElementById('especialidade-evolucao').value;
                      if (!dataRegistro || !idEspecialidade) { mostrarAvisoEvolucao('Preencha descrição, data e especialidade.'); return; }
                      // Grava com o horário atual do dia informado, não 00:00:00.
                      const agora = new Date();
                      const horaAgora = `${String(agora.getHours()).padStart(2, '0')}:${String(agora.getMinutes()).padStart(2, '0')}:${String(agora.getSeconds()).padStart(2, '0')}`;
                      cadastrar.disabled = true;
                      try {
                        const campo = await editoresEvolucao.cadastro;
                        const descricao = obterDescricaoEvolucao(campo);
                        await requisicaoEvolucao('saude/evolucoes', { method: 'POST', body: JSON.stringify({ id_fichamedica: fichaMedicaEvolucao, id_especialidade: Number(idEspecialidade), descricao, data_registro: `${dataRegistro} ${horaAgora}` }) });
                        campo.editor.resetContent('');
                        await carregarEvolucoesPaciente();
                        mostrarAvisoEvolucao('Evolução cadastrada com sucesso.', 'success');
                      } catch (error) { mostrarAvisoEvolucao(error.message); }
                      finally { cadastrar.disabled = false; }
                    });
                    document.getElementById('filtro-especialidade-evolucao').addEventListener('change', () => carregarEvolucoesPaciente().catch(error => mostrarAvisoEvolucao(error.message)));
                    try {
                      await carregarEspecialidadesEvolucao();
                      $('a[href="#evolucao"]').on('shown.bs.tab', prepararCadastro);
                      prepararCadastro();
                      await carregarEvolucoesPaciente();
                    } catch (error) { mostrarAvisoEvolucao(error.message); }
                  });
                </script>
