<?php

/**
 * Listas de apoio do módulo Projetos que o usuário cadastra pelo "+" dos campos de seleção
 * e gerencia em html/projetos/itens_projeto.php (issue #2180).
 *
 * Cada lista diz a tabela, a coluna do texto, o tamanho dela, onde os itens são usados
 * (para contar o uso e bloquear a exclusão) e os ids que o código usa diretamente.
 */
final class CatalogoProjeto
{
    private const LISTAS = [
        'status' => [
            'tabela'    => 'projeto_status',
            'id'        => 'id_status',
            'coluna'    => 'descricao',
            'tamanho'   => 100,
            'uso'       => ['tabela' => 'projeto', 'coluna' => 'id_status'],
            'protegidos' => [],
            'titulo'    => 'Status de projeto',
            'singular'  => 'status',
            'artigo'    => 'o',
            'rotuloUso' => 'projeto(s)',
            'exemplo'   => 'Ex.: Em andamento',
        ],
        'tipo' => [
            'tabela'    => 'projeto_tipo',
            'id'        => 'id_tipo',
            'coluna'    => 'descricao',
            'tamanho'   => 100,
            'uso'       => ['tabela' => 'projeto', 'coluna' => 'id_tipo'],
            'protegidos' => [],
            'titulo'    => 'Tipos de projeto',
            'singular'  => 'tipo',
            'artigo'    => 'o',
            'rotuloUso' => 'projeto(s)',
            'exemplo'   => 'Ex.: Cultural',
        ],
        'local' => [
            'tabela'    => 'projeto_local',
            'id'        => 'id_local',
            'coluna'    => 'nome',
            'tamanho'   => 150,
            'uso'       => ['tabela' => 'projeto', 'coluna' => 'id_local'],
            'protegidos' => [],
            'titulo'    => 'Locais de projeto',
            'singular'  => 'local',
            'artigo'    => 'o',
            'rotuloUso' => 'projeto(s)',
            'exemplo'   => 'Ex.: Quadra',
        ],
        'status_atendido' => [
            'tabela'    => 'projeto_atendido_status',
            'id'        => 'id_status',
            'coluna'    => 'descricao',
            'tamanho'   => 100,
            'uso'       => ['tabela' => 'projeto_atendido', 'coluna' => 'id_status'],
            // 1 = "Ativo": status dado a todo atendido incluído num projeto (ProjetoControle::adicionarAtendidoProjeto)
            'protegidos' => [1],
            'titulo'    => 'Status de atendidos nos projetos',
            'singular'  => 'status',
            'artigo'    => 'o',
            'rotuloUso' => 'atendido(s)',
            'exemplo'   => 'Ex.: Em espera',
        ],
        'funcao' => [
            'tabela'    => 'projeto_funcao',
            'id'        => 'id_funcao',
            'coluna'    => 'descricao',
            'tamanho'   => 100,
            'uso'       => ['tabela' => 'projeto_executante', 'coluna' => 'id_funcao'],
            'protegidos' => [],
            'titulo'    => 'Funções da equipe',
            'singular'  => 'função',
            'artigo'    => 'a',
            'rotuloUso' => 'membro(s) de equipe',
            'exemplo'   => 'Ex.: Coordenador',
        ],
    ];

    /** Configuração da lista, ou InvalidArgumentException (422) se o nome não existir. */
    public static function obter($nome): array
    {
        if (!is_string($nome) || !isset(self::LISTAS[$nome])) {
            throw new InvalidArgumentException('Lista inválida.', 422);
        }

        return self::LISTAS[$nome] + ['nome' => $nome];
    }

    /** @return string[] */
    public static function nomes(): array
    {
        return array_keys(self::LISTAS);
    }
}
