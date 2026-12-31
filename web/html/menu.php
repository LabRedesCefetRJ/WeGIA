<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';

if (session_status() === PHP_SESSION_NONE) {
	iniciarSessaoWeb();
}

require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'config.php';
require_once ROOT . '/Functions/ehAlmoxarife.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'Functions' . DIRECTORY_SEPARATOR . 'permissoes_sessao.php';
?>
<style>
	ul.nav-main>li:not(.visivel) {
		/* Faz com que apenas os selecionados por verificar_modulos se tornem visíveis*/
		display: none !important;
	}
</style>
<script type="text/javascript">
	$(document).ready(function() {
		verificar_modulos();
	})

	function verificar_modulos() {
		let tentativas = 0;
		let url = "<?php echo WWW; ?>dao/verificar_modulos_visiveis.php";
		$.ajax({
			type: "POST",
			url: url,
			success: function(response) {
				var visiveis = JSON.parse(response);
				for (visivel of visiveis) {
					$("#" + visivel).addClass("visivel");
				}
			},
			dataType: 'text'
		});
	}
</script>
<div class="sidebar-header">
	<div class="sidebar-title">
		Menu
	</div>
	<div class="sidebar-toggle hidden-xs" data-toggle-class="sidebar-left-collapsed" data-target="html" data-fire-event="sidebar-left-toggle">
		<i class="fa fa-bars" aria-label="Toggle sidebar"></i>
	</div>
</div>

