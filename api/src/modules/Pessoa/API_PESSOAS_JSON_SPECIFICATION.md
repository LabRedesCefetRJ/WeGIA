# API Pessoa - Especificação JSON

## Visão Geral

Documentação completa das endpoints e formatos JSON para o módulo de Pessoa na WeGIA API.

### Respostas de erro do servidor (5xx)

Todas as rotas retornam uma mensagem genérica para status HTTP entre 500 e 599. Esse formato prevalece sobre exemplos específicos de erro 5xx apresentados abaixo:

```json
{
  "success": false,
  "error": "Ocorreu um erro interno. Tente novamente mais tarde."
}
```

Os detalhes técnicos da falha são registrados em `api/logs/api.log` e não são enviados ao cliente.

---

## Verificar Pessoa Homônima

### Endpoint
```
GET /pessoas/homonimo/{fullname}
```

### Autenticação
**Não requer autenticação.**

### Descrição
Verifica se existe no repositório uma pessoa cujo nome completo, formado pela concatenação de `nome` e `sobrenome`, corresponde ao valor informado.

A comparação ignora diferenças entre maiúsculas e minúsculas, acentos e espaços extras entre as palavras. O endpoint não retorna dados da pessoa.

### Parâmetro de rota

| Parâmetro | Tipo | Obrigatório | Descrição |
|-----------|------|-------------|-----------|
| `fullname` | String | Sim | Nome completo, com espaços codificados como `%20` quando necessário |

### Exemplo de requisição
```bash
curl -X GET "http://localhost:8000/pessoas/homonimo/Jo%C3%A3o%20da%20Silva"
```

### Resposta com sucesso (200 OK)
```json
{
  "exists": true
}
```

### Respostas de erro

#### 400 Bad Request - Nome inválido
```json
{
  "error": "O nome completo deve ser informado."
}
```

#### 404 Not Found - Homônimo não encontrado
```json
{
  "error": "Homônimo não encontrado"
}
```

#### 5xx - Erro de execução
```json
{
  "error": "Descrição do erro"
}
```

---

## 1. Atualizar Perfil do Usuário

### Endpoint
```
PUT /pessoas/profile
```

### Autenticação
**Obrigatório** - Bearer Token (JWT)

```
Authorization: Bearer <seu_token_jwt>
```

### Descrição
Atualiza os dados pessoais e de endereço do perfil de um usuário autenticado. Apenas o proprietário dos dados pode fazer alterações em seu próprio perfil.

### Request Body

```json
{
  "id": 1,
  "nome": "João",
  "sobrenome": "Silva",
  "cpf": "123.456.789-10",
  "data_nascimento": "1990-05-15",
  "sexo": "M",
  "telefone": "(11) 98765-4321",
  "email": "joao.silva@example.com",
  "endereco": {
    "cep": "01001-000",
    "estado": "SP",
    "cidade": "São Paulo",
    "bairro": "Sé",
    "logradouro": "Praça da Sé",
    "numero": "100",
    "complemento": "Apto 12"
  }
}
```

### Campos

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `id` | Integer | Sim | ID da pessoa a ser atualizada (deve ser igual ao ID do usuário autenticado) |
| `nome` | String | Sim | Primeiro nome da pessoa (máx. 255 caracteres) |
| `sobrenome` | String | Sim | Sobrenome da pessoa (máx. 255 caracteres) |
| `cpf` | String | Sim | CPF válido (com ou sem formatação: XXX.XXX.XXX-XX ou XXXXXXXXXXX) |
| `data_nascimento` | String | Não | Data de nascimento no formato `YYYY-MM-DD` |
| `sexo` | String | Não | Sexo da pessoa (ex: "M", "F", "O") |
| `telefone` | String | Não | Telefone de contato com formatação (ex: "(11) 98765-4321") |
| `email` | String | Não | Endereço de e-mail válido |
| `endereco` | Object | Não | Dados de endereço salvos na tabela `pessoa` |

