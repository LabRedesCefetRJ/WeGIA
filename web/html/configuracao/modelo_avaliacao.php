<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'security_headers.php';

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (!isset($_SESSION['usuario'], $_SESSION['id_pessoa'])) {
	header('Location: ../../index.php');
	exit();
}
session_regenerate_id();

require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'permissao' . DIRECTORY_SEPARATOR . 'permissao.php';
permissao((int) $_SESSION['id_pessoa'], 5);

require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'personalizacao_display.php';
?>
<!doctype html>
<html class="fixed">

<head>
	<meta charset="UTF-8">
	<title>Modelos de avaliação</title>
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
	<link rel="stylesheet" href="../../assets/vendor/bootstrap/css/bootstrap.css" />
	<link rel="stylesheet" href="../../assets/vendor/font-awesome/css/font-awesome.css" />
	<link rel="stylesheet" href="https://use.fontawesome.com/releases/v6.1.1/css/all.css">
	<link rel="stylesheet" href="../../assets/stylesheets/theme.css" />
	<link rel="stylesheet" href="../../assets/stylesheets/skins/default.css" />
	<link rel="stylesheet" href="../../assets/stylesheets/theme-custom.css">
	<link rel="icon" href="<?php display_campo('Logo', 'file'); ?>" type="image/x-icon">
	<script src="../../assets/vendor/modernizr/modernizr.js"></script>
	<script src="../../assets/vendor/jquery/jquery.min.js"></script>
	<script src="../../assets/vendor/bootstrap/js/bootstrap.js"></script>
	<script src="../../assets/vendor/nanoscroller/nanoscroller.js"></script>
	<style>
		#feedback-modelo-avaliacao:not(:empty) {
			margin-bottom: 15px;
		}

		.modelos-intro {
			color: #666;
			margin-bottom: 18px;
		}

		#modelos-avaliacao td {
			vertical-align: middle;
		}

		.model-status {
			border-radius: 12px;
			display: inline-block;
			font-size: 12px;
			font-weight: 600;
			padding: 4px 10px;
		}

		.model-status-active {
			background: #e6f4ea;
			color: #26733b;
		}

		.model-status-inactive {
			background: #fbe9e7;
			color: #a94442;
		}

		.modal-model-editor .modal-content {
			border: 0;
			border-radius: 6px;
			overflow: hidden;
		}

		.modal-model-editor .modal-header {
			background: #f5f7f9;
			border-bottom: 1px solid #e5e9ed;
			padding: 18px 22px;
		}

		.modal-model-editor .modal-body {
			max-height: 70vh;
			overflow-y: auto;
			padding: 22px;
		}

		.modal-model-editor .modal-footer {
			background: #f9fafb;
			border-top: 1px solid #e5e9ed;
			padding: 14px 22px;
		}

		#descricao-modelo {
			height: 40px;
		}

		.question-list-heading {
			border-bottom: 1px solid #e5e9ed;
			margin: 8px 0 16px;
			padding-bottom: 10px;
		}

		.question-card {
			background: #fff;
			border: 1px solid #e1e6eb;
			border-left: 4px solid #0088cc;
			border-radius: 5px;
			box-shadow: 0 1px 3px rgba(0, 0, 0, .05);
			margin-bottom: 14px;
			padding: 16px 18px;
		}

		.question-card .question-heading {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin: -2px 0 14px;
		}

		.question-card .question-heading strong {
			color: #34495e;
			font-size: 15px;
		}

		.question-card .form-group:last-child {
			margin-bottom: 0;
		}

		.question-options-list {
			display: grid;
			gap: 8px;
			margin-bottom: 10px;
		}

		.question-option-row {
			align-items: center;
			display: flex;
			gap: 8px;
		}

		.question-option-row .form-control {
			flex: 1;
		}

		.question-list-add {
			border: 1px dashed #9aa8b5;
			color: #35749a;
			margin: 2px 0 8px;
			padding: 9px 14px;
			width: 100%;
		}

		.question-list-add:hover,
		.question-add-option:hover {
			background: #f1f7fa;
			border-color: #6b9fbb;
			color: #235a78;
		}

		.question-add-option {
			color: #35749a;
		}

		@media (max-width: 767px) {
			.modal-model-editor .modal-dialog {
				margin: 10px;
			}

			.modal-model-editor .modal-body {
				max-height: calc(100vh - 150px);
				padding: 16px;
			}

			.question-card {
				padding: 13px;
			}
		}
	</style>
