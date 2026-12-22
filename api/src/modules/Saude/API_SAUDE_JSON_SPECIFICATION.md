# API Saúde - Especificação JSON

## Visão Geral

Documentação das endpoints e formatos JSON do módulo de Saúde na WeGIA API.

---

## Listar Especialidades

### Endpoint
```
GET /saude/especialidades
```

### Autenticação
**Obrigatório** - Bearer Token (JWT)

```http
Authorization: Bearer <seu_token_jwt>
```

### Descrição
Retorna o conjunto de especialidades cadastradas na tabela `saude_especialidade` da aplicação.

### Exemplo de requisição
```bash
curl -X GET "http://localhost:8000/saude/especialidades" \
  -H "Authorization: Bearer <seu_token_jwt>"
```

### Resposta com sucesso (200 OK)
```json
[
  {
    "id": 1,
    "descricao": "Fisioterapia"
  },
  {
    "id": 2,
    "descricao": "Fonoaudiologia"
  },
  {
    "id": 3,
    "descricao": "Nutrição"
  }
]
```

### Respostas de erro

#### 401 Unauthorized - Sem autenticação
```json
{
  "error": "Token de autenticação não informado"
}
```

#### 500 Internal Server Error
```json
{
  "error": "Descrição do erro"
}
```

---

## Baixar Arquivo de Modelo de Parecer

### Endpoint
```
GET /saude/parecer/modelo/{id}/file
```

### Autenticação
**Obrigatório** - Bearer Token (JWT) e permissão de acesso ao módulo de Saúde.

```http
Authorization: Bearer <seu_token_jwt>
```

### Descrição
Retorna o arquivo binário associado ao modelo de parecer informado na tabela `modelo_documento`. O formato e o MIME type são definidos pela extensão armazenada (`odt` ou `docx`). A resposta é enviada como download.

### Parâmetros

| Parâmetro | Tipo | Obrigatório | Descrição |
|-----------|------|-------------|-----------|
| `id` | integer | Sim | Identificador do modelo de parecer |

### Exemplo de requisição
```bash
curl -X GET "http://localhost:8000/saude/parecer/modelo/1/file" \
  -H "Authorization: Bearer <seu_token_jwt>" \
  -o modelo-1.odt
```

### Resposta com sucesso (200 OK)
O corpo contém os bytes originais do arquivo. Os headers incluem `Content-Type`, `Content-Length` e `Content-Disposition: attachment; filename="modelo-{id}.{extensao}"`.

MIME types suportados:
- `.odt`: `application/vnd.oasis.opendocument.text`
- `.docx`: `application/vnd.openxmlformats-officedocument.wordprocessingml.document`

### Respostas de erro

#### 400 Bad Request - ID inválido
```json
{
  "error": "ID do modelo de parecer inválido."
}
```

#### 401 Unauthorized - Sem autenticação
```json
{
  "error": "Token de autenticação não informado"
}
```

#### 403 Forbidden - Sem permissão de acesso ao módulo
```json
{
  "error": "Usuário não possui permissão para acessar este módulo de saúde",
  "status": "forbidden"
}
```

#### 404 Not Found - Modelo ou arquivo indisponível
```json
{
  "error": "Arquivo do modelo de parecer não encontrado."
}
```

#### 500 Internal Server Error
```json
{
  "error": "Descrição do erro"
}
```

---

## Listar Modelos de Parecer

### Endpoint
```
GET /saude/parecer/modelo
```

### Autenticação
**Obrigatório** - Bearer Token (JWT)

```http
Authorization: Bearer <seu_token_jwt>
```

### Descrição
Retorna os registros armazenados na tabela `modelo_documento` sem incluir o conteúdo binário da coluna `documento`. A resposta contém somente os metadados do modelo para não sobrecarregar a consulta.

### Exemplo de requisição
```bash
curl -X GET "http://localhost:8000/saude/parecer/modelo" \
  -H "Authorization: Bearer <seu_token_jwt>"
```

### Resposta com sucesso (200 OK)
```json
[
  {
    "id": 1,
    "descricao": "Modelo de avaliação inicial",
    "extensao": "odt",
    "created_at": "2026-09-30 10:00:00",
    "updated_at": "2026-09-30 10:00:00"
  },
  {
    "id": 2,
    "descricao": "Modelo de parecer final",
    "extensao": "docx",
    "created_at": "2026-09-29 15:30:00",
    "updated_at": "2026-09-29 15:30:00"
  }
]
```

### Respostas de erro

#### 401 Unauthorized - Sem autenticação
```json
{
  "error": "Token de autenticação não informado"
}
```

