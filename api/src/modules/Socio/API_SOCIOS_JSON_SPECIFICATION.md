# Especificação JSON - Rotas de Sócios

Documento de referência dos JSONs esperados de requisição e resposta para as rotas do módulo de Sócios da API WeGIA.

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

## 1. POST `/socios/register`

Registra um novo sócio no sistema. Se a pessoa com o CPF fornecido já existe, utiliza-a para criar o sócio. Caso contrário, cria uma nova pessoa e depois o sócio.

### Requisição
```json
{
  "nome": "João",
  "sobrenome": "Silva",
  "cpf": "12345678901",
  "email": "joao@example.com",
  "dataNascimento": "1990-05-15",
  "sexo": "M",
  "telefone": "11987654321",
  "inicioContribuicao": "2024-01-01",
  "valorMensalidade": 50.00,
  "status": 1,
  "autoStatusContribuicao": true,
  "autoRenovation": false,
  "idSocioTipo": 0,
  "uuid": "019f7118-9242-70ba-b2d5-54a360512623"
}
```

| Campo | Tipo | Obrigatório | Padrão | Descrição |
|-------|------|-------------|--------|-----------|
| `nome` | string | Sim | - | Nome do sócio |
| `sobrenome` | string | Sim | - | Sobrenome do sócio |
| `cpf` | string | Sim | - | CPF (única forma de identificação para busca de pessoa existente) |
| `email` | string | Sim* | - | Email do sócio (obrigatório para envio do código de verificação) |
| `dataNascimento` | string (ISO 8601) | Não | null | Data de nascimento no formato YYYY-MM-DD |
| `sexo` | string | Não | null | Sexo (ex: M, F) |
| `telefone` | string | Não | null | Telefone de contato |
| `inicioContribuicao` | string (ISO 8601) | Sim | - | Data de início da contribuição no formato YYYY-MM-DD |
| `valorMensalidade` | float | Não | 10.00 | Valor da mensalidade em reais |
| `status` | integer | Não | 1 | Status do sócio (1 = ativo) |
| `autoStatusContribuicao` | boolean | Não | true | Atualizar status automaticamente conforme contribuição |
| `idSocioTipo` | integer | Não | 0 | ID do tipo de sócio |
| `autoRenovation` | boolean | Não | false | Habilita a geração e o envio automático de um novo carnê de 12 parcelas após o vencimento final do carnê atual. Clientes que omitirem o campo mantêm o comportamento padrão (desativado). |
| `uuid` | string | Não | null | UUID v7 do sócio em formato textual |

O campo `autoRenovation` é aceito somente na criação e não altera a estrutura das respostas existentes desta rota.

