# API de Requisições

As rotas exigem autenticação pelo cookie `access_token` no site ou pelo cabeçalho
`Authorization: Bearer <token>` no app. As permissões vêm do recurso **Requisição** (ID 27) em Material e Patrimônio.
Em instalações novas, o esquema do módulo está em [wegia001.sql](../../../../../BD/wegia001.sql).
O recurso, a permissão inicial do Administrador e os tipos de movimentação estão
em [wegia002.sql](../../../../../BD/wegia002.sql). Bases existentes serão tratadas
em migrações próprias.
Use a tela de permissões para conceder acesso aos demais cargos.

| Método | Rota | Permissão | Resposta |
| --- | --- | --- | --- |
| GET | `/matpat/requisicoes` | Leitura | `200` com as requisições em `data`, da mais recente à mais antiga |
| GET | `/matpat/requisicoes/opcoes` | Escrita | `200` com `data.almoxarifados` e `data.produtos` |
| GET | `/matpat/requisicoes/opcoes?id_almoxarifado_destino=1` | Escrita | `200` com `data.estoque_destino`, cujas chaves são IDs de produtos e os valores são os saldos |
| POST | `/matpat/requisicoes` | Escrita | `201` com `message` |
| GET | `/matpat/requisicoes/minhas` | Leitura | `200` com as requisições do solicitante |
| GET | `/matpat/requisicoes/minhas/{id}` | Leitura | `200` com os detalhes da requisição do solicitante |
| PUT | `/matpat/requisicoes/minhas/{id}` | Escrita | `200` com `data.id_requisicao` |
| DELETE | `/matpat/requisicoes/minhas/{id}` | Escrita | `204` |
| GET | `/matpat/requisicoes/{id}` | Leitura | `200` com os detalhes para atendimento |
| POST | `/matpat/requisicoes/{id}/atendimento` | Escrita | `200` com o resultado do atendimento |

Cada registro da listagem contém `id_requisicao`, `id_almoxarifado_destino`, `nome_destino`,
`id_almoxarifado`, `descricao_almoxarifado`, `id_solicitante`, `dataHora` e
`status`.

A interface exibe o ID no formato `#42`. Nas rotas de detalhe, edição,
exclusão e atendimento, use o número sem o prefixo `#` (por exemplo, `/matpat/requisicoes/42`).
O backend verifica o vínculo do usuário com a requisição em cada operação.

Envie o cadastro com `Content-Type: application/json`.

```json
{
  "id_almoxarifado_destino": 1,
  "id_almoxarifado": 2,
  "itens": [
    { "id_produto": 3, "qtd_solicitada": 5 }
  ]
}
```

A API usa a identidade autenticada como solicitante. A requisição começa como
`pendente`. Os itens devem ter produtos distintos e quantidades inteiras
positivas que caibam no estoque atual do almoxarifado. O cadastro grava a
requisição e os itens em uma transação. A quantidade em estoque é consultada
durante a validação.

`id_almoxarifado` identifica a origem. Origem e destino devem ser almoxarifados
ativos e distintos. O detalhamento retorna `qtd_estoque_destino` por item.
O atendimento registra a saída na origem e a entrada no destino na mesma
transação e retorna `id_saida` e `id_entrada`. Nas transferências, as duas
movimentações usam o tipo Troca. A entrada identifica o almoxarifado de origem
e a saída identifica o almoxarifado de destino. Requisições anteriores à migração
conservam o destino legado e o fluxo original de saída.

As respostas `400`, `401` e `403` trazem `error` quando os dados são
inválidos, a autenticação falha ou a permissão é insuficiente, respectivamente.