</head>

<body>
	<section class="body">
		<div id="header"><?php include '../header.php'; ?></div>
		<div class="inner-wrapper">
			<aside id="sidebar-left" class="sidebar-left menuu"><?php include '../menu.php'; ?></aside>
			<section role="main" class="content-body">
				<header class="page-header">
					<h2>Modelos de avaliação</h2>
					<div class="right-wrapper pull-right">
						<ol class="breadcrumbs">
							<li><a href="../home.php"><i class="fa fa-home"></i></a></li>
							<li><span>Configurações</span></li>
							<li><span>Modelos de avaliação</span></li>
						</ol>
						<a class="sidebar-right-toggle"><i class="fa fa-chevron-left"></i></a>
					</div>
				</header>

				<div class="row">
					<div class="col-md-12">
						<div id="feedback-modelo-avaliacao" aria-live="polite"></div>
						<div class="panel panel-default">
							<div class="panel-heading clearfix">
								<h3 class="panel-title pull-left">Gerenciamento de modelos</h3>
								<button type="button" class="btn btn-primary pull-right" id="novo-modelo">
									<i class="fa fa-plus" aria-hidden="true"></i> Novo modelo
								</button>
							</div>
							<div class="panel-body">
								<p class="modelos-intro">Crie modelos de avaliação com perguntas Likert, optativas ou discursivas. Modelos com avaliações respondidas não podem ter suas perguntas substituídas ou ser excluídos.</p>
								<div class="table-responsive">
									<table class="table table-striped table-bordered">
										<thead>
											<tr>
												<th>Descrição</th>
												<th>Perguntas</th>
												<th>Status</th>
												<th>Atualizado em</th>
												<th>Ações</th>
											</tr>
										</thead>
										<tbody id="modelos-avaliacao">
											<tr><td colspan="5" class="text-center">Carregando modelos...</td></tr>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>
			</section>
		</div>
	</section>

	<div class="modal fade modal-model-editor" id="modal-modelo-avaliacao" tabindex="-1" role="dialog" aria-labelledby="modal-modelo-avaliacao-titulo">
		<div class="modal-dialog modal-lg" role="document">
			<form id="form-modelo-avaliacao">
				<div class="modal-content">
					<div class="modal-header">
						<button type="button" class="close" data-dismiss="modal" aria-label="Fechar"><span aria-hidden="true">&times;</span></button>
						<h4 class="modal-title" id="modal-modelo-avaliacao-titulo">Novo modelo de avaliação</h4>
					</div>
					<div class="modal-body">
						<div class="form-group">
							<label for="descricao-modelo">Descrição</label>
							<input class="form-control" type="text" id="descricao-modelo" maxlength="128" required>
						</div>
						<div class="question-list-heading">
							<strong>Perguntas</strong>
						</div>
						<div id="perguntas-modelo">
							<button type="button" class="btn btn-default question-list-add" id="adicionar-pergunta">
								<i class="fa fa-plus" aria-hidden="true"></i> Adicionar pergunta
							</button>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
						<button type="submit" class="btn btn-primary" id="salvar-modelo-avaliacao">Salvar modelo</button>
					</div>
				</div>
			</form>
		</div>
	</div>

	<?php require_once "../../Functions/authenticatedRequest.php"; ?>
	<script>
		(function() {
			const apiBase = apiServer + 'saude/avaliacoes/modelo';
			const tbody = document.getElementById('modelos-avaliacao');
			const feedback = document.getElementById('feedback-modelo-avaliacao');
			const form = document.getElementById('form-modelo-avaliacao');
			const descriptionInput = document.getElementById('descricao-modelo');
			const questionsContainer = document.getElementById('perguntas-modelo');
			const addQuestionButton = document.getElementById('adicionar-pergunta');
			const submitButton = document.getElementById('salvar-modelo-avaliacao');
			let editingModel = null;

			function showFeedback(message, type = 'danger') {
				const alert = document.createElement('div');
				alert.className = `alert alert-${type} alert-dismissable`;
				alert.setAttribute('role', 'alert');
				const close = document.createElement('button');
				close.type = 'button';
				close.className = 'close';
				close.setAttribute('data-dismiss', 'alert');
				close.setAttribute('aria-label', 'Fechar');
				close.innerHTML = '<span aria-hidden="true">&times;</span>';
				alert.append(close, document.createTextNode(message));
				feedback.replaceChildren(alert);
			}

			async function request(path = '', options = {}) {
				const response = await authenticatedRequest(() => fetch(`${apiBase}${path}`, {
					credentials: 'include',
					...options,
					headers: {
						'X-Client-Type': 'web',
						...(options.headers || {})
					}
				}));
				let body = {};
				try {
					body = await response.json();
				} catch (error) {
					if (response.ok) {
						throw new Error('A API retornou uma resposta inválida.');
					}
				}
				if (!response.ok) {
					throw new Error(body.error || body.message || `Falha na requisição (${response.status}).`);
				}
				return body;
			}

			function formatDate(value) {
				if (!value) return '—';
				const match = /^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}):(\d{2}))?/.exec(value);
				if (!match) return value;
				return `${match[3]}/${match[2]}/${match[1]}${match[4] ? ` ${match[4]}:${match[5]}` : ''}`;
			}

			function renumberQuestions() {
				questionsContainer.querySelectorAll('.question-card').forEach((card, index) => {
					card.querySelector('.question-heading strong').textContent = `Pergunta ${index + 1}`;
				});
			}

			function renumberOptions(optionsList) {
				optionsList.querySelectorAll('.question-option-row').forEach((row, index) => {
					const input = row.querySelector('.option-description');
					input.setAttribute('aria-label', `Opção ${index + 1}`);
					row.querySelector('.remove-option').setAttribute('aria-label', `Remover opção ${index + 1}`);
				});
			}

			function addOption(optionsList, value = '') {
				const row = document.createElement('div');
				row.className = 'question-option-row';

				const input = document.createElement('input');
				input.type = 'text';
				input.className = 'form-control option-description';
				input.placeholder = 'Texto da opção';
				input.value = value;

				const remove = document.createElement('button');
				remove.type = 'button';
				remove.className = 'btn btn-default remove-option';
				remove.innerHTML = '<i class="fa fa-times" aria-hidden="true"></i>';
				remove.addEventListener('click', () => {
					row.remove();
					renumberOptions(optionsList);
				});

				row.append(input, remove);
				optionsList.appendChild(row);
				renumberOptions(optionsList);
				input.focus();
			}

			function addQuestion(question = {}) {
				const card = document.createElement('div');
				card.className = 'question-card';

				const heading = document.createElement('div');
				heading.className = 'question-heading';
				const title = document.createElement('strong');
				title.textContent = `Pergunta ${questionsContainer.querySelectorAll('.question-card').length + 1}`;
				const remove = document.createElement('button');
				remove.type = 'button';
				remove.className = 'btn btn-danger btn-xs';
				remove.setAttribute('aria-label', 'Remover pergunta');
				remove.innerHTML = '<i class="fa fa-trash" aria-hidden="true"></i> Remover';
				remove.addEventListener('click', () => {
					card.remove();
					renumberQuestions();
				});
				heading.append(title, remove);

				const descriptionGroup = document.createElement('div');
				descriptionGroup.className = 'form-group';
				const descriptionLabel = document.createElement('label');
				descriptionLabel.textContent = 'Texto da pergunta';
				const description = document.createElement('textarea');
				description.className = 'form-control question-description';
				description.rows = 2;
				description.required = true;
				description.value = question.description || '';
				descriptionLabel.appendChild(description);
				descriptionGroup.appendChild(descriptionLabel);

				const typeGroup = document.createElement('div');
				typeGroup.className = 'form-group';
				const typeLabel = document.createElement('label');
				typeLabel.textContent = 'Tipo';
				const type = document.createElement('select');
				type.className = 'form-control question-type';
				for (const value of ['Likert', 'Optativa', 'Discursiva']) {
					const option = document.createElement('option');
					option.value = value;
					option.textContent = value;
					type.appendChild(option);
				}
				type.value = question.type || 'Discursiva';
				typeLabel.appendChild(type);
				typeGroup.appendChild(typeLabel);

				const optionsGroup = document.createElement('div');
				optionsGroup.className = 'form-group question-options-group';
				const optionsLabel = document.createElement('label');
				optionsLabel.textContent = 'Opções';
				const optionsList = document.createElement('div');
				optionsList.className = 'question-options-list';
				const addOptionButton = document.createElement('button');
				addOptionButton.type = 'button';
				addOptionButton.className = 'btn btn-default btn-sm question-add-option';
				addOptionButton.innerHTML = '<i class="fa fa-plus" aria-hidden="true"></i> Adicionar opção';
				addOptionButton.addEventListener('click', () => {
					addOption(optionsList);
					addOptionButton.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
				});
				optionsGroup.append(optionsLabel, optionsList, addOptionButton);

				(question.options || []).forEach((option) => {
					addOption(optionsList, option.description || '');
				});

				const updateOptionsVisibility = () => {
					const isOptativa = type.value === 'Optativa';
					optionsGroup.hidden = !isOptativa;
					if (isOptativa && optionsList.children.length === 0) {
						addOption(optionsList);
					}
				};
				type.addEventListener('change', updateOptionsVisibility);
				updateOptionsVisibility();

				card.append(heading, descriptionGroup, typeGroup, optionsGroup);
				questionsContainer.insertBefore(card, addQuestionButton);
				renumberQuestions();
			}

			function readQuestions() {
				return Array.from(questionsContainer.querySelectorAll('.question-card')).map((card, index) => {
					const description = card.querySelector('.question-description').value.trim();
					const type = card.querySelector('.question-type').value;
					const options = type === 'Optativa'
						? Array.from(card.querySelectorAll('.option-description'), (input) => input.value.trim())
						: [];
					if (!description) {
						throw new Error(`Informe o texto da pergunta ${index + 1}.`);
					}
					if (type === 'Optativa' && (options.length === 0 || options.some((option) => option === ''))) {
						throw new Error(`Preencha todas as opções da pergunta ${index + 1}.`);
					}
					return { description, type, options };
				});
			}

			function openEditor(model = null) {
				editingModel = model;
				descriptionInput.value = model?.description || '';
				questionsContainer.replaceChildren(addQuestionButton);
				(model?.questions || []).forEach(addQuestion);
				document.getElementById('modal-modelo-avaliacao-titulo').textContent =
					model ? 'Editar modelo de avaliação' : 'Novo modelo de avaliação';
				submitButton.textContent = model ? 'Salvar alterações' : 'Salvar modelo';
				$('#modal-modelo-avaliacao').modal('show');
			}

			function addCell(row, text) {
				const cell = document.createElement('td');
				cell.textContent = text;
				row.appendChild(cell);
				return cell;
			}

			function createActionButton(label, className, action) {
				const button = document.createElement('button');
				button.type = 'button';
				button.className = `btn ${className} btn-xs`;
				button.textContent = label;
				button.addEventListener('click', action);
				return button;
			}

			function renderModels(models) {
				tbody.replaceChildren();
				if (models.length === 0) {
					const row = document.createElement('tr');
					const cell = addCell(row, 'Nenhum modelo de avaliação cadastrado.');
					cell.colSpan = 5;
					cell.className = 'text-center';
					tbody.appendChild(row);
					return;
				}

				models.forEach((model) => {
					const row = document.createElement('tr');
					addCell(row, model.description || '');
					addCell(row, String((model.questions || []).length));
					const statusCell = addCell(row, '');
					const statusBadge = document.createElement('span');
					statusBadge.className = `model-status ${model.active ? 'model-status-active' : 'model-status-inactive'}`;
					statusBadge.textContent = model.active ? 'Ativo' : 'Inativo';
					statusCell.appendChild(statusBadge);
					addCell(row, formatDate(model.updated_at || model.created_at));

					const actions = document.createElement('td');
					actions.appendChild(createActionButton('Editar', 'btn-primary', () => openEditor(model)));
					actions.appendChild(document.createTextNode(' '));
					actions.appendChild(createActionButton(
						model.active ? 'Desativar' : 'Ativar',
						'btn-default',
						() => toggleStatus(model)
					));
					actions.appendChild(document.createTextNode(' '));
					actions.appendChild(createActionButton('Excluir', 'btn-danger', () => deleteModel(model)));
					row.appendChild(actions);
					tbody.appendChild(row);
				});
			}

			async function loadModels() {
				tbody.innerHTML = '<tr><td colspan="5" class="text-center">Carregando modelos...</td></tr>';
				try {
					const models = await request();
					if (!Array.isArray(models)) {
						throw new Error('A API retornou uma lista de modelos inválida.');
					}
					renderModels(models);
				} catch (error) {
					tbody.innerHTML = '<tr><td colspan="5" class="text-center">Não foi possível carregar os modelos.</td></tr>';
					showFeedback(error.message, 'danger');
				}
			}

			async function toggleStatus(model) {
				try {
					await request(`/${encodeURIComponent(model.id)}`, {
						method: 'PATCH',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify({ active: !model.active })
					});
					showFeedback(`Modelo "${model.description}" ${model.active ? 'desativado' : 'ativado'} com sucesso.`, 'success');
					await loadModels();
				} catch (error) {
					showFeedback(error.message, 'danger');
				}
			}

			async function deleteModel(model) {
				if (!window.confirm(`Excluir o modelo "${model.description}"? Modelos vinculados a avaliações não podem ser excluídos.`)) {
					return;
				}
				try {
					const result = await request(`/${encodeURIComponent(model.id)}`, { method: 'DELETE' });
					showFeedback(result.message || 'Modelo excluído com sucesso.', 'success');
					await loadModels();
				} catch (error) {
					showFeedback(error.message, 'danger');
				}
			}

			document.getElementById('novo-modelo').addEventListener('click', () => openEditor());
			addQuestionButton.addEventListener('click', () => {
				addQuestion();
				addQuestionButton.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
			});
			form.addEventListener('submit', async (event) => {
				event.preventDefault();
				let questions;
				try {
					questions = readQuestions();
				} catch (error) {
					showFeedback(error.message, 'warning');
					return;
				}

				const description = descriptionInput.value.trim();
				if (!description) {
					showFeedback('Informe a descrição do modelo.', 'warning');
					return;
				}

				submitButton.disabled = true;
				try {
					const payload = { description, questions };
					const result = await request(editingModel ? `/${encodeURIComponent(editingModel.id)}` : '', {
						method: editingModel ? 'PUT' : 'POST',
						headers: { 'Content-Type': 'application/json' },
						body: JSON.stringify(payload)
					});
					$('#modal-modelo-avaliacao').modal('hide');
					showFeedback(result.message || (editingModel ? 'Modelo atualizado com sucesso.' : 'Modelo criado com sucesso.'), 'success');
					form.reset();
					editingModel = null;
					await loadModels();
				} catch (error) {
					showFeedback(error.message, 'danger');
				} finally {
					submitButton.disabled = false;
				}
			});

			$('#modal-modelo-avaliacao').on('hidden.bs.modal', () => {
				form.reset();
				questionsContainer.replaceChildren(addQuestionButton);
				editingModel = null;
			});

			loadModels();
		})();
	</script>
</body>

</html>