### Resposta - 201 Created (Sucesso)
```json
{
  "socio": {
    "id": 1,
    "pessoa": {
      "id": 1,
      "nome": "João",
      "sobrenome": "Silva",
      "cpf": "12345678901",
      "email": "joao@example.com",
      "dataNascimento": "1990-05-15",
      "sexo": "M",
      "telefone": "11987654321"
    },
    "inicioContribuicao": "2024-01-01",
    "valorMensalidade": 50.00,
    "status": 1,
    "autoStatusContribuicao": true,
    "idSocioTipo": 0
  },
  "email_verification": {
    "success": true,
    "message": "Code sent successfully to joao@example.com",
    "validity_minutes": 15
  }
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `socio` | object | Objeto contendo os dados do sócio criado |
| `socio.id` | integer | ID único do sócio |
| `socio.pessoa` | object | Dados da pessoa associada ao sócio |
| `email_verification` | object | Resultado do envio do código de verificação |
| `email_verification.success` | boolean | Se o código foi enviado com sucesso |
| `email_verification.message` | string | Mensagem descritiva do resultado |
| `email_verification.validity_minutes` | integer | Validade do código em minutos |

### Resposta - 400 Bad Request (Email Ausente)
```json
{
  "error": "Pessoa deve possuir um e-mail para registro de sócio."
}
```

### Resposta - 500 Internal Server Error
```json
{
  "error": "Mensagem de erro detalhada | Código do erro"
}
```

---

## 2. GET `/socios/exists/{cpf}`

Verifica se um sócio existe no sistema pelo CPF.

### Parâmetros
- **cpf** (path parameter, obrigatório): CPF do sócio a verificar

### Resposta - 200 OK (Sócio Existe)
```json
{
  "exists": true,
  "hasEmail": true,
  "censuredEmail": "j*******va@gmail.com"
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `exists` | boolean | Indica se o sócio existe |
| `hasEmail` | boolean | Indica se a pessoa associada possui email cadastrado |
| `censuredEmail` | string \| null | E-mail cadastrado parcialmente censurado, exibindo a primeira letra, as duas últimas antes do `@` e o domínio completo. Enviado somente quando `hasEmail` for `true` |

### Resposta - 404 Not Found (Sócio Não Existe)
```json
{
  "exists": false,
  "hasEmail": true,
  "censuredEmail": "j*******va@gmail.com",
  "message": "Sócio não localizado."
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `exists` | boolean | Sempre `false` |
| `hasEmail` | boolean | Indica se a pessoa associada possui email cadastrado |
| `censuredEmail` | string \| null | E-mail cadastrado parcialmente censurado, enviado somente quando `hasEmail` for `true` |
| `message` | string | Mensagem descritiva do resultado |

### Resposta - 500 Internal Server Error
```json
{
  "error": "Mensagem de erro detalhada | Código do erro"
}
```

---

## 3. GET `/socios/support-contact`

Obtém o contato de suporte da instituição.

### Parâmetros
Nenhum

### Resposta - 200 OK
```json
{
  "contact": "contato@instituicao.com.br"
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `contact` | string | Email ou dados de contato para suporte |

> Compatibilidade retroativa: versões anteriores da API podem retornar o mesmo valor no campo com typo `contatct`. Clientes novos devem usar `contact` e aceitar `contatct` como fallback.

### Resposta - 404 Not Found
```json
{
  "message": "Contato de suporte não localizado."
}
```

### Resposta - 500 Internal Server Error
```json
{
  "error": "Mensagem de erro detalhada | Código do erro"
}
```

---

## 4. GET `/socios/verify-code`

Envia um novo código de verificação para o e-mail cadastrado do sócio. Qualquer código anterior será automaticamente invalidado.

### Parâmetros
- **cpf** (query parameter, obrigatório): CPF do sócio para o qual enviar o código de verificação

### Exemplos de Requisição
```
GET /socios/verify-code?cpf=12345678901
```

### Resposta - 200 OK (Código Enviado com Sucesso)
```json
{
  "success": true,
  "message": "Code sent successfully to joao@example.com",
  "validity_minutes": 15
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `success` | boolean | Indica se o código foi enviado com sucesso |
| `message` | string | Mensagem descritiva do resultado |
| `validity_minutes` | integer | Validade do código em minutos |

### Resposta - 400 Bad Request (CPF Ausente)
```json
{
  "success": false,
  "message": "CPF é obrigatório"
}
```

### Resposta - 400 Bad Request (CPF Inválido)
```json
{
  "success": false,
  "message": "CPF inválido."
}
```

### Resposta - 400 Bad Request (Sócio Sem Email)
```json
{
  "success": false,
  "message": "Sócio não possui e-mail cadastrado"
}
```

### Resposta - 404 Not Found (Sócio Não Encontrado)
```json
{
  "success": false,
  "message": "Pessoa não localizada."
}
```

### Resposta - 429 Too Many Requests (Limite de Envio Atingido)
Retornada quando o sócio já pediu um código há menos de 60 segundos ou já recebeu 5 códigos na última hora. Nenhum e-mail é enviado e o código anterior continua válido.
```json
{
  "success": false,
  "rate_limited": true,
  "message": "Muitos pedidos de código. Aguarde alguns minutos e tente novamente."
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `success` | boolean | Sempre `false` |
| `rate_limited` | boolean | Sempre `true`; identifica que a recusa foi por limite de envio |
| `message` | string | Mensagem descritiva para exibir ao usuário |

O cliente deve aguardar antes de pedir um novo código (ao menos 60 segundos; até 1 hora se o limite por hora foi atingido) e pode usar o código mais recente já recebido por e-mail, se ainda estiver dentro da validade.

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "error": "Mensagem de erro detalhada",
  "code": 500
}
```

---

## 5. POST `/socios/verify-code`

Valida um código de verificação enviado por email.

### Requisição
```json
{
  "cpf": "12345678901",
  "code": "123456"
}
```

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `cpf` | string | Sim | CPF do sócio |
| `code` | string | Sim | Código de verificação com 6 dígitos |

### Resposta - 200 OK (Código Válido)
```json
{
  "success": true,
  "message": "Code is valid"
}
```

### Resposta - 400 Bad Request (Código Inválido ou Expirado)
```json
{
  "success": false,
  "message": "Invalid or expired code"
}
```

### Resposta - 400 Bad Request (Parâmetros Ausentes)
```json
{
  "success": false,
  "message": "CPF e código são obrigatórios"
}
```

### Resposta - 400 Bad Request (Formato de Código Inválido)
```json
{
  "success": false,
  "message": "Code must contain 6 digits"
}
```

### Resposta - 404 Not Found (Sócio Não Encontrado)
```json
{
  "success": false,
  "message": "Sócio não localizado"
}
```

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "error": "Mensagem de erro detalhada",
  "code": 500
}
```

---

## 6. GET `/socios/{uuid}/validar_beneficios`

Valida a situação do sócio pelo UUID v7 armazenado em binário no banco e retorna os dados necessários para a liberação de benefícios de parceiros institucionais e para exibição do resumo na página pública.

### Parâmetros
- **uuid** (path parameter, obrigatório): UUID v7 do sócio em formato textual

### Exemplo de Requisição
```
GET /socios/018f3c30-3c0f-7b3f-8a53-b7b8a9f3f2f1/validar_beneficios
```

### Resposta - 200 OK
```json
{
  "nome": "João",
  "sobrenome": "Silva",
  "email": "joao@example.com",
  "telefone": "11987654321",
  "foto": "data:image/jpeg;base64,/9j/4AAQSkZJRgABAQ...",
  "dataNascimento": "15/**/**90",
  "cpf": "***.***.***-01",
  "dataReferenciaContribuicao": "2024-01-01",
  "dataUltimaContribuicao": "2024-06-15",
  "benefit_points": 12
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `nome` | string | Nome do sócio |
| `sobrenome` | string | Sobrenome do sócio |
| `email` | string \| null | E-mail cadastrado do sócio, sem censura, para exibição no resumo público |
| `telefone` | string \| null | Telefone cadastrado do sócio, sem censura, para exibição no resumo público |
| `foto` | string \| null | Foto de perfil do sócio em formato `data:image/...;base64,...` |
| `dataNascimento` | string \| null | Data de nascimento parcialmente censurada, exibindo apenas o dia e os dois últimos dígitos do ano |
| `cpf` | string \| null | CPF parcialmente censurado, exibindo apenas os dois últimos dígitos |
| `dataReferenciaContribuicao` | string \| null | Data de referência da contribuição do sócio no formato `YYYY-MM-DD` |
| `dataUltimaContribuicao` | string \| null | Data da última contribuição paga no formato `YYYY-MM-DD` |
| `benefit_points` | integer | Total de pontos de benefício calculados para o sócio |

### Resposta - 400 Bad Request
```json
{
  "message": "UUID inválido."
}
```

Se o UUID estiver em formato válido, mas não for v7, a resposta de erro será:
```json
{
  "message": "UUID v7 inválido."
}
```

### Resposta - 404 Not Found
```json
{
  "message": "Sócio não localizado."
}
```

### Resposta - 500 Internal Server Error
```json
{
  "error": "Mensagem de erro detalhada | Código do erro"
}
```

---

## 7. POST `/socios/alter-password`

Altera a senha de um sócio utilizando um código de verificação.

### Requisição
```json
{
  "cpf": "12345678901",
  "senha": "novasenha123",
  "confirmacao_senha": "novasenha123",
  "codigo_verificacao": "123456"
}
```

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `cpf` | string | Sim | CPF do sócio |
| `senha` | string | Sim | Nova senha |
| `confirmacao_senha` | string | Sim | Confirmação da nova senha |
| `codigo_verificacao` | string | Sim | Código de verificação com 6 dígitos |

### Resposta - 200 OK (Senha Alterada com Sucesso)
```json
{
  "success": true,
  "message": "Password altered successfully"
}
```

### Resposta - 400 Bad Request (Senhas Não Correspondem)
```json
{
  "success": false,
  "message": "Passwords do not match"
}
```

### Resposta - 400 Bad Request (Código Inválido ou Expirado)
```json
{
  "success": false,
  "message": "Invalid or expired code"
}
```

### Resposta - 400 Bad Request (Parâmetros Ausentes)
```json
{
  "success": false,
  "message": "cpf, senha, confirmacao_senha e codigo_verificacao são obrigatórios"
}
```

### Resposta - 400 Bad Request (Pessoa Não Encontrada)
```json
{
  "success": false,
  "message": "Pessoa not found for the given socio ID"
}
```

### Resposta - 400 Bad Request (Erro ao Atualizar Senha)
```json
{
  "success": false,
  "message": "Error updating password: Mensagem de erro específico"
}
```

### Resposta - 400 Bad Request (Erro ao Marcar Código como Usado)
```json
{
  "success": false,
  "message": "Password updated but error marking code as used: Mensagem de erro específico"
}
```

### Resposta - 404 Not Found (Sócio Não Encontrado)
```json
{
  "success": false,
  "message": "Sócio não localizado"
}
```

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "error": "Mensagem de erro detalhada",
  "code": 500
}
```

---

## 8. GET `/socios/{cpf}`

Retorna os dados de um sócio específico pelo CPF. Requer autenticação via token JWT. O usuário autenticado só pode acessar seus próprios dados.

### Parâmetros
- **cpf** (path parameter, obrigatório): CPF do sócio a buscar
- **Authorization** (header, obrigatório): Token JWT no formato `Bearer <token>`

### Exemplos de Requisição
```
GET /socios/12345678901
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...
```

### Resposta - 200 OK (Sócio Encontrado)
```json
{
  "id": 1,
  "pessoa": {
    "id": 1,
    "nome": "João",
    "sobrenome": "Silva",
    "cpf": "12345678901",
    "email": "joao@example.com",
    "dataNascimento": "1990-05-15",
    "sexo": "M",
    "telefone": "11987654321"
  },
  "inicioContribuicao": "2024-01-01",
  "valorMensalidade": 50.00,
  "status": 1,
  "autoStatusContribuicao": true,
  "idSocioTipo": 0,
  "uuid": "019f7118-9242-70ba-b2d5-54a360512623"
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `id` | integer | ID único do sócio |
| `pessoa` | object | Dados da pessoa associada ao sócio |
| `inicioContribuicao` | string | Data de início da contribuição (YYYY-MM-DD) |
| `valorMensalidade` | float | Valor da mensalidade em reais |
| `status` | integer | Status do sócio |
| `autoStatusContribuicao` | boolean | Atualiza status automaticamente conforme contribuição |
| `idSocioTipo` | integer | ID do tipo de sócio |
| `uuid` | string \| null | UUID v7 do sócio em formato textual |

### Resposta - 401 Unauthorized (Token Não Fornecido)
```json
{
  "error": "Token inválido"
}
```

### Resposta - 403 Forbidden (Acesso Negado)
```json
{
  "error": "Acesso negado. Você não tem permissão para acessar os dados de outro sócio."
}
```

### Resposta - 404 Not Found (Sócio Não Encontrado)
```json
{
  "message": "Sócio não localizado."
}
```

### Resposta - 500 Internal Server Error
```json
{
  "error": "Mensagem de erro detalhada | Código do erro"
}
```

---

## 9. POST `/socios/parceiros`

Cadastra um novo parceiro institucional no sistema, criando primeiro uma pessoa jurídica e depois o registro de sócio parceiro. Requer autenticação via token JWT e permissão de acesso ao recurso de sócios.

### Parâmetros
- **Authorization** (header, obrigatório): Token JWT no formato `Bearer <token>`
- **Content-Type** (header, obrigatório): `application/json`

### Requisição
```json
{
  "cnpj": "12345678000195",
  "razao_social": "Empresa Exemplo LTDA",
  "email": "contato@empresa.com.br",
  "telefone": "1133334444",
  "endereco": {
    "cep": "01000-000",
    "estado": "SP",
    "cidade": "São Paulo",
    "bairro": "Centro",
    "logradouro": "Rua Exemplo",
    "numero": "100",
    "complemento": "Sala 1"
  },
  "localizacao": "São Paulo - SP",
  "divulgacao": "Presencial",
  "id_setor": 1,
  "descricao": "Descreva os benefícios da parceria"
}
```

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `cnpj` | string | Sim | CNPJ da instituição parceiro |
| `razao_social` | string | Sim | Razão social da instituição |
| `email` | string | Não | E-mail de contato |
| `telefone` | string | Não | Telefone de contato |
| `endereco` | object | Não | Objeto com dados de endereço |
| `localizacao` | string | Não | Localização do parceiro |
| `divulgacao` | string | Não | Forma de divulgação |
| `id_setor` | integer | Sim | ID do setor institucional do parceiro |
| `descricao` | string | Não | Descrição da parceria |

### Resposta - 201 Created (Sucesso)
```json
{
  "success": true,
  "socio_parceiro": {
    "id": 1,
    "id_setor": 1
  }
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `success` | boolean | Indica sucesso do cadastro |
| `socio_parceiro` | object | Resultado do registro do parceiro |
| `socio_parceiro.id` | integer | ID do parceiro institucional criado |
| `socio_parceiro.id_setor` | integer | ID do setor associado ao parceiro |

### Resposta - 400 Bad Request (Dados Obrigatórios Ausentes)
```json
{
  "success": false,
  "message": "CNPJ, razão social e setor válido são obrigatórios"
}
```

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "error": "Mensagem de erro detalhada",
  "code": 500
}
```

---

## 10. GET `/socios/parceiros`

Lista os parceiros institucionais cadastrados no sistema. Opcionalmente, permite filtrar os resultados por setor.

### Parâmetros
- **id_setor** (query parameter, opcional): ID positivo do setor pelo qual os parceiros serão filtrados

### Requisição
Não há corpo de requisição.

Exemplos:
```text
GET /socios/parceiros
GET /socios/parceiros?id_setor=1
```

### Resposta - 200 OK
```json
{
  "success": true,
  "socio_parceiros": [
    {
      "id": 1,
      "id_pessoa": 10,
      "id_setor": 1,
      "ativo": 1,
      "divulgacao": "Presencial",
      "localizacao": "São Paulo - SP",
      "descricao": "Descrição da parceria",
      "setor_nome": "Educação",
      "setor_descricao": "Instituições e serviços relacionados à educação",
      "razao_social": "Empresa Exemplo LTDA",
      "cnpj": "12345678000195",
      "telefone": "1133334444",
      "email": "contato@empresa.com.br",
      "cep": "01000-000",
      "estado": "SP",
      "cidade": "São Paulo",
      "bairro": "Centro",
      "logradouro": "Rua Exemplo",
      "numero_endereco": "100",
      "complemento": "Sala 1"
    }
  ]
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `success` | boolean | Indica que a listagem foi concluída com sucesso |
| `socio_parceiros` | array<object> | Lista de parceiros institucionais cadastrados |
| `socio_parceiros[].id` | integer | ID do registro do parceiro na tabela de parceiros institucionais |
| `socio_parceiros[].id_pessoa` | integer | ID da pessoa jurídica vinculada ao parceiro |
| `socio_parceiros[].id_setor` | integer | ID do setor institucional do parceiro |
| `socio_parceiros[].setor_nome` | string | Nome do setor institucional do parceiro |
| `socio_parceiros[].setor_descricao` | string \| null | Descrição do setor institucional do parceiro |
| `socio_parceiros[].ativo` | integer | Indica se o parceiro está ativo (`1`) ou inativo (`0`) |
| `socio_parceiros[].divulgacao` | string | Forma de divulgação do parceiro |
| `descricao` | string | Descrição da parceria |
| `socio_parceiros[].localizacao` | string | Localização informada para o parceiro |
| `socio_parceiros[].razao_social` | string | Razão social da pessoa jurídica cadastrada |
| `socio_parceiros[].cnpj` | string | CNPJ do parceiro, armazenado no campo `cpf` da tabela `pessoa` |
| `socio_parceiros[].telefone` | string | Telefone de contato |
| `socio_parceiros[].email` | string | E-mail de contato |
| `socio_parceiros[].cep` | string | CEP do endereço cadastrado |
| `socio_parceiros[].estado` | string | Estado do endereço cadastrado |
| `socio_parceiros[].cidade` | string | Cidade do endereço cadastrado |
| `socio_parceiros[].bairro` | string | Bairro do endereço cadastrado |
| `socio_parceiros[].logradouro` | string | Logradouro do endereço cadastrado |
| `socio_parceiros[].numero_endereco` | string | Número do endereço cadastrado |
| `socio_parceiros[].complemento` | string | Complemento do endereço cadastrado |

Quando `id_setor` for informado, somente parceiros vinculados ao setor indicado serão retornados. Sem filtro, todos os parceiros serão retornados.

### Resposta - 400 Bad Request (Filtro Inválido)
```json
{
  "success": false,
  "message": "O parâmetro id_setor deve ser um inteiro positivo"
}
```

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "error": "Mensagem de erro detalhada",
  "code": 500
}
```

---

## 11. PUT `/socios/parceiros`

Atualiza os dados cadastrais de um parceiro institucional.

### Parâmetros
- **Authorization** (header, obrigatório): Token JWT no formato `Bearer <token>`
- **Content-Type** (header, obrigatório): `application/json`

### Requisição
```json
{
  "id_socio_parceiro": 1,
  "razao_social": "Empresa Exemplo LTDA",
  "cnpj": "12345678000195",
  "telefone": "1133334444",
  "email": "contato@empresa.com.br",
  "endereco": {
    "cep": "01000-000",
    "estado": "SP",
    "cidade": "São Paulo",
    "bairro": "Centro",
    "logradouro": "Rua Exemplo",
    "numero_endereco": "100",
    "complemento": "Sala 1"
  },
  "localizacao": "São Paulo - SP",
  "divulgacao": "Presencial",
  "id_setor": 1,
  "descricao": "Descreva os benefícios da parceria"
}
```

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `id_socio_parceiro` | integer | Sim | ID do parceiro institucional |
| `razao_social` | string | Não | Razão social da pessoa jurídica associada |
| `cnpj` | string | Não | CNPJ da pessoa jurídica associada |
| `telefone` | string | Não | Telefone de contato |
| `email` | string | Não | E-mail de contato |
| `endereco` | object | Não | Objeto com os dados de endereço da pessoa jurídica |
| `endereco.cep` | string | Não | CEP do endereço |
| `endereco.estado` | string | Não | Estado do endereço |
| `endereco.cidade` | string | Não | Cidade do endereço |
| `endereco.bairro` | string | Não | Bairro do endereço |
| `endereco.logradouro` | string | Não | Logradouro do endereço |
| `endereco.numero_endereco` | string | Não | Número do endereço |
| `endereco.complemento` | string | Não | Complemento do endereço |
| `localizacao` | string | Não | Localização exibida do parceiro |
| `divulgacao` | string | Não | Forma de divulgação do parceiro |
| `id_setor` | integer | Não | ID do setor institucional do parceiro |
| `descricao` | string | Não | Descrição da parceria |

> Observação: o campo `numero` pode ser enviado dentro de `endereco` e será mapeado para `numero_endereco` durante a atualização.

### Resposta - 200 OK
```json
{
  "success": true,
  "message": "Socio parceiro updated successfully",
  "socio_parceiro": {
    "id": 1,
    "id_pessoa": 10,
    "id_setor": 1,
    "ativo": 1,
    "divulgacao": "Presencial",
    "localizacao": "São Paulo - SP",
    "descricao": "Descrição da parceria",
    "razao_social": "Empresa Exemplo LTDA",
    "cnpj": "12345678000195",
    "telefone": "1133334444",
    "email": "contato@empresa.com.br",
    "cep": "01000-000",
    "estado": "SP",
    "cidade": "São Paulo",
    "bairro": "Centro",
    "logradouro": "Rua Exemplo",
    "numero_endereco": "100",
    "complemento": "Sala 1"
  }
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `success` | boolean | Indica que a atualização foi concluída com sucesso |
| `message` | string | Mensagem descritiva do resultado |
| `socio_parceiro` | object | Dados atualizados do parceiro institucional |
| `socio_parceiro.id` | integer | ID do registro do parceiro |
| `socio_parceiro.id_pessoa` | integer | ID da pessoa jurídica vinculada |
| `socio_parceiro.id_setor` | integer | ID do setor institucional do parceiro |
| `socio_parceiro.ativo` | integer | Status atual do parceiro |
| `socio_parceiro.divulgacao` | string | Forma de divulgação do parceiro |
| `socio_parceiro.localizacao` | string | Localização do parceiro |
| `socio_parceiro.descricao` | string | Não | Descrição da parceria |
| `socio_parceiro.razao_social` | string | Razão social atualizada |
| `socio_parceiro.cnpj` | string | CNPJ atualizado |
| `socio_parceiro.telefone` | string | Telefone atualizado |
| `socio_parceiro.email` | string | E-mail atualizado |
| `socio_parceiro.cep` | string | CEP atualizado |
| `socio_parceiro.estado` | string | Estado atualizado |
| `socio_parceiro.cidade` | string | Cidade atualizada |
| `socio_parceiro.bairro` | string | Bairro atualizado |
| `socio_parceiro.logradouro` | string | Logradouro atualizado |
| `socio_parceiro.numero_endereco` | string | Número atualizado |
| `socio_parceiro.complemento` | string | Complemento atualizado |

### Resposta - 400 Bad Request
```json
{
  "success": false,
  "message": "ID do sócio parceiro é obrigatório"
}
```

### Resposta - 400 Bad Request (Nenhum Campo Informado)
```json
{
  "success": false,
  "message": "Informe ao menos um campo para atualização"
}
```

### Resposta - 404 Not Found
```json
{
  "success": false,
  "error": "Socio parceiro não localizado",
  "code": 404
}
```

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "error": "Mensagem de erro detalhada",
  "code": 500
}
```

---

## 12. PATCH `/socios/parceiros`

Atualiza o status de um parceiro institucional.

### Parâmetros
- **Authorization** (header, obrigatório): Token JWT no formato `Bearer <token>`
- **Content-Type** (header, obrigatório): `application/json`

### Requisição
```json
{
  "id_socio_parceiro": 1,
  "novo_status": 0
}
```

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `id_socio_parceiro` | integer | Sim | ID do registro em `socio_parceiro_institucional` |
| `novo_status` | integer | Sim | Novo status do parceiro, onde `1` representa ativo e `0` representa inativo |

### Resposta - 200 OK
```json
{
  "success": true,
  "message": "Status of socio parceiro updated successfully",
  "socio_parceiro": {
    "id": 1,
    "ativo": 0
  }
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `success` | boolean | Indica que a atualização foi concluída com sucesso |
| `message` | string | Mensagem descritiva do resultado |
| `socio_parceiro` | object | Resumo do parceiro atualizado |
| `socio_parceiro.id` | integer | ID do parceiro atualizado |
| `socio_parceiro.ativo` | integer | Novo valor do status persistido |

### Resposta - 400 Bad Request
```json
{
  "success": false,
  "message": "ID do sócio parceiro e novo status válidos são obrigatórios"
}
```

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "error": "Mensagem de erro detalhada",
  "code": 500
}
```

---

## 13. POST `/socios/parceiros/logo`

Realiza o upload da logo associada a um parceiro institucional.

### Parâmetros
- **Authorization** (header, obrigatório): Token JWT no formato `Bearer <token>`
- **Content-Type** (header, obrigatório): `multipart/form-data`

### Requisição
```text
multipart/form-data
logo: <arquivo de imagem>
id_socio_parceiro: 1
```

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `logo` | file | Sim | Arquivo de imagem a ser armazenado |
| `id_socio_parceiro` | integer | Sim | ID do parceiro institucional associado |

### Resposta - 200 OK
```json
{
  "success": true,
  "message": "Logo uploaded successfully.",
  "file_path": "http://<base-url>/socios/parceiros/logo/1"
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `success` | boolean | Indica que o upload foi concluído com sucesso |
| `message` | string | Mensagem descritiva do resultado |
| `file_path` | string | URL do recurso de imagem associado ao parceiro |

### Resposta - 400 Bad Request
```json
{
  "success": false,
  "message": "Erro ao fazer upload do arquivo de logo."
}
```

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "message": "Erro ao salvar o arquivo de logo."
}
```

---

## 14. POST `/socios/parceiros/setor`

Cadastra um setor para classificação de parceiros institucionais. Requer autenticação via token JWT e permissão de acesso ao recurso de sócios.

### Parâmetros
- **Authorization** (header, obrigatório): Token JWT no formato `Bearer <token>`
- **Content-Type** (header, obrigatório): `application/json`

### Requisição
```json
{
  "nome": "Educação",
  "descricao": "Instituições e serviços relacionados à educação"
}
```

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `nome` | string | Sim | Nome do setor. Após a remoção de espaços nas extremidades, não pode ser vazio e deve ter no máximo 255 caracteres |
| `descricao` | string | Não | Descrição do setor. Espaços nas extremidades são removidos; quando ausente ou vazia, é persistida como `null` |

### Resposta - 201 Created (Sucesso)
```json
{
  "success": true,
  "message": "Setor adicionado com sucesso",
  "socio_parceiro_setor": {
    "id": 1
  }
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `success` | boolean | Indica que o setor foi cadastrado com sucesso |
| `message` | string | Mensagem descritiva do resultado |
| `socio_parceiro_setor` | object | Resultado do cadastro do setor |
| `socio_parceiro_setor.id` | integer | ID do setor recém-criado |

### Resposta - 400 Bad Request (Nome Ausente ou Inválido)
```json
{
  "success": false,
  "message": "Nome do setor é obrigatório e deve ter no máximo 255 caracteres"
}
```

### Resposta - 403 Forbidden (Acesso Negado)
```json
{
  "error": "Usuário não possui permissão para acessar este recurso",
  "status": "forbidden"
}
```

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "message": "Não foi possível adicionar o setor"
}
```

Em caso de exceção, a resposta contém `success: false`, a mensagem em `error` e o código HTTP em `code`.

### Persistência
O setor é inserido na tabela `socio_parceiro_institucional_setor`. O campo `nome` é único; os campos `ativo`, `created_at` e `updated_at` usam os valores padrão definidos no banco de dados.

---

## 15. GET `/socios/parceiros/setor`

Lista os setores cadastrados para classificação de parceiros institucionais. Requer autenticação via token JWT, mas não utiliza o `SocioMiddleware` de permissão de recurso.

### Parâmetros
- **Authorization** (header, obrigatório): Token JWT no formato `Bearer <token>`

### Requisição
Não há parâmetros nem corpo de requisição.

### Resposta - 200 OK
```json
{
  "success": true,
  "socio_parceiro_setores": [
    {
      "id": 1,
      "nome": "Educação",
      "descricao": "Instituições e serviços relacionados à educação"
    }
  ]
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `success` | boolean | Indica que a consulta foi concluída |
| `socio_parceiro_setores` | array<object> | Lista de setores cadastrados |
| `socio_parceiro_setores[].id` | integer | ID do setor |
| `socio_parceiro_setores[].nome` | string | Nome do setor |
| `socio_parceiro_setores[].descricao` | string \| null | Descrição do setor, quando cadastrada |

Quando não houver setores cadastrados, `socio_parceiro_setores` será um array vazio.

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "message": "Não foi possível obter os setores"
}
```

Em caso de exceção, a resposta contém `success: false`, a mensagem em `error` e o código HTTP em `code`.

### Persistência
Os dados são consultados na tabela `socio_parceiro_institucional_setor` por meio dos campos `id`, `nome` e `descricao`.

---

## 16. GET `/socios/parceiros/{id}/logo`

Recupera a logo de um parceiro institucional em formato binário.

### Parâmetros
- **id** (path parameter, obrigatório): ID do parceiro institucional

### Resposta - 200 OK
Retorna o conteúdo da imagem com o tipo MIME correspondente (por exemplo, `image/png` ou `image/jpeg`).

### Resposta - 400 Bad Request
```json
{
  "success": false,
  "message": "ID do sócio parceiro é obrigatório"
}
```

### Resposta - 404 Not Found
```json
{
  "success": false,
  "message": "Logo do sócio parceiro não encontrada"
}
```

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "error": "Mensagem de erro detalhada",
  "code": 500
}
```

---

## 17. DELETE `/socios/parceiros/{id}`

Exclui um parceiro institucional.

### Parâmetros
- **Authorization** (header, obrigatório): Token JWT no formato `Bearer <token>`
- **Content-Type** (header, obrigatório): `application/json`

### Resposta - 200 OK
```json
{
  "success": true,
  "message": "Parceiro institucional deletado com sucesso."
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `success` | boolean | Indica que a exclusão foi concluída com sucesso |
| `message` | string | Mensagem descritiva do resultado |

### Resposta - 400 Bad Request
```json
{
  "success": false,
  "message": "ID do parceiro institucional é obrigatório"
}
```

### Resposta - 500 Internal Server Error
```json
{
  "success": false,
  "error": "Mensagem de erro detalhada",
  "code": 500
}
```

---

## 18. GET `/socios/{id}/beneficios`

Retorna a quantidade de pontos de benefício de um sócio específico. Requer autenticação via token JWT. O usuário autenticado só pode acessar os próprios benefícios.

### Parâmetros
- **id** (path parameter, obrigatório): ID do sócio
- **Authorization** (header, obrigatório): Token JWT no formato `Bearer <token>`

### Exemplos de Requisição
```
GET /socios/1/beneficios
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...
```

### Resposta - 200 OK
```json
{
  "benefit_points": 12
}
```

| Campo | Tipo | Descrição |
|-------|------|-----------|
| `benefit_points` | integer | Quantidade de pontos de benefício calculada para o sócio |

### Resposta - 403 Forbidden (Acesso Negado)
```json
{
  "error": "Acesso negado. Você não tem permissão para acessar os dados de outro sócio."
}
```

### Resposta - 500 Internal Server Error
```json
{
  "error": "Mensagem de erro detalhada | Código do erro"
}
```

---

## 19. PATCH `/socios/{id}/modalidade-contribuicao`

Atualiza a modalidade de contribuição do sócio, preservando a classificação de pessoa física/jurídica e a família de forma de pagamento já associadas ao cadastro. Requer token JWT válido. O próprio sócio pode atualizar seu cadastro; para atualizar o cadastro de outra pessoa, o usuário precisa ter acesso ao recurso de sócios validado pelo `SocioMiddleware`.

### Parâmetros
- **id** (path parameter, obrigatório): ID do sócio
- **Authorization** (header, obrigatório): Token JWT no formato `Bearer <token>`
- **modalidade** (JSON body, obrigatório): `casual`, `mensal`, `bimestral`, `trimestral` ou `semestral`

### Exemplo de Requisição
```http
PATCH /socios/1/modalidade-contribuicao
Authorization: Bearer <token>
Content-Type: application/json
```

```json
{
  "modalidade": "mensal"
}
```

### Resposta - 200 OK
```json
{
  "message": "Modalidade de contribuição atualizada com sucesso.",
  "idSocioTipo": 2
}
```

### Erros
- **400 Bad Request**: ID ou modalidade inválidos.
- **401 Unauthorized**: Token ausente ou inválido.
- **403 Forbidden**: Tentativa de atualizar outro sócio sem permissão do módulo de sócios.
- **404 Not Found**: Sócio não localizado.
- **500 Internal Server Error**: Falha inesperada ao atualizar a modalidade.

---

## Observações Gerais

1. **Autenticação das rotas de parceiros**: 
   - A rota POST `/socios/parceiros` exige um token JWT válido e permissão para o recurso de sócios.
   - A rota PUT `/socios/parceiros` exige um token JWT válido e permissão para o recurso de sócios.
   - A rota PATCH `/socios/parceiros` exige um token JWT válido e permissão para o recurso de sócios.
   - A rota POST `/socios/parceiros/setor` exige um token JWT válido e permissão para o recurso de sócios.
   - A rota GET `/socios/parceiros/setor` exige um token JWT válido, mas não exige a permissão de recurso verificada pelo `SocioMiddleware`.
   - A rota GET `/socios/parceiros` é pública e não exige autenticação.
   - Em ambiente de desenvolvimento, o teste da rota protegida deve ser feito com um usuário que tenha acesso ao recurso configurado no middleware.

2. **Validação de dados**:
   - O endpoint POST `/socios/parceiros` exige `cnpj`, `razao_social` e `id_setor` como campos mínimos.
   - O CNPJ é validado pela regra interna da API antes da criação da pessoa jurídica.
   - O `id_setor` deve ser um inteiro positivo existente na tabela de setores.
   - Na rota PUT `/socios/parceiros`, ao menos um campo editável deve ser enviado junto com `id_socio_parceiro`.

3. **Persistência**:
   - A rota cria uma pessoa jurídica e, em seguida, registra o cadastro na tabela de parceiros institucionais.
   - O valor de `idSocioBenefitRule` está atualmente fixado no repositório, então esse ponto deve ser revisado em uma segunda fase.
   - A rota POST `/socios/parceiros/setor` grava o setor na tabela `socio_parceiro_institucional_setor`, cujo campo `nome` possui restrição de unicidade.

1. **Content-Type**: Todas as respostas são em JSON com header `Content-Type: application/json`

2. **Autenticação**: 
   - A rota GET `/socios/{cpf}` requer autenticação via token JWT
   - O usuário autenticado só pode acessar seus próprios dados
   - Tentativas de acessar dados de outro sócio resultarão em erro 403 Forbidden

3. **Códigos de Verificação**: 
   - Formato: Sempre 6 dígitos
   - Validade: 15 minutos por padrão
   - Invalidação: Um novo código invalida todos os anteriores
   - Tentativas: Cada código pode ser conferido no máximo 5 vezes, somando as chamadas a POST `/socios/verify-code` e POST `/socios/alter-password`. Depois disso o código deixa de valer e a resposta é a mesma de código inválido ou expirado (400); é preciso pedir um novo código
   - Limite de envio: Um novo código só pode ser pedido 60 segundos após o anterior, e no máximo 5 códigos por hora por sócio. Acima disso, GET `/socios/verify-code` responde 429 Too Many Requests

4. **Tratamento de Erros**: 
   - Erros 400: Requisição mal formada ou validação falhou
   - Erros 403: Acesso negado (não autorizado para acessar o recurso)
   - Erros 404: Recurso não encontrado
   - Erros 429: Limite de pedidos de código de verificação atingido (GET `/socios/verify-code`); aguardar antes de tentar novamente
   - Erros 500: Erro interno do servidor

5. **Nota sobre Typos**: 
   - Campo `contatct` em `/socios/support-contact` existe apenas por compatibilidade retroativa e não deve ser usado como contrato principal

6. **Fluxo de Benefícios**:
   - Cliente chama GET `/socios/{id}/beneficios` com token JWT válido
   - O sistema valida se o `user_id` do token pertence ao sócio informado
   - O sistema busca as regras de benefício e calcula os pontos com base nas contribuições dentro da janela de análise
   - A resposta retorna o campo `benefit_points` com um valor inteiro

7. **Fluxo para Solicitar um Novo Código de Verificação**:
   - Cliente chama GET `/socios/verify-code?cpf=12345678901` para solicitar um novo código
   - O sistema valida o CPF, localiza o sócio e envia um novo código para seu email
   - Qualquer código anterior é automaticamente invalidado
   - O cliente pode usar o novo código para validar na rota POST `/socios/verify-code` ou para alterar senha na rota POST `/socios/alter-password`

8. **Fluxo Típico para Alterar Senha**:
   - Cliente chama GET `/socios/verify-code?cpf=12345678901` para solicitar um código de verificação
   - Cliente recebe o código por email
   - Cliente chama POST `/socios/verify-code` com o código para validá-lo (opcional, para confirmação prévia)
   - Cliente chama POST `/socios/alter-password` com a nova senha e o código de verificação
   - O sistema valida novamente o código e atualiza a senha

9. **Fluxo de Registro de Sócio**:
   - Cliente chama POST `/socios/register` com os dados do novo sócio
   - O sistema verifica se a pessoa (por CPF) já existe no banco; se não, cria uma nova
   - O sistema verifica se a pessoa tem email; se não, retorna erro 400
   - O sistema cria o sócio associado à pessoa
   - O sistema envia automaticamente um código de verificação por email (código com 6 dígitos, válido por 15 minutos)
   - A resposta inclui os dados do sócio criado e o resultado do envio do código de verificação

10. **Validação de CPF**:
   - O CPF é usado como identificador único para verificar se a pessoa já existe
   - Se a pessoa já existe, os dados de `nome`, `sobrenome` etc. fornecidos no request são ignorados

---

## 20. GET `/socios/configuration`

Lista as configurações do módulo de sócios. Requer autenticação JWT e permissão de acesso ao recurso de sócios.

### Resposta - 200 OK
```json
{
  "configurations": [
    {
      "id": 1,
      "type": "video_demonstration",
      "value": "https://www.youtube.com/embed/VIDEO_ID"
    }
  ]
}
```

Quando não houver configurações, `configurations` será um array vazio.

### Resposta - 401 Unauthorized / 403 Forbidden
As respostas seguem os formatos definidos pelos middlewares de autenticação e permissão.

## 21. POST `/socios/configuration`

Cria uma configuração do módulo de sócios. Requer autenticação JWT e permissão de acesso ao recurso de sócios.

### Requisição
```json
{
  "type": "video_demonstration",
  "value": "https://www.youtube.com/embed/VIDEO_ID"
}
```

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| `type` | string | Sim | Tipo de configuração. Atualmente, somente `video_demonstration` é aceito |
| `value` | string | Sim | URL HTTP ou HTTPS de incorporação, com até 512 caracteres |

### Resposta - 201 Created
```json
{
  "configuration": {
    "id": 1,
    "type": "video_demonstration",
    "value": "https://www.youtube.com/embed/VIDEO_ID"
  }
}
```

### Resposta - 400 Bad Request
Retornada quando os campos obrigatórios estiverem ausentes ou quando o tipo ou URL forem inválidos.

### Resposta - 409 Conflict
```json
{
  "error": "Já existe uma configuração para esse tipo."
}
```

## 22. PUT `/socios/configuration`

Atualiza uma configuração existente. Requer autenticação JWT e permissão de acesso ao recurso de sócios. O corpo usa os mesmos campos do POST; `type` identifica a configuração.

### Resposta - 200 OK
```json
{
  "configuration": {
    "id": 1,
    "type": "video_demonstration",
    "value": "https://www.youtube.com/embed/NEW_VIDEO_ID"
  }
}
```

### Resposta - 400 Bad Request / 404 Not Found
Retornada para campos ou URLs inválidos, ou quando não existir configuração com o tipo informado.

## 23. DELETE `/socios/configuration`

Remove uma configuração existente. Requer autenticação JWT e permissão de acesso ao recurso de sócios.

### Requisição
```json
{
  "type": "video_demonstration"
}
```

### Resposta - 200 OK
```json
{
  "message": "Configuração removida com sucesso."
}
```

### Resposta - 400 Bad Request / 404 Not Found
Retornada quando `type` estiver ausente ou inválido, ou quando a configuração não existir.

## 24. GET `/socios/video_demonstration`

Obtém publicamente a URL do vídeo de demonstração usada na página de formas de contribuição. Não requer autenticação.

### Resposta - 200 OK
```json
{
  "type": "video_demonstration",
  "value": "https://www.youtube.com/embed/VIDEO_ID"
}
```

Se o vídeo ainda não tiver sido configurado, `value` será `null`.

### Resposta - 500 Internal Server Error
```json
{
  "error": "Erro ao processar a configuração do sócio."
}
```

---

**Data de Geração**: 21 de maio de 2026  
**Versão API**: 1.1  
**Status**: Desenvolvimento