Nota: para compatibilidade, os campos de endereço também podem ser enviados no nível raiz do JSON (`cep`, `estado`, `cidade`, `bairro`, `logradouro`, `numero`, `complemento`).

### Campos de `endereco`

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `cep` | String | Não | CEP do endereço |
| `estado` | String | Não | UF do endereço |
| `cidade` | String | Não | Cidade |
| `bairro` | String | Não | Bairro |
| `logradouro` | String | Não | Logradouro |
| `numero` | String | Não | Número do endereço |
| `complemento` | String | Não | Complemento do endereço |

### Resposta com Sucesso (200 OK)

```json
{
  "message": "Perfil atualizado com sucesso",
  "data": {
    "id": 1,
    "nome": "João",
    "sobrenome": "Silva",
    "cpf": "123.456.789-10",
    "data_nascimento": "1990-05-15",
    "sexo": "M",
    "telefone": "(11) 98765-4321",
    "email": "joao.silva@example.com",
    "endereco": {
      "logradouro": "Praça da Sé",
      "numero": "100",
      "complemento": "Apto 12",
      "bairro": "Sé",
      "cidade": "São Paulo",
      "estado": "SP",
      "cep": "01001-000"
    }
  }
}
```

### Respostas de Erro

#### 400 Bad Request - Campos Obrigatórios Faltando
```json
{
  "error": "Campos obrigatórios faltando: nome, sobrenome, cpf"
}
```

#### 400 Bad Request - Data Inválida
```json
{
  "error": "Formato de data inválido. Use: YYYY-MM-DD"
}
```

#### 400 Bad Request - CPF Inválido
```json
{
  "error": "CPF inválido"
}
```

#### 401 Unauthorized - Sem Autenticação
```json
{
  "error": "Usuário não autenticado"
}
```

#### 403 Forbidden - Sem Permissão
```json
{
  "error": "Você não tem permissão para editar este perfil"
}
```

Nota: Um usuário não pode editar o perfil de outro usuário. Se o `id` fornecido for diferente do ID do usuário autenticado, a requisição será rejeitada com status 403.

#### 404 Not Found - Usuário Não Encontrado
```json
{
  "error": "Pessoa não encontrada"
}
```

#### 400 Bad Request - Endereço Inválido
```json
{
  "error": "O campo endereco deve ser um objeto JSON"
}
```

#### 500 Internal Server Error
```json
{
  "error": "Erro ao atualizar pessoa"
}
```

---

## 2. Atualizar Foto de Perfil

### Endpoint
```
POST /pessoas/profile/photo
```

### Autenticação
**Obrigatório** - Bearer Token (JWT)

```
Authorization: Bearer <seu_token_jwt>
```

### Descrição
Atualiza a foto de perfil do usuário autenticado. Apenas o proprietário do perfil pode alterar sua própria imagem.

### Request
- Content-Type: `multipart/form-data`
- Campos:
  - `id` (Integer, opcional) — deve ser igual ao ID do usuário autenticado quando presente.
  - `photo` (File, obrigatório) — arquivo de imagem enviado no formulário.

### Campos

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `id` | Integer | Não | ID da pessoa que recebe a foto; quando informado, deve coincidir com o usuário autenticado |
| `photo` | File | Sim | Arquivo da foto de perfil a ser enviada |

### Resposta com Sucesso (200 OK)

```json
{
  "message": "Foto de perfil atualizada com sucesso"
}
```

### Respostas de Erro

#### 400 Bad Request - Nenhuma foto enviada
```json
{
  "error": "Nenhuma foto enviada"
}
```

#### 400 Bad Request - Erro ao enviar a foto
```json
{
  "error": "Erro ao enviar a foto"
}
```

#### 401 Unauthorized - Sem Autenticação
```json
{
  "error": "Usuário não autenticado"
}
```

#### 403 Forbidden - Sem Permissão
```json
{
  "error": "Você não tem permissão para editar este perfil"
}
```

