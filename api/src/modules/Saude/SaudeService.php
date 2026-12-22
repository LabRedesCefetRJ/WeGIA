<?php

namespace api\modules\Saude;

use api\contracts\services\SaudeServiceInterface;
use Psr\Http\Message\UploadedFileInterface;

class SaudeService implements SaudeServiceInterface
{
    private SaudeRepository $saudeRepository;
    private SaudeParecerPdfConverter $pdfConverter;

    public function __construct(SaudeRepository $saudeRepository, ?SaudeParecerPdfConverter $pdfConverter = null)
    {
        $this->saudeRepository = $saudeRepository;
        $this->pdfConverter = $pdfConverter ?? new SaudeParecerPdfConverter();
    }

    /**
     * @return SaudeEspecialidade[]
     */
    public function listarEspecialidades(): array
    {
        $linhas = $this->saudeRepository->listarEspecialidades();

        return array_map(
            fn (array $linha) => new SaudeEspecialidade(
                (int) ($linha['id'] ?? 0),
                (string) ($linha['descricao'] ?? '')
            ),
            $linhas
        );
    }

    /**
     * @return array<int, array{id:int, descricao:string, extensao:string|null, created_at:string|null, updated_at:string|null}>
     */
    public function listarModelosParecer(): array
    {
        return $this->saudeRepository->listarModelosParecer();
    }

    public function listarModelosAvaliacao(): array
    {
        return $this->saudeRepository->listarModelosAvaliacao();
    }

    public function obterModeloAvaliacao(int $id): array
    {
        $this->validarIdModeloAvaliacao($id);
        $modelo = $this->saudeRepository->buscarModeloAvaliacao($id);

        if ($modelo === null) {
            throw new \RuntimeException('Modelo de avaliação não encontrado.', 404);
        }

        return $modelo;
    }

    public function criarModeloAvaliacao(int $idFuncionario, array $dados): array
    {
        if ($idFuncionario < 1) {
            throw new \RuntimeException('Usuário autenticado não possui funcionário associado.', 403);
        }

        $modelo = $this->validarDadosModeloAvaliacao($dados, true);
        $id = $this->saudeRepository->criarModeloAvaliacao($idFuncionario, $modelo);

        return $this->obterModeloAvaliacao($id);
    }

    public function atualizarModeloAvaliacao(int $id, array $dados): array
    {
        $this->validarIdModeloAvaliacao($id);
        $modeloAtual = $this->obterModeloAvaliacao($id);
        $modelo = $this->validarDadosModeloAvaliacao($dados, false, (bool) $modeloAtual['active']);
        $this->saudeRepository->atualizarModeloAvaliacao($id, $modelo);

        return $this->obterModeloAvaliacao($id);
    }

    public function atualizarStatusModeloAvaliacao(int $id, bool $active): void
    {
        $this->validarIdModeloAvaliacao($id);
        if (!$this->saudeRepository->atualizarStatusModeloAvaliacao($id, $active)) {
            throw new \RuntimeException('Modelo de avaliação não encontrado.', 404);
        }
    }

    public function excluirModeloAvaliacao(int $id): void
    {
        $this->validarIdModeloAvaliacao($id);
        if ($this->saudeRepository->buscarModeloAvaliacao($id) === null) {
            throw new \RuntimeException('Modelo de avaliação não encontrado.', 404);
        }

        $this->saudeRepository->excluirModeloAvaliacao($id);
    }

    private function validarIdModeloAvaliacao(int $id): void
    {
        if ($id < 1) {
            throw new \InvalidArgumentException('ID do modelo de avaliação inválido.', 400);
        }
    }

    private function validarDadosModeloAvaliacao(array $dados, bool $criacao, bool $activeAtual = true): array
    {
        if (!isset($dados['description']) || !is_string($dados['description'])) {
            throw new \InvalidArgumentException('description deve ser um texto.', 400);
        }
        $descricao = trim($dados['description']);
        if ($descricao === '' || mb_strlen($descricao) > 128) {
            throw new \InvalidArgumentException('description é obrigatório e deve ter no máximo 128 caracteres.', 400);
        }

        if (!array_key_exists('questions', $dados) || !is_array($dados['questions']) || !array_is_list($dados['questions'])) {
            throw new \InvalidArgumentException('questions deve ser uma lista.', 400);
        }

        $active = $criacao ? true : $activeAtual;
        if (array_key_exists('active', $dados)) {
            $valorActive = $dados['active'];
            if (is_bool($valorActive)) {
                $active = $valorActive;
            } elseif (in_array($valorActive, [0, 1, '0', '1'], true)) {
                $active = (bool) $valorActive;
            } else {
                throw new \InvalidArgumentException('active deve ser booleano.', 400);
            }
        }

        $questions = [];
        foreach ($dados['questions'] as $indice => $question) {
            if (!is_array($question)) {
                throw new \InvalidArgumentException(sprintf('questions[%d] deve ser um objeto.', $indice), 400);
            }

            if (!isset($question['description']) || !is_string($question['description'])) {
                throw new \InvalidArgumentException(sprintf('description deve ser um texto em questions[%d].', $indice), 400);
            }
            $descricaoPergunta = trim($question['description']);
            if ($descricaoPergunta === '') {
                throw new \InvalidArgumentException(sprintf('description é obrigatório em questions[%d].', $indice), 400);
            }

            $tipo = $question['type'] ?? null;
            if (!in_array($tipo, ['Likert', 'Optativa', 'Discursiva'], true)) {
                throw new \InvalidArgumentException(sprintf('type inválido em questions[%d].', $indice), 400);
            }

            $options = $question['options'] ?? [];
            if (!is_array($options) || !array_is_list($options)) {
                throw new \InvalidArgumentException(sprintf('options deve ser uma lista em questions[%d].', $indice), 400);
            }

            if ($tipo === 'Optativa' && $options === []) {
                throw new \InvalidArgumentException(sprintf('questions[%d] do tipo Optativa exige ao menos uma opção.', $indice), 400);
            }
            if ($tipo !== 'Optativa' && $options !== []) {
                throw new \InvalidArgumentException(sprintf('options só é permitido em questions[%d] do tipo Optativa.', $indice), 400);
            }

            $optionsNormalizadas = [];
            foreach ($options as $indiceOpcao => $option) {
                if (!is_string($option) || trim($option) === '') {
                    throw new \InvalidArgumentException(sprintf('options[%d] deve ser um texto não vazio em questions[%d].', $indiceOpcao, $indice), 400);
                }
                $optionsNormalizadas[] = trim($option);
            }

            $questions[] = [
                'description' => $descricaoPergunta,
                'type' => $tipo,
                'options' => $optionsNormalizadas,
            ];
        }

        return [
            'description' => $descricao,
            'active' => $active,
            'questions' => $questions,
        ];
    }