#### 500 Internal Server Error
```json
{
  "error": "Descrição do erro"
}
```

---

## Criar Modelo de Parecer

### Endpoint
```
POST /saude/parecer/modelo
```

### Autenticação
**Obrigatório** - Bearer Token (JWT)

```http
Authorization: Bearer <seu_token_jwt>
```

### Descrição
Cria um novo modelo de parecer na tabela `modelo_documento` com a descrição informada e o arquivo enviado pelo cliente, armazenado na coluna `documento`. O arquivo deve estar no formato `.odt` ou `.docx`.

### Content-Type
```http
Content-Type: multipart/form-data
```

### Requisição
```text
multipart/form-data
descricao: Modelo de avaliação inicial
arquivo: <arquivo.odt>
```

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `descricao` | string | Sim | Descrição do modelo de parecer. Deve ser preenchida e ter até 128 caracteres |
| `arquivo` | file | Sim | Arquivo do modelo no formato `.odt` ou `.docx` |

### Exemplo de requisição
```bash
curl -X POST "http://localhost:8000/saude/parecer/modelo" \
  -H "Authorization: Bearer <seu_token_jwt>" \
  -F "descricao=Modelo de avaliação inicial" \
  -F "arquivo=@/caminho/para/modelo.odt"
```

### Resposta com sucesso (201 Created)
```json
{
  "success": true,
  "message": "Modelo de parecer salvo com sucesso",
  "modelo": {
    "id": 1
  }
}
```

### Respostas de erro

#### 400 Bad Request - Arquivo inválido
```json
{
  "success": false,
  "error": "Formato do arquivo inválido. Envie um arquivo .odt ou .docx."
}
```

#### 401 Unauthorized - Sem autenticação
```json
{
  "error": "Token de autenticação não informado"
}
```

#### 500 Internal Server Error
```json
{
  "success": false,
  "error": "Descrição do erro"
}
```

---

## Observações

- A rota utiliza o mesmo padrão de autenticação da API e exige que o cliente envie um JWT válido.
- A listagem de modelos retorna apenas metadados e não inclui a coluna `documento` de `modelo_documento` para evitar payload pesado.
- Os registros são lidos diretamente da tabela `modelo_documento`; o conteúdo binário é obtido pela rota `GET /saude/parecer/modelo/{id}/file`.

---

## Pareceres Médicos do Paciente

As rotas abaixo exigem JWT e permissão de acesso ao módulo Saúde. No cliente web, o JWT é enviado pelo cookie de autenticação.

### Listar especialidades do usuário autenticado

```http
GET /saude/parecer/especialidades
```

Retorna somente as especialidades vinculadas ao funcionário da pessoa autenticada.

```json
[{"id": 1, "descricao": "Fisioterapia"}]
```

### Listar pareceres do paciente

```http
GET /saude/parecer/atendido/{idAtendido}
```

Retorna os metadados dos pareceres com documento disponível, ordenados por `data DESC, id DESC`. O binário não é incluído na resposta.

```json
[
  {
    "id": 12,
    "data": "2026-12-02 14:30:00",
    "nome": "Ana",
    "sobrenome": "Silva",
    "especialidade": "Fisioterapia"
  }
]
```

### Baixar parecer

```http
GET /saude/parecer/{id}/file
```

Retorna os bytes PDF com `Content-Type: application/pdf` e `Content-Disposition` para download. Retorna `404` quando o parecer ou o documento não existe.

### Criar parecer

```http
POST /saude/parecer
Content-Type: application/json
```

```json
{
  "id_atendido": 25,
  "id_saude_especialidade": 1,
  "id_modelo_documento": 3,
  "documento_html": "<!doctype html><html><head><style>p { color: #333; }</style></head><body><p>Parecer...</p></body></html>"
}
```

`id_modelo_documento` pode ser `null` ou omitido quando o conteúdo for escrito sem importar um modelo. O modelo informado precisa estar disponível ao usuário autenticado. A API confere o vínculo da especialidade com o especialista autenticado, converte o HTML/CSS para PDF usando LibreOffice e armazena o binário em `saude_parecer.documento`.

Sucesso (`201 Created`):

```json
{"success": true, "id": 12, "message": "Parecer salvo com sucesso."}
```

Erros retornam JSON com `success: false` e `error`; os códigos incluem `400` para dados inválidos, `403` para especialidade/modelo sem vínculo e `500` ou `504` quando a conversão falha ou excede o tempo limite. O executável `libreoffice` deve estar acessível no `PATH` do processo PHP.