#### 404 Not Found - Usuário Não Encontrado
```json
{
  "error": "Pessoa não encontrada"
}
```

#### 500 Internal Server Error
```json
{
  "error": "Erro ao atualizar pessoa"
}
```

### Exemplo de Uso cURL

```bash
curl -X POST http://localhost:8000/pessoas/profile/photo \
  -H "Authorization: Bearer seu_token_jwt_aqui" \
  -F "photo=@/caminho/para/foto.jpg" \
  -F "id=1"
```

## 3. Obter Foto de Perfil

### Endpoint
```
GET /pessoas/{id}/profile/photo
```

### Autenticação
**Obrigatório** - Bearer Token (JWT)

```
Authorization: Bearer <seu_token_jwt>
```

### Descrição
Retorna a foto de perfil do usuário autenticado identificado por `id`. O usuário só pode acessar a própria foto de perfil.

### Parâmetros
- `id` (Integer, obrigatório) — ID da pessoa cujo perfil está sendo solicitado.

### Resposta
- `200 OK` — corpo da resposta contém os bytes da imagem.
- Headers de resposta:
  - `Content-Type`: tipo MIME da imagem (`image/jpeg`, `image/png`, etc.)
  - `Content-Length`: tamanho da imagem em bytes
  - `Content-Disposition`: `inline`

### Resposta com Sucesso (200 OK)
- Corpo: imagem de perfil em bytes
- Exemplo de headers:
  - `Content-Type: image/jpeg`
  - `Content-Disposition: inline`

### Respostas de Erro

#### 401 Unauthorized - Sem Autenticação
```json
{
  "error": "Usuário não autenticado"
}
```

#### 403 Forbidden - Sem Permissão
```json
{
  "error": "Você não tem permissão para acessar esta foto de perfil"
}
```

#### 404 Not Found - Foto de perfil não encontrada
```json
{
  "error": "Foto de perfil não encontrada"
}
```

#### 500 Internal Server Error
```json
{
  "error": "Erro ao recuperar foto de perfil"
}
```

### Exemplo de Uso cURL

```bash
curl -X GET http://localhost:8000/pessoas/1/profile/photo \
  -H "Authorization: Bearer seu_token_jwt_aqui" \
  --output foto_perfil.jpg
```

## 4. Modelos de Dados

### Pessoa

```typescript
interface Pessoa {
  id?: number;
  nome: string;
  sobrenome: string;
  cpf: string;
  data_nascimento?: string; // Format: YYYY-MM-DD
  sexo?: string;
  telefone?: string;
  email?: string;
  endereco?: Endereco;
}
```

### Endereco

```typescript
interface Endereco {
  id?: number;
  logradouro?: string;
  numero?: string;
  complemento?: string;
  bairro?: string;
  cidade?: string;
  estado?: string;
  cep?: string;
}
```

---

## 5. Validações

### Validação de CPF
- O CPF é validado usando o algoritmo oficial de check-digit
- Aceita formatação: `XXX.XXX.XXX-XX` ou `XXXXXXXXXXX`
- CPF é normalizado automaticamente durante o armazenamento

### Validação de Email
- Email deve ser um endereço válido (validação básica)

### Validação de Data de Nascimento
- Formato obrigatório: `YYYY-MM-DD`
- Exemplo: `1990-05-15`

### Validação de Telefone
- Aceita diferentes formatos
- Recomendado: `(XX) 9XXXX-XXXX` para celular ou `(XX) XXXX-XXXX` para fixo

### Validação de Endereço
- O objeto `endereco` deve ser JSON válido quando informado
- Os campos podem ser enviados parcialmente; apenas os informados são atualizados na tabela `pessoa`

---

## 6. Exemplos de Uso

### cURL