    /**
     * @return array{conteudo:string, extensao:string, mime_type:string}
     */
    public function obterArquivoModeloParecer(int $id): array
    {
        if ($id < 1) {
            throw new \InvalidArgumentException('ID do modelo de parecer inválido.', 400);
        }

        $modelo = $this->saudeRepository->buscarArquivoModeloParecer($id);
        if ($modelo === null || $modelo['documento'] === null || $modelo['documento'] === '') {
            throw new \RuntimeException('Arquivo do modelo de parecer não encontrado.', 404);
        }

        $extensao = strtolower((string) ($modelo['extensao'] ?? ''));
        $mimeTypes = [
            'odt' => 'application/vnd.oasis.opendocument.text',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        if (!isset($mimeTypes[$extensao])) {
            throw new \RuntimeException('Formato do arquivo do modelo não suportado.', 404);
        }

        return [
            'conteudo' => $modelo['documento'],
            'extensao' => $extensao,
            'mime_type' => $mimeTypes[$extensao],
        ];
    }

    public function salvarModeloParecer(string $descricao, UploadedFileInterface $arquivo): int
    {
        $descricao = trim($descricao);
        if ($descricao === '') {
            throw new \InvalidArgumentException('Descrição do modelo de parecer é obrigatória', 400);
        }

        $arquivoNome = $arquivo->getClientFilename() ?? '';
        $extensao = strtolower(pathinfo($arquivoNome, PATHINFO_EXTENSION));

        if (!in_array($extensao, ['odt', 'docx'], true)) {
            throw new \InvalidArgumentException('Formato do arquivo inválido. Envie um arquivo .odt ou .docx.', 400);
        }

        if ($arquivo->getError() !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException('Arquivo enviado com erro.', 400);
        }

        $conteudo = $arquivo->getStream()->getContents();
        if ($conteudo === '') {
            throw new \InvalidArgumentException('Arquivo vazio.', 400);
        }

        $id = $this->saudeRepository->salvarModeloParecer($descricao, $conteudo, $extensao);

        if ($id === false || $id <= 0) {
            throw new \RuntimeException('Não foi possível salvar o modelo de parecer.', 500);
        }

        return $id;
    }

    public function listarEspecialidadesDoUsuario(int $idPessoa): array
    {
        return $this->saudeRepository->listarEspecialidadesDoUsuario($idPessoa);
    }

    public function listarPareceresAtendido(int $idAtendido): array
    {
        if ($idAtendido < 1) {
            throw new \InvalidArgumentException('ID do paciente inválido.', 400);
        }
        return $this->saudeRepository->listarPareceresAtendido($idAtendido);
    }

    public function obterArquivoParecer(int $id): array
    {
        if ($id < 1) {
            throw new \InvalidArgumentException('ID do parecer inválido.', 400);
        }
        $parecer = $this->saudeRepository->buscarArquivoParecer($id);
        if ($parecer === null || $parecer['documento'] === null) {
            throw new \RuntimeException('Arquivo do parecer não encontrado.', 404);
        }
        return $parecer;
    }

    public function salvarParecer(int $idPessoa, int $idAtendido, int $idEspecialidade, ?int $idModelo, string $html): int
    {
        if ($idPessoa < 1 || $idAtendido < 1 || $idEspecialidade < 1) {
            throw new \InvalidArgumentException('Paciente e especialidade são obrigatórios.', 400);
        }
        if (!$this->saudeRepository->usuarioPossuiEspecialidade($idPessoa, $idEspecialidade)) {
            throw new \InvalidArgumentException('O usuário não possui a especialidade selecionada.', 403);
        }
        if ($idModelo !== null && $idModelo < 1) {
            throw new \InvalidArgumentException('ID do modelo inválido.', 400);
        }
        if ($idModelo !== null && !$this->saudeRepository->usuarioPodeUsarModelo($idPessoa, $idModelo)) {
            throw new \InvalidArgumentException('O modelo selecionado não está disponível para este usuário.', 403);
        }
        $pdf = $this->pdfConverter->converter($html);
        $id = $this->saudeRepository->salvarParecer($idAtendido, $idPessoa, $idEspecialidade, $idModelo, $pdf);
        if ($id === false || $id < 1) {
            throw new \RuntimeException('Não foi possível salvar o parecer.', 500);
        }
        return $id;
    }
}
