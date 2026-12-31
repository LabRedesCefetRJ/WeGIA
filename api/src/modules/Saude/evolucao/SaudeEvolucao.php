<?php

namespace api\modules\Saude\evolucao;

/**
 * Entidade de domínio de uma evolução do paciente.
 *
 * Concentra os invariantes da funcionalidade:
 *  - descrição obrigatória;
 *  - data de registro não pode ser futura;
 *  - somente evoluções ativas podem ser editadas ou anuladas;
 *  - somente o especialista que registrou pode editar;
 *  - a anulação registra motivo, momento e funcionário responsável.
 */
final class SaudeEvolucao
{
    public const STATUS_ATIVA = 'Ativa';
    public const STATUS_ANULADA = 'Anulada';

    private function __construct(
        private int $id,
        private int $idFichamedica,
        private int $idEspecialista,
        private int $idPessoaEspecialista,
        private ?int $idEspecialidade,
        private ?string $especialidade,
        private string $nomeEspecialista,
        private \DateTimeImmutable $dataRegistro,
        private string $descricao,
        private bool $anulada,
        private ?\DateTimeImmutable $dataAnulacao,
        private ?string $motivoAnulacao,
        private ?string $nomeFuncionarioAnulacao,
    ) {
        if (trim($descricao) === '') {
            throw new \InvalidArgumentException('Descrição da evolução é obrigatória.', 400);
        }
    }

    /**
     * Fábrica para um novo registro.
     */
    public static function registrar(
        int $idFichamedica,
        int $idEspecialista,
        int $idPessoaEspecialista,
        ?int $idEspecialidade,
        string $descricao,
        \DateTimeImmutable $dataRegistro,
        string $nomeEspecialista = '',
    ): self {
        $agora = new \DateTimeImmutable('now');
        if ($dataRegistro > $agora->modify('+1 minute')) {
            throw new \InvalidArgumentException('A data de registro não pode ser no futuro.', 400);
        }

        return new self(
            0,
            $idFichamedica,
            $idEspecialista,
            $idPessoaEspecialista,
            $idEspecialidade,
            null,
            $nomeEspecialista,
            $dataRegistro,
            $descricao,
            false,
            null,
            null,
            null,
        );
    }

    /**
     * Hidrata a entidade a partir de uma linha do repositório.
     */
    public static function hidratar(array $linha): self
    {
        return new self(
            (int) $linha['id'],
            (int) $linha['id_fichamedica'],
            (int) $linha['id_especialista'],
            (int) ($linha['id_pessoa_especialista'] ?? 0),
            isset($linha['id_especialidade']) && $linha['id_especialidade'] !== null ? (int) $linha['id_especialidade'] : null,
            $linha['especialidade'] ?? null,
            (string) ($linha['nome_especialista'] ?? ''),
            new \DateTimeImmutable((string) $linha['data_registro']),
            (string) $linha['descricao'],
            ((int) ($linha['anulado'] ?? 0)) === 1,
            !empty($linha['data_anulacao']) ? new \DateTimeImmutable((string) $linha['data_anulacao']) : null,
            isset($linha['motivo_anulacao']) ? (string) $linha['motivo_anulacao'] : null,
            $linha['nome_funcionario_anulacao'] ?? null,
        );
    }

    // ------------------------------------------------------------------
    // Regras de negócio
    // ------------------------------------------------------------------

    public function podeSerEditadaPor(int $idPessoa): bool
    {
        return !$this->anulada && $this->idPessoaEspecialista === $idPessoa;
    }

    public function podeSerAnulada(): bool
    {
        return !$this->anulada;
    }

    /**
     * Retorna uma nova instância com a descrição alterada.
     */
    public function editada(string $novaDescricao): self
    {
        if ($this->anulada) {
            throw new \InvalidArgumentException('Evoluções anuladas não podem ser editadas.', 409);
        }
        if (trim($novaDescricao) === '') {
            throw new \InvalidArgumentException('Descrição da evolução é obrigatória.', 400);
        }

        $copia = clone $this;
        $copia->descricao = trim($novaDescricao);
        return $copia;
    }

    /**
     * Retorna uma nova instância anulada.
     */
    public function anuladaPor(int $idFuncionarioAnulacao, string $motivo, \DateTimeImmutable $momento): self
    {
        if ($this->anulada) {
            throw new \InvalidArgumentException('Evolução já está anulada.', 409);
        }
        if (trim($motivo) === '') {
            throw new \InvalidArgumentException('Motivo da anulação é obrigatório.', 400);
        }

        $copia = clone $this;
        $copia->anulada = true;
        $copia->dataAnulacao = $momento;
        $copia->motivoAnulacao = trim($motivo);
        return $copia;
    }

    /** Dados para persistir uma anulação. */
    public function dadosDaAnulacao(int $idFuncionarioAnulacao): array
    {
        return [
            'motivo_anulacao' => $this->motivoAnulacao,
            'data_anulacao' => $this->dataAnulacao?->format('Y-m-d H:i:s'),
            'id_funcionario_anulacao' => $idFuncionarioAnulacao,
        ];
    }

    // ------------------------------------------------------------------
    // Getters
    // ------------------------------------------------------------------

    public function getId(): int
    {
        return $this->id;
    }
    public function getIdFichamedica(): int
    {
        return $this->idFichamedica;
    }
    public function getIdEspecialista(): int
    {
        return $this->idEspecialista;
    }
    public function getIdPessoaEspecialista(): int
    {
        return $this->idPessoaEspecialista;
    }
    public function getIdEspecialidade(): ?int
    {
        return $this->idEspecialidade;
    }
    public function getEspecialidade(): ?string
    {
        return $this->especialidade;
    }
    public function getNomeEspecialista(): string
    {
        return $this->nomeEspecialista;
    }
    public function getDataRegistro(): \DateTimeImmutable
    {
        return $this->dataRegistro;
    }
    public function getDescricao(): string
    {
        return $this->descricao;
    }
    public function isAnulada(): bool
    {
        return $this->anulada;
    }
    public function getDataAnulacao(): ?\DateTimeImmutable
    {
        return $this->dataAnulacao;
    }
    public function getMotivoAnulacao(): ?string
    {
        return $this->motivoAnulacao;
    }
    public function getNomeFuncionarioAnulacao(): ?string
    {
        return $this->nomeFuncionarioAnulacao;
    }

    // ------------------------------------------------------------------
    // Serialização (mantém o contrato atual do JSON consumido pelo front)
    // ------------------------------------------------------------------

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'id_fichamedica' => $this->idFichamedica,
            'id_especialista' => $this->idEspecialista,
            'id_pessoa_especialista' => $this->idPessoaEspecialista,
            'id_especialidade' => $this->idEspecialidade,
            'especialidade' => $this->especialidade,
            'nome_especialista' => $this->nomeEspecialista,
            'data_registro' => $this->dataRegistro->format('Y-m-d H:i:s'),
            'descricao' => $this->descricao,
            'anulado' => $this->anulada ? 1 : 0,
            'status' => $this->anulada ? self::STATUS_ANULADA : self::STATUS_ATIVA,
            'data_anulacao' => $this->dataAnulacao?->format('Y-m-d H:i:s'),
            'motivo_anulacao' => $this->motivoAnulacao,
            'nome_funcionario_anulacao' => $this->nomeFuncionarioAnulacao,
        ];
    }
}