```bash
curl -X PUT http://localhost:8000/pessoas/profile \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer seu_token_jwt_aqui" \
  -d '{
    "id": 1,
    "nome": "João",
    "sobrenome": "Silva",
    "cpf": "123.456.789-10",
    "data_nascimento": "1990-05-15",
    "sexo": "M",
    "telefone": "(11) 98765-4321",
    "email": "joao.silva@example.com",
    "endereco": {
      "cep": "01001-000",
      "estado": "SP",
      "cidade": "São Paulo",
      "bairro": "Sé",
      "logradouro": "Praça da Sé",
      "numero": "100",
      "complemento": "Apto 12"
    }
  }'
```

### JavaScript/Fetch

```javascript
const token = 'seu_token_jwt_aqui';
const userId = 1;

const dadosAtualizados = {
  id: userId,
  nome: "João",
  sobrenome: "Silva",
  cpf: "123.456.789-10",
  data_nascimento: "1990-05-15",
  sexo: "M",
  telefone: "(11) 98765-4321",
  email: "joao.silva@example.com",
  endereco: {
    cep: "01001-000",
    estado: "SP",
    cidade: "São Paulo",
    bairro: "Sé",
    logradouro: "Praça da Sé",
    numero: "100",
    complemento: "Apto 12"
  }
};

fetch('http://localhost:8000/pessoas/profile', {
  method: 'PUT',
  headers: {
    'Content-Type': 'application/json',
    'Authorization': `Bearer ${token}`
  },
  body: JSON.stringify(dadosAtualizados)
})
  .then(response => response.json())
  .then(data => console.log(data))
  .catch(error => console.error('Erro:', error));
```

### Python/Requests

```python
import requests
import json

token = 'seu_token_jwt_aqui'
user_id = 1

headers = {
    'Content-Type': 'application/json',
    'Authorization': f'Bearer {token}'
}

dados = {
    'id': user_id,
    'nome': 'João',
    'sobrenome': 'Silva',
    'cpf': '123.456.789-10',
    'data_nascimento': '1990-05-15',
    'sexo': 'M',
    'telefone': '(11) 98765-4321',
    'email': 'joao.silva@example.com',
    'endereco': {
        'cep': '01001-000',
        'estado': 'SP',
        'cidade': 'São Paulo',
        'bairro': 'Sé',
        'logradouro': 'Praça da Sé',
        'numero': '100',
        'complemento': 'Apto 12'
    }
}

response = requests.put(
    'http://localhost:8000/pessoas/profile',
    headers=headers,
    json=dados
)

print(response.status_code)
print(response.json())
```

---

## 7. Segurança e Permissões

### Autenticação (AuthMiddleware)
- Todas as requisições para `/pessoas/profile` requerem um token JWT válido
- O token deve ser enviado no header `Authorization` com o prefixo `Bearer `
- O ID do usuário é extraído do claim `sub` do token JWT

### Autorização
- **Regra Principal**: Um usuário só pode atualizar seu próprio perfil
- Comparação: `user_id_do_token === id_na_requisicao`
- Se um usuário tentar editar o perfil de outro usuário, a requisição retorna **403 Forbidden**

### Dados Sensíveis
- CPF é normalizado antes do armazenamento
- As senhas não são modificáveis através desta rota (são gerenciadas através de outras rotas de autenticação)

---

## 8. Fluxo de Requisição