<div class="nano">
	<div class="nano-content" tabindex="0" style="right: -17px;display: flex;flex-direction: column;justify-content: space-between; padding-bottom: 0;">
		<nav id="menu" class="nav-main" role="navigation">
			<ul class="nav nav-main">
				<li class="visivel">
					<a href="<?= WWW ?>html/home.php">
						<i class="fa-solid fa-home" aria-hidden="true"></i>
						<span>Início</span>
					</a>
				</li>

				<?php if (usuarioTemQualquerRecurso([1, 11, 12, 13, 14])): ?>
				<li class="nav-parent nav-active" id="1">
					<a>
						<i class="far fa-address-book"></i>
						<span>Pessoas</span>
					</a>
					<ul class="nav nav-children">
						<?php if (usuarioTemRecurso(11)): ?>
						<li class="nav-parent nav-active">
							<a>
								<i class="fa fa-briefcase" aria-hidden="true"></i>
								<span>Funcionários</span>
							</a>
							<ul class="nav nav-children">
								<li>
									<a href="<?= WWW ?>html/funcionario/pre_cadastro_funcionario.php">
										<span>Cadastrar Funcionário</span>
									</a>
								</li>
								<li>
									<a href="<?= WWW ?>controle/control.php?metodo=listarTodos&nomeClasse=FuncionarioControle&nextPage=<?= WWW ?>html/funcionario/informacao_funcionario.php">
										<span>Informações Funcionários</span>
									</a>
								</li>
							</ul>
						</li>
						<?php endif; ?>
						<?php if (usuarioTemRecurso(12)): ?>
						<li class="nav-parent nav-active">
							<a>
								<i class="fa fa-user" aria-hidden="true"></i>
								<span>Atendidos</span>
							</a>
							<ul class="nav nav-children">
								<li>
									<a href="<?= WWW ?>html/atendido/processo_aceitacao.php">
										<span>Processo de Aceitação</span>
									</a>
								</li>
								<li>
									<a href="<?= WWW ?>html/atendido/pre_cadastro_atendido.php">
										<span>Cadastrar Atendido</span>
									</a>
								</li>
								<li>
									<a href="<?= WWW ?>controle/control.php?metodo=listarTodos&nomeClasse=AtendidoControle&nextPage=<?= WWW ?>html/atendido/Informacao_Atendido.php">
										<span>Informações Atendidos</span>
									</a>
								</li>
								<li>
									<a href="<?= WWW ?>controle/control.php?metodo=listarTodos&nomeClasse=AtendidoControle&nextPage=<?= WWW ?>html/atendido/cadastro_ocorrencia.php">
										<span>Cadastrar Ocorrências</span>
									</a>
								</li>
							</ul>
						</li>
						<?php endif; ?>
						<?php if (usuarioTemRecurso(13)): ?>
						<li class="nav-parent nav-active">
							<a>
								<i class="fa fa-hands-helping" aria-hidden="true"></i>
								<span>Voluntários</span>
							</a>
							<ul class="nav nav-children">
								<li>
									<a href="<?= WWW ?>html/voluntario/pre_cadastro_voluntario.php">
										<span>Cadastrar Voluntário</span>
									</a>
								</li>
								<li>
									<a href="<?= WWW ?>controle/control.php?metodo=listarTodos&nomeClasse=VoluntarioControle&nextPage=<?= WWW ?>html/voluntario/informacao_voluntario.php">
										<span>Informações Voluntários</span>
									</a>
								</li>
							</ul>
						</li>
					</ul>
				</li>
				<?php endif; ?>
				<?php endif; ?>

				<?php if (usuarioTemQualquerRecurso([6, 61, 62, 63, 64])): ?>
				<li class="nav-parent nav-active" id="6">
					<a>
						<i class="fa fa-paw" aria-hidden="true"></i>
						<span>Pet</span>
					</a>
					<ul class="nav nav-children">
						<?php if (usuarioTemRecurso(61)): ?>
						<li>
							<a href="<?= WWW ?>html/pet/cadastro_pet.php">
								<i class="fa fa-paw"></i>
								<span>Cadastrar Pet</span>
							</a>
						</li>
						<?php endif; ?>
						<?php if (usuarioTemRecurso(63)): ?>
						<li>
							<a href="<?= WWW ?>html/pet/informacao_pet.php">
								<i class="fa fa-clipboard-list"></i>
								<span>Informações Pets</span>
							</a>
						</li>
						<?php endif; ?>




						<?php if (usuarioTemRecurso(62)): ?>
						<li class="nav-parent nav-active">
							<a>
								<i class="fa fa-ambulance" aria-hidden="true"></i>
								<span>Saúde Pet</span>
							</a>

							<ul class="nav nav-children">


								<li>
									<a href="<?= WWW ?>html/pet/cadastro_ficha_medica_pet.php">
										<span>Cadastrar Ficha Médica Pet</span>
									</a>
								</li>

								<li>
									<a href="<?= WWW ?>html/pet/vacinacao_vermifugacao.php">
										<span>Vacinação e Vermifugação</span>
									</a>
								</li>

								<li class="nav-parent nav-active">
									<a>
										<i class="fa fa-pills" aria-hidden="true"></i>
										<span>Medicamentos</span>
									</a>

									<ul class="nav nav-children">
										<li>
											<a href="<?= WWW ?>html/pet/cadastrar_medicamento.php">
												<span>Cadastrar Medicamentos</span>
											</a>
										</li>
										<li>
											<a href="<?= WWW ?>html/pet/informacao_medicamento.php">
												<span>Informacões Medicamentos</span>
											</a>
										</li>

									</ul>

								</li>
							</ul>
						</li>
						<?php endif; ?>


						<?php if (usuarioTemRecurso(64)): ?>
						<li class="nav-parent nav-active">
							<a>
								<i class="fa fa-user"></i></i><i class="fas fa-paw"></i>
								<span>Adotantes</span>
							</a>
							<ul class="nav nav-children">
								<li>
									<a href="<?= WWW ?>/html/pet/adotantes/pre_cadastro_adotante.php">
										<span>Cadastrar Adotante</span>
									</a>
								</li>
								<li>
									<a href="<?= WWW ?>/html/pet/adotantes/informacao_adotantes.php">
										<span>Informações Adotantes</span>
									</a>
								</li>
							</ul>
						</li>
						<?php endif; ?>

					</ul>
				</li>
				<?php endif; ?>



				<?php if (usuarioTemQualquerRecurso([2, 21, 22, 23, 24, 25, 26, 27])): ?>
				<li class="nav-parent nav-active" id="2">
					<a>
						<i class="fa fa-copy" aria-hidden="true"></i>
						<span>Material e Patrimônio</span>
					</a>

					<ul class="nav nav-children">
						<?php if (usuarioTemRecurso(26)): ?>
						<li class="nav-parent nav-active">
							<a>
								<i class="fa-solid fa-receipt" aria-hidden="true"></i>
								<span>Processo de compra</span>
							</a>

							<ul class="nav nav-children">
								<li>
									<a href="<?= WWW ?>html/matPat/listar_origem.php">
										<span>Listar fornecedores</span>
									</a>
								</li>
								<li>
									<a href="<?= WWW ?>controle/control.php?nomeClasse=CotacaoControle&amp;metodo=listar">
										<span>Cotações</span>
									</a>
								</li>
							</ul>
						</li>
						<?php endif; ?>

						<?php if (usuarioTemRecurso(27)): ?>
						<li class="nav-parent nav-active">
							<a>
								<i class="fa fa-clipboard" aria-hidden="true"></i>
								<span>Requisição</span>
							</a>

							<ul class="nav nav-children">
								<?php if (usuarioTemRecurso(27, 3)): ?>
								<li>
									<a href="<?= WWW ?>html/matPat/cadastro_requisicao.php">
										<span>Cadastrar requisições</span>
									</a>
								</li>
								<?php endif; ?>
								<?php if (usuarioTemRecurso(27, 5)): ?>
								<li>
									<a href="<?= WWW ?>html/matPat/minhasRequisicoes.php">
										<span>Minhas requisições</span>
									</a>
								</li>
								<?php endif; ?>
								<?php if (usuarioTemRecurso(27, 5) && isset($_SESSION['id_pessoa']) && ehAlmoxarife((int) $_SESSION['id_pessoa'])): ?>
								<li>
									<a href="<?= WWW ?>html/matPat/listarRequisicoes.php">
										<span>Listar requisições</span>
									</a>
								</li>
								<?php endif; ?>
							</ul>
						</li>
						<?php endif; ?>

						<?php if (usuarioTemRecurso(23)): ?>
						<li class="nav-parent nav-active">
							<a>
								<i class="fas fa-circle-arrow-down" aria-hidden="true"></i>
								<span>Entrada</span>
							</a>

							<ul class="nav nav-children">
								<li>
									<a href="<?= WWW ?>html/matPat/cadastro_entrada.php">
										<span>Registrar Entrada</span>
									</a>
								</li>
								<li>
									<a href="<?= WWW ?>html/matPat/listar_entrada.php">
										<span>Informações de Entradas</span>
									</a>
								</li>
							</ul>
						</li>
						<?php endif; ?>

						<?php if (usuarioTemRecurso(24)): ?>
						<li class="nav-parent nav-active">
							<a>
								<i class="fas fa-circle-arrow-up" aria-hidden="true"></i>
								<span>Saída</span>
							</a>

							<ul class="nav nav-children">
								<li>
									<a href="<?= WWW ?>html/matPat/cadastro_saida.php">
										<span>Registrar Saída</span>
									</a>
								</li>
								<li>
									<a href="<?= WWW ?>html/matPat/listar_saida.php">
										<span>Informações de Saídas</span>
									</a>
								</li>
							</ul>
						</li>
						<?php endif; ?>

						<?php if (usuarioTemRecurso(21) || usuarioTemRecurso(22) || usuarioTemRecurso(25)): ?>
						<li class="nav-parent nav-active">
							<a>
								<i class="fa fa-boxes" aria-hidden="true"></i>
								<span>Estoque</span>
							</a>

							<ul class="nav nav-children">
								<?php if (usuarioTemRecurso(25)): ?>
								<li>
									<a href="<?= WWW ?>html/matPat/relatorio.php">
										<i class="fa fa-clipboard"></i>
										<span>Gerar Relatório</span>
									</a>
								</li>
								<?php endif; ?>
								<?php if (usuarioTemRecurso(22)): ?>
								<li class="nav-parent nav-active">
									<a>
										<i class="fa fa-box" aria-hidden="true"></i>
										<span>Produtos</span>
									</a>
									<ul class="nav nav-children">
										<li>
											<a href="<?= WWW ?>html/matPat/cadastro_produto.php">
												<span>Cadastrar Produto</span>
											</a>
										</li>
										<li>
											<a href="<?= WWW ?>html/matPat/listar_produto.php">
												<span>Listar Produtos</span>
											</a>
										</li>
									</ul>
								</li>
								<?php endif; ?>
								<?php if (usuarioTemRecurso(21)): ?>
								<li class="nav-parent nav-active">
									<a>
										<i class="fa fa-warehouse" aria-hidden="true"></i>
										<span>Almoxarifados</span>
									</a>
									<ul class="nav nav-children">
										<li>
											<a href="<?= WWW ?>html/matPat/adicionar_almoxarifado.php">
												<span>Adicionar Almoxarifado</span>
											</a>
										</li>
										<li>
											<a href="<?= WWW ?>html/matPat/listar_almox.php">
												<span>Listar Almoxarifados</span>
											</a>
										</li>
									</ul>
								</li>
								<?php endif; ?>
							</ul>
						</li>
						<?php endif; ?>
			</ul>
			</li>
			<?php endif; ?>
			<?php if (usuarioTemRecurso(3)): ?>
			<li class="nav-parent nav-active" id="3">
				<a>
					<i class="fa fa-book" aria-hidden="true"></i>
					<span>Memorando</span>
				</a>
				<ul class="nav nav-children">
					<li id="31">
						<a href="<?= WWW ?>html/memorando/listar_memorandos_ativos.php">
							Caixa de Entrada

						</a>
					</li>

					<li id="31">
						<a href="<?= WWW ?>html/memorando/novo_memorandoo.php">
							Criar Memorando
						</a>
					</li>

					<li id="32">
						<a href="<?= WWW ?>html/memorando/listar_memorandos_antigos.php">
							Memorandos despachados
						</a>
					</li>
				</ul>
			</li>
			<?php endif; ?>

			<?php if (usuarioTemRecurso(4)): ?>
			<li class="nav-parent nav-active" id="4">
				<a>
					<i class="fa fa-users" aria-hidden="true"></i>
					<span>Sócios</span>
				</a>
				<ul class="nav nav-children">
					<li id="31">
						<a href="<?= WWW ?>html/socio/">
							<i class="fa fa-users"></i>
							<span>Lista de Sócios</span>
						</a>
						<a href="<?= WWW ?>html/socio/sistema/relatorios_socios.php">
							<i class="fa fa-clipboard"></i>
							<span>Relatórios Sócios</span>
						</a>
					</li>
					<li class="nav-parent nav-active" id="32">
						<a>
							<i class="fa fa-money-bill" aria-hidden="true"></i>
							<span>Contribuições</span>
						</a>

						<ul class="nav nav-children">
							<li>
								<a href="<?= WWW ?>html/socio/sistema/psocio_geracao.php">
									<span>Gerar carnê/boleto para sócio</span>
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/socio/sistema/contribuicoes.php">
									<span>Controle de Contribuições</span>
								</a>
							</li>
						</ul>
					</li>
					<li class="nav-parent nav-active" id="33">
						<a>
							<i class="far fa-plus-square" aria-hidden="true"></i>
							<span>Extra</span>
						</a>
						<ul class="nav nav-children">
							<li>
								<a href="<?= WWW ?>html/socio/sistema/tags.php">
									<span>Tags</span>
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/socio/sistema/configuracao_video.php">
									<span>Vídeo de demonstração</span>
								</a>
							</li>
						</ul>
					</li>
					<li class="nav-parent nav-active" id="34">
						<a>
							<i class="fa-solid fa-gift"></i>
							<span>Programa de benefícios</span>
						</a>
						<ul class="nav nav-children">
							<li>
								<a href="<?= WWW ?>html/socio/sistema/beneficios.php">
									<span>Regras de benefícios</span>
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/socio/sistema/parceiros.php">
									<span>Parceiros institucionais</span>
								</a>
							</li>
						</ul>
					</li>
				</ul>
			</li>
			<?php endif; ?>

			<?php if (usuarioTemQualquerRecurso([5, 51, 52, 53, 54])): ?>
			<li class="nav-parent nav-active" id="5">
				<a>
					<i class="fa fa-hospital-user" aria-hidden="true"></i>
					<span>Saúde</span>
				</a>

				<ul class="nav nav-children">
					<li class="nav-parent nav-active">
						<a>
							<i class="fa fa-user" aria-hidden="true"></i>
							<span>Paciente</span>
						</a>
						<ul class="nav nav-children">
							<?php if (usuarioTemRecurso(51)): ?>
							<li>
								<a href="<?= WWW ?>html/saude/cadastro_ficha_medica.php">
									<span>Cadastrar Ficha Médica</span>
								</a>
							</li>
							<?php endif; ?>
							<?php if (usuarioTemRecurso(52)): ?>
							<li>
								<a href="<?= WWW ?>html/saude/informacao_saude.php">
									<span>Informações Pacientes</span>
								</a>
							</li>
							<?php endif; ?>
						</ul>
					</li>

					<li class="nav-parent nav-active">
						<a>
							<i class="fa fa-user-md" aria-hidden="true"></i>
							<span>Registro Diário</span>
						</a>
						<ul class="nav nav-children">
							<li>
								<a href="<?= WWW ?>html/saude/administrar_medicamento.php">
									<span>Medicamentos</span>
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/saude/listar_sinais_vitais.php">
									<span>Sinais Vitais</span>
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/saude/listar_cadastro_intercorrencia.php">
									<span>Intercorrências</span>
								</a>
							</li>
						</ul>
					</li>
				</ul>
			</li>
			<?php endif; ?>

			<!--contribuiçao-->
			<?php if (usuarioTemQualquerRecurso([7, 71, 72, 73, 74])): ?>
			<li class="nav-parent nav-active" id="7">
				<a>
					<i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i>
					<span>Contribuição</span>
				</a>
				<ul class="nav nav-children">


					<li class="nav-parent nav-active">
						<a>
							<i class="fa-solid fa-user-gear"></i>
							<span>Gerenciamento</span>
						</a>
						<ul class="nav nav-children">
							<li>
								<a href="<?= WWW ?>html/contribuicao/view/gateway_pagamento.php">
									<i class="fa-solid fa-building"></i>
									Gateway de pagamento
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/contribuicao/view/meio_pagamento.php">
									<i class="fa-regular fa-credit-card"></i>
									Meio de pagamento
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/contribuicao/view/regra_pagamento.php">
									<i class="fa-solid fa-circle-exclamation"></i>
									Regras de pagamento
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/contribuicao/view/captcha.php">
									<i class="fa-solid fa-user-check"></i>
									Captcha
								</a>
							</li>
						</ul>
					</li>

					<li class="nav-parent nav-active">
						<a>
							<i class="fa-solid fa-link"></i>
							<span>Links</span>
						</a>
						<ul class="nav nav-children">
							<li>
								<a href="<?= WWW ?>html/contribuicao/view/forma_contribuicao.php">
									<i class="fa-solid fa-hand-holding-dollar"></i>
									<span>Formas de Contribuição</span>
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/contribuicao/view/segunda_via.php">
									<i class="fa-regular fa-credit-card"></i>
									<span>Segunda via</span>
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/contribuicao/view/gerar_comprovante.php">
									<i class="fa-solid fa-file-invoice-dollar"></i>
									<span>Comprovantes</span>
								</a>
							</li>
						</ul>
					</li>
				</ul>
			</li>
			<?php endif; ?>
			<!--fim contribuiçao-->
			<!--projetos-->
			<?php if (usuarioTemQualquerRecurso([8, 81, 82])): ?>
			<li class="nav-parent nav-active" id="8">
				<a>
					<i class="fa-solid fa-diagram-project" aria-hidden="true"></i>
					<span>Projetos</span>
				</a>
				<ul class="nav nav-children">
					<?php if (usuarioTemRecurso(81)): ?>
					<li>
						<a href="<?= WWW ?>html/projetos/cadastrar_projeto.php">
							<i class="fa-solid fa-file-circle-plus"></i>
							<span>Cadastrar Projeto</span>
						</a>
					</li>
					<?php endif; ?>
					<?php if (usuarioTemRecurso(82)): ?>
					<li>
						<a href="<?= WWW ?>html/projetos/informacao_projeto.php">
							<i class="fa-solid fa-clipboard-list"></i>
							<span>Informações Projetos</span>
						</a>
					</li>
					<?php endif; ?>
				</ul>
			</li>
			<?php endif; ?>
			<!--fim projetos-->
			<!--agenda-->
			<?php if (usuarioTemQualquerRecurso([10, 101, 102, 103])): ?>
			<li class="nav-parent nav-active" id="10">
				<a>
					<i class="fa fa-calendar" aria-hidden="true"></i>
					<span>Agenda</span>
				</a>
				<ul class="nav nav-children">
					<?php if (usuarioTemRecurso(101) || usuarioTemRecurso(103)): ?>
					<li>
						<a href="<?= WWW ?>html/agenda/cadastrar_agenda.php">
							<i class="fa-solid fa-calendar-days"></i>
							<span>Gerenciar Agenda</span>
						</a>
					</li>
					<?php endif; ?>
				</ul>
			</li>
			<?php endif; ?>
			<!--fim agenda-->
			<!--recepção-->
			<?php if (usuarioTemRecurso(20)): ?>
			<li class="nav-parent nav-active" id="20">
				<a href="#">
					<i class="fa-solid fa-bell-concierge" aria-hidden="true"></i>
					<span>Recepção</span>
				</a>
				<ul class="nav nav-children">
					<!--livro de visitas-->
					<li class="nav-parent nav-active">
						<a href="#">
							<i class="fa-solid fa-book-open" aria-hidden="true"></i>
							<span>Livro de Visitas</span>
						</a>
						<ul class="nav nav-children">
							<li>
								<a href="<?= WWW ?>html/recepcao/registro_entrada.php">
									<span>Registro de Entrada</span>
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/recepcao/registro_saida.php">
									<span>Registro de Saída</span>
								</a>
							</li>
							<li>
								<a href="<?= WWW ?>html/recepcao/historico_visitas.php">
									<span>Histórico de Visitas</span>
								</a>
							</li>
						</ul>
					</li>
					<!--fim livro de visitas-->
				</ul>
			</li>
			<?php endif; ?>
			<!--fim recepção-->
			<?php if (usuarioTemQualquerRecurso([9, 91])): ?>
			<li class="nav-parent nav-active visivel">
				<a>
					<i class="fa fa-cog" aria-hidden="true"></i>
					<span>Configurações</span>
				</a>
				<ul class="nav nav-children">
					<li>
						<a href="<?= WWW ?>html/personalizacao.php">
							Editar Conteúdo
						</a>
					</li>
					<li>
						<a href="<?= WWW ?>html/personalizacao_imagem.php">
							Lista de Imagens
						</a>
					</li>
					<li>
						<a href="<?= WWW ?>html/configuracao/configuracao_geral.php">
							Configurações Gerais
						</a>
					</li>
					<li>
						<a href="<?= WWW ?>html/configuracao/configuracao_email.php">
							Configurações de Email
						</a>
					</li>
					<li>
						<a href="<?= WWW ?>html/configuracao/documento_modelo.php">
							Modelos de documento
						</a>
					</li>
					<?php if (usuarioTemRecurso(9, 5)): ?>
					<li>
						<a href="<?= WWW ?>html/configuracao/especialidades_saude.php">
							Especialidades de Saúde
						</a>
					</li>
					<?php endif; ?>
					<li>
						<a href="<?= WWW ?>html/geral/cadastrar_permissoes.php">
							Permissões
						</a>
					</li>
					<li>
						<a href="<?= WWW ?>html/geral/modulos_visiveis.php">
							Módulos visíveis
						</a>
					</li>
					<li>
						<a href="<?= WWW ?>html/geral/cargos.php">
							Cargos
						</a>
					</li>
					<li>
						<a href="<?= WWW ?>html/geral/situacoes.php">
							Situações
						</a>
					</li>
					<li>
						<a href="<?= WWW ?>html/geral/tipoRegistroProfissional.php">
							Tipos de Registros Profissionais
						</a>
					</li>
					<li>
						<a href="<?= WWW ?>html/geral/documentos_funcionario.php">
							Documentos Funcionário
						</a>
					</li>
					<?php if (defined('DEV_MODE') && DEV_MODE === 'on'): ?>
						<li>
							<a href="<?= WWW ?>html/configuracao/debug_info.php">
								Informações de debug
							</a>
						</li>
					<?php endif; ?>
				</ul>
			</li>
			<?php endif; ?>
			</ul>
		</nav>
		<p id="release-install" style="text-align: center;"></p>
	</div>
