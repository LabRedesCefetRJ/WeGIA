<?php

namespace api\modules\Saude\evolucao;

class SaudeEvolucaoService
{
    private SaudeEvolucaoRepository $saudeEvolucaoRepository;

    public function __construct(SaudeEvolucaoRepository $saudeEvolucaoRepository)
    {
        $this->saudeEvolucaoRepository = $saudeEvolucaoRepository;
    }

    /** @return SaudeEvolucao[] */
    public function listarEvolucoesPaciente(int $idFichamedica): array
    {
        return $this->saudeEvolucaoRepository->listarEvolucoesPaciente($idFichamedica);
    }

    public function listarEspecialidadesDoEspecialista(int $idPessoa): array
    {
        return $this->saudeEvolucaoRepository->listarEspecialidadesDoEspecialista($idPessoa);
    }

    /** @return SaudeEvolucao[] */
    public function listarEvolucoesAtivasPaciente(int $idFichamedica): array
    {
        return $this->saudeEvolucaoRepository->listarEvolucoesAtivasPaciente($idFichamedica);
    }

    /** @return SaudeEvolucao[] */
    public function listarEvolucoesAnuladasPaciente(int $idFichamedica): array
    {
        return $this->saudeEvolucaoRepository->listarEvolucoesAnuladasPaciente($idFichamedica);
    }

    public function listarEvolucao(int $idEvolucao): SaudeEvolucao
    {
        $evolucao = $this->saudeEvolucaoRepository->listarEvolucao($idEvolucao);
        if ($evolucao === null) {
            throw new \InvalidArgumentException('Evolução não encontrada.', 404);
        }
        return $evolucao;
    }

    /** @return SaudeEvolucao[] */
    public function listarEvolucaoPorEspecialidade(int $idFichaMedica, int $idEspecialidade): array
    {
        return $this->saudeEvolucaoRepository->listarEvolucaoPorEspecialidade($idFichaMedica, $idEspecialidade);
    }

    public function cadastrarEvolucao(int $idFichamedica, int $idEspecialista, string $descricao, string $dataRegistro): int
    {
        $evolucao = SaudeEvolucao::registrar($idFichamedica, $idEspecialista, 0, null, $descricao, new \DateTimeImmutable($dataRegistro));
        $id = $this->saudeEvolucaoRepository->cadastrarEvolucao($evolucao);
        if ($id === false) {
            throw new \RuntimeException('Não foi possível cadastrar a evolução.', 500);
        }
        return $id;
    }

    public function cadastrarEvolucaoDoUsuario(int $idFichamedica, int $idPessoa, int $idEspecialidade, string $descricao, string $dataRegistro): int
    {
        $idEspecialista = $this->saudeEvolucaoRepository->buscarIdEspecialista($idPessoa, $idEspecialidade);
        if ($idEspecialista === null) {
            throw new \InvalidArgumentException('O usuário não está cadastrado como especialista nessa especialidade.', 403);
        }

        $evolucao = SaudeEvolucao::registrar($idFichamedica, $idEspecialista, $idPessoa, $idEspecialidade, $descricao, new \DateTimeImmutable($dataRegistro));
        $id = $this->saudeEvolucaoRepository->cadastrarEvolucao($evolucao);
        if ($id === false) {
            throw new \RuntimeException('Não foi possível cadastrar a evolução.', 500);
        }
        return $id;
    }

    public function editarDescricao(int $idEvolucao, string $descricao, int $idPessoa): void
    {
        $evolucao = $this->listarEvolucao($idEvolucao);
        if (!$evolucao->podeSerEditadaPor($idPessoa)) {
            if ($evolucao->isAnulada()) {
                throw new \InvalidArgumentException('Evoluções anuladas não podem ser editadas.', 409);
            }
            throw new \InvalidArgumentException('Somente o usuário que cadastrou a evolução pode editá-la.', 403);
        }
        $editada = $evolucao->editada($descricao);
        if (!$this->saudeEvolucaoRepository->editarDescricao($idEvolucao, $editada->getDescricao(), $idPessoa)) {
            throw new \RuntimeException('Não foi possível editar a descrição da evolução.', 500);
        }
    }

    public function desativarEvolucao(int $idEvolucao, string $motivoAnulacao, int $idPessoaAnulacao): void
    {
        $evolucao = $this->listarEvolucao($idEvolucao);
        if (!$evolucao->podeSerAnulada()) {
            throw new \InvalidArgumentException('Evolução já está anulada.', 409);
        }

        $idFuncionario = $this->saudeEvolucaoRepository->buscarIdFuncionarioPorPessoa($idPessoaAnulacao);
        if ($idFuncionario === null) {
            throw new \InvalidArgumentException('Funcionário responsável pela anulação não encontrado.', 403);
        }

        $anulada = $evolucao->anuladaPor($idFuncionario, $motivoAnulacao, new \DateTimeImmutable('now'));
        $dados = $anulada->dadosDaAnulacao($idFuncionario);
        if (!$this->saudeEvolucaoRepository->desativarEvolucao($idEvolucao, $dados['motivo_anulacao'], $idFuncionario)) {
            throw new \RuntimeException('Não foi possível anular a evolução.', 500);
        }
    }
}