```
┌─────────────────────────────────────────────────────────┐
│ Cliente envia requisição PUT /pessoas/profile            │
│ com token JWT no header Authorization                   │
└──────────────────┬──────────────────────────────────────┘
                   │
                   ▼
┌─────────────────────────────────────────────────────────┐
│ AuthMiddleware valida o token JWT                       │
│ Extrai user_id do claim 'sub'                           │
└──────────────────┬──────────────────────────────────────┘
                   │
                   ▼
        ┌──────────────────────┐
        │ Token válido?        │
        └──┬───────────────┬───┘
           │ Não           │ Sim
           ▼               ▼
      (401 Error)  ┌──────────────────────┐
                   │ PessoaController     │
                   │ recebe a requisição  │
                   └──────┬───────────────┘
                          │
                          ▼
                   ┌──────────────────────┐
                   │ Valida permissão:    │
                   │ user_id == body.id?  │
                   └──┬───────────────┬───┘
                      │ Não           │ Sim
                      ▼               ▼
                 (403 Error)   ┌────────────────────┐
                               │ Valida campos      │
                               │ obrigatórios       │
                               └──┬────────────┬────┘
                                  │ Faltando   │ OK
                                  ▼            ▼
                             (400 Error)  ┌──────────────────┐
                                          │ PessoaService    │
                                          │ atualizarPessoa()│
                                          └──┬───────────────┘
                                             │
                                             ▼
                                  ┌────────────────────┐
                                  │ PessoaRepository   │
                                  │ update()           │
                                  └──┬────────────────┘
                                     │
                                     ▼
                                ┌─────────────┐
                                │ BD: UPDATE  │
                                │ pessoa      │
                                └──┬──────────┘
                                   │
                                   ▼
                            ┌──────────────────┐
                            │ (200 Success)    │
                            │ com dados        │
                            │ atualizados      │
                            └──────────────────┘
```

---

## 9. Status HTTP

| Status | Descrição |
|--------|-----------|
| `200` | Sucesso - Perfil atualizado com sucesso |
| `400` | Bad Request - Dados inválidos ou incompletos |
| `401` | Unauthorized - Token ausente ou inválido |
| `403` | Forbidden - Usuário não tem permissão para editar este perfil |
| `404` | Not Found - Pessoa não encontrada |
| `500` | Internal Server Error - Erro no servidor |

---

## 10. Estrutura de Código

### Hierarquia de Arquivos
```
api/src/modules/Pessoa/
├── Pessoa.php                    (Entity/Model)
├── PessoaController.php          (Controller)
├── PessoaService.php             (Service/Business Logic)
├── PessoaRepository.php          (Data Access)
├── Endereco.php                  (Related Entity)
└── ...

api/contracts/services/
└── PessoaServiceInterface.php    (Interface)

api/modules/Auth/
├── AuthMiddleware.php            (Authentication)
└── ...
```

### Fluxo de Dados
1. **Request** → PessoaController
2. **Validação** → PessoaController
3. **Permissão** → PessoaController
4. **Negócio** → PessoaService
5. **Persistência** → PessoaRepository
6. **Banco de Dados** → MySQL
7. **Response** ← PessoaController

---

## 11. Tabela de Banco de Dados

```sql
CREATE TABLE pessoa (
  id_pessoa INT PRIMARY KEY AUTO_INCREMENT,
  nome VARCHAR(255) NOT NULL,
  sobrenome VARCHAR(255) NOT NULL,
  cpf VARCHAR(14) NOT NULL UNIQUE,
  data_nascimento DATE,
  sexo CHAR(1),
  telefone VARCHAR(20),
  email VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

---

## 12. Notas Importantes

- **Imutabilidade do CPF**: O CPF é um identificador único e não deve ser alterado após a criação da pessoa
- **Validação de Dados**: Todos os dados são validados tanto no controller quanto no serviço
- **Normalização**: CPF é normalizado automaticamente (formatação padronizada)
- **Permissões Granulares**: A validação de permissão ocorre no controller para evitar chamadas desnecessárias ao banco de dados
- **Tratamento de Erros**: Todos os erros retornam mensagens JSON estruturadas com status HTTP apropriados

---

## 13. Changelog

| Data | Versão | Alteração |
|------|--------|-----------|
| 2026-09-09 | 1.1 | Adicionado endpoint público de verificação de homônimos |
| 2026-06-10 | 1.0 | Documentação inicial da API de Pessoa |

---

## 14. Contato e Suporte

Para questões sobre esta API, consulte a documentação principal do projeto WeGIA ou entre em contato com a equipe de desenvolvimento.