---

## Modelos de avaliação

Todas as rotas abaixo exigem autenticação JWT e permissão de acesso ao módulo de Saúde.

### Listar modelos

```http
GET /saude/avaliacoes/modelo
```

Retorna todos os modelos, ativos ou inativos, com perguntas e opções:

```json
[
  {
    "id": 8,
    "description": "Acompanhamento",
    "created_at": "2026-12-01 10:00:00",
    "updated_at": "2026-12-01 10:00:00",
    "active": true,
    "id_funcionario": 12,
    "questions": [
      {
        "id": 21,
        "description": "Como está se sentindo?",
        "created_at": "2026-12-01 10:00:00",
        "updated_at": "2026-12-01 10:00:00",
        "type": "Optativa",
        "options": [
          {"id": 31, "description": "Bem"},
          {"id": 32, "description": "Regular"}
        ]
      }
    ]
  }
]
```

### Consultar modelo

```http
GET /saude/avaliacoes/modelo/{id}
```

Retorna um modelo no formato acima, incluindo `questions` e `options`. Retorna `404` se o modelo não existir.

### Criar modelo

```http
POST /saude/avaliacoes/modelo
Content-Type: application/json
```

```json
{
  "description": "Acompanhamento",
  "active": true,
  "questions": [
    {
      "description": "Como está se sentindo?",
      "type": "Optativa",
      "options": ["Bem", "Regular"]
    },
    {
      "description": "Observações",
      "type": "Discursiva"
    }
  ]
}
```

`description` é obrigatório e limitado a 128 caracteres. `active` é opcional (padrão `true`). `questions` deve ser uma lista; cada pergunta exige `description` e `type`, que aceita `Likert`, `Optativa` ou `Discursiva`. Perguntas `Optativa` exigem uma lista `options` de textos não vazios; nos outros tipos, `options` deve ser omitido ou vazio. `id_funcionario` é derivado do usuário autenticado e não deve ser enviado.

Sucesso (`201 Created`):

```json
{
  "success": true,
  "data": {
    "id": 8,
    "description": "Acompanhamento",
    "created_at": "2026-12-01 10:00:00",
    "updated_at": "2026-12-01 10:00:00",
    "active": true,
    "id_funcionario": 12,
    "questions": [
      {
        "id": 21,
        "description": "Como está se sentindo?",
        "created_at": "2026-12-01 10:00:00",
        "updated_at": "2026-12-01 10:00:00",
        "type": "Optativa",
        "options": [
          {"id": 31, "description": "Bem"},
          {"id": 32, "description": "Regular"}
        ]
      },
      {
        "id": 22,
        "description": "Observações",
        "created_at": "2026-12-01 10:00:00",
        "updated_at": "2026-12-01 10:00:00",
        "type": "Discursiva",
        "options": []
      }
    ]
  }
}
```

### Atualizar modelo

```http
PUT /saude/avaliacoes/modelo/{id}
Content-Type: application/json
```

Recebe `description` e a lista completa `questions`, com o mesmo formato do POST. `active` é opcional; se omitido, mantém seu valor atual. A lista enviada substitui as perguntas e opções existentes quando houver mudança; IDs são gerados pela API e não devem ser enviados. Se o modelo já tiver avaliações ou respostas vinculadas às perguntas, uma alteração na lista retorna `409 Conflict`; alterações de descrição/status sem modificar perguntas continuam permitidas.

Sucesso (`200 OK`) retorna `{"success": true, "data": <modelo atualizado>}`. Modelo inexistente retorna `404`.

### Alterar somente o status do modelo

```http
PATCH /saude/avaliacoes/modelo/{id}
Content-Type: application/json
```

O corpo deve conter exclusivamente `active` como booleano JSON. Esta operação altera somente o status, sem exigir nem modificar a descrição, perguntas ou opções:

```json
{"active": false}
```

Sucesso (`200 OK`):

```json
{
  "success": true,
  "id": 8,
  "active": false,
  "message": "Status do modelo de avaliação atualizado com sucesso."
}
```

Retorna `400` se `active` estiver ausente, não for booleano ou houver outros campos no corpo, e `404` se o modelo não existir.

### Excluir modelo

```http
DELETE /saude/avaliacoes/modelo/{id}
```

Exclui fisicamente o modelo e as perguntas/opções sem histórico associado. Se houver avaliações ou respostas vinculadas, retorna `409 Conflict` sem apagar dados históricos. Sucesso (`200 OK`):

```json
{"success": true, "message": "Modelo de avaliação excluído com sucesso."}
```