</div>
<form id="listarFuncionario" method="POST" action="<?= WWW ?>controle/control.php">
	<input type="hidden" name="nomeClasse" value="FuncionarioControle">
	<input type="hidden" name="metodo" value="listartodos">
	<input type="hidden" name="nextPage" value="<?= WWW ?>html/informacao_funcionario.php">
</form>

<form id="listarAtendido" method="POST" action="<?= WWW ?>controle/control.php">
	<input type="hidden" name="nomeClasse" value="AtendidoControle">
	<input type="hidden" name="metodo" value="listartodos">
	<input type="hidden" name="nextPage" value="<?= WWW ?>html/Informacao_Atendido.php">
</form>

<form id="listarVoluntario" method="POST" action="<?= WWW ?>controle/control.php">
	<input type="hidden" name="nomeClasse" value="VoluntarioControle">
	<input type="hidden" name="metodo" value="listartodos">
	<input type="hidden" name="nextPage" value="<?= WWW ?>html/voluntario/informacao_voluntario.php">
</form>

<form id="listarProjeto" method="POST" action="<?= WWW ?>controle/control.php">
	<input type="hidden" name="nomeClasse" value="ProjetoControle">
	<input type="hidden" name="metodo" value="listartodos">
	<input type="hidden" name="nextPage" value="<?= WWW ?>html/projetos/informacao_projeto.php">
</form>

<!-- Theme Base, Components and Settings -->
<script src="<?= WWW ?>assets/javascripts/theme.js"></script>

<!-- Theme Custom -->
<script src="<?= WWW ?>assets/javascripts/theme.custom.js"></script>

<!-- Theme Initialization Files -->
<script src="<?= WWW ?>assets/javascripts/theme.init.js"></script>

<script>
	const releaseElement = document.getElementById('release-install');

	releaseElement.innerText = localStorage.getItem('RELEASE_MESSAGE');
</script>
