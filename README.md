# PicPay Simplificado — API de Transferências

API REST para simulação de transferências entre usuários comuns e lojistas, aplicando regras de negócio essenciais (saldo, perfil do pagador e autorização externa) com segurança transacional e entrega assíncrona de notificações via fila.

## Visão Geral

Este projeto simula um fluxo real de transferências: um usuário comum (pagador) transfere um valor para outro usuário (recebedor). Lojistas **podem receber**, mas **não podem pagar**. Antes de concluir a transferência, o sistema consulta um autorizador externo. Para evitar inconsistências (ex.: saldo negativo por concorrência), a operação usa transação e bloqueio no banco.

### Funcionalidades

- Valida saldo antes de permitir a transferência;
- Bloqueia lojista como pagador;
- Consulta autorizador externo antes de efetivar;
- Executa transação + _lock_ no banco (evita saldo negativo sob concorrência);
- Dispara _job_ de notificação em fila, com tentativas (_attempts_) e controle de status.

## Tecnologias Utilizadas

- [Laravel](https://laravel.com/docs) — Framework PHP para API REST e regras de negócio.
- [MySQL](https://dev.mysql.com/doc/) — Banco de dados relacional para persistência de usuários, transferências e notificações.
- [Nginx](https://nginx.org/en/docs/) — Servidor web/reverso para servir a aplicação e encaminhar para o PHP-FPM.
- [PHP-FPM](https://www.php.net/manual/en/install.fpm.php) — Processador de requisições PHP.
- [Redis](https://redis.io/docs/latest/) — Backend de fila para processamento assíncrono de _jobs_.
- [Pest](https://pestphp.com/docs/installation) — Framework de testes automatizados.

## Como rodar

### Pré-requisitos

1. [Docker](https://docs.docker.com/get-docker/) e [Docker Compose](https://docs.docker.com/compose/) instalados.
2. Linux/macOS (ou WSL2 no Windows).
3. Portas livres no host (ex.: 80/8080 conforme seu `docker-compose`).

### Instalação

1. Instale as dependências / crie o projeto Laravel (exemplo usando imagem do Composer):

```bash
docker run --rm   -u "$(id -u):$(id -g)"   -v "$(pwd):/app"   -w /app   laravelsail/php84-composer:latest   bash -c "composer global require laravel/installer && /tmp/composer/vendor/bin/laravel new your-project-name"
```

> Observação: se você já tem o repositório pronto, basta pular a criação do projeto e executar `composer install` via Sail.

### Subindo o ambiente

2. Suba os containers:

```bash
./vendor/bin/sail up -d --build
```

3. Rode as migrações e popularize o banco de dados (_seed_):

```bash
./vendor/bin/sail artisan migrate --seed
```

4. Consuma a fila de _jobs_:

```bash
./vendor/bin/sail artisan queue:work
```

### Executando testes

5. Rode os testes:

```bash
./vendor/bin/sail pest
```

## Endpoints Disponíveis

> Padrão: todos os endpoints abaixo assumem base `/api`.

- `POST /api/transfers` — Criar transferência
- `GET /api/transfers/{id}` — Buscar transferência por ID
- `GET /api/transfers/{id}/notification` — Buscar notificação da transferência
- `GET /api/users/{id}` — Buscar usuário por ID

## Definições de tipos

### User.type

- `Usuario` — Usuário comum (pode pagar e receber).
- `Lojista` — Lojista (pode receber, **não pode pagar**).

### Transfer.status (valores sugeridos)

> Ajuste aos valores reais do seu Enum/coluna no banco.

- `Completa` — Transferência concluída.
- `Pendente` — Transferência criada, aguardando autorização/processamento.
- `Falhou` — Transferência não concluída por erro (autorização, saldo, etc.).

### Notification.status (valores sugeridos)

- `Pendente` — Notificação ainda não enviada.
- `Enviado` — Notificação enviada com sucesso.
- `Falhou` — Todas as tentativas falharam (ex.: após N _attempts_).

---

# Endpoint principal: Transferência

## Método
`POST`

## URL
`/api/transfers`

## Descrição
Cria uma transferência entre dois usuários. Valida regras de negócio (saldo, perfil do pagador e autorização externa) e executa a operação com transação e bloqueio para evitar saldo negativo por concorrência.

### Request

```json
{
  "value": 100.0,
  "payer": 4,
  "payee": 15
}
```

### Validações

- `payer` e `payee` devem existir no banco de dados;
- `payer` deve ser diferente de `payee`;
- `value` deve ser maior que zero;
- Lojista **não pode realizar transferências** como pagador;
- Saldo do `payer` deve ser suficiente;
- Antes de efetivar, chama autorizador externo (GET).

### Respostas possíveis

#### 201 Created (sucesso)

```json
{
  "data": {
    "value": "1.00",
    "pagador": "Marcelo Janke",
    "recebedor": "Leroy Merlin",
    "status": "Completa"
  }
}
```

#### 422 Unprocessable Entity
Payload inválido e/ou saldo insuficiente.

> Exemplo (formato comum do Laravel):

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "value": ["O valor deve ser maior que zero."]
  }
}
```

#### 403 Forbidden
Lojista tentando pagar **ou** transação não autorizada pelo autorizador externo.

```json
{
  "message": "Transação não autorizada."
}
```

#### 500 Internal Server Error
Erro inesperado.

---

# Buscar transferência por ID

## Método
`GET`

## URL
`/api/transfers/{id}`

## Descrição
Busca uma transferência pelo ID.

### Regras

- O `id` deve existir no banco de dados.

### Respostas possíveis

#### 200 OK

```json
{
  "data": {
    "value": "900.00",
    "pagador": "Marcelo Janke",
    "recebedor": "Leroy Merlin",
    "status": "Completa"
  }
}
```

#### 404 Not Found
Quando o `id` não existe.

```json
{
  "message": "No query results for model [App\\Models\\Transfer] 344"
}
```

---

# Buscar notificação da transferência

## Método
`GET`

## URL
`/api/transfers/{id}/notification`

## Descrição
Retorna o status da notificação associada à transferência, incluindo quantidade de tentativas.

### Regras

- O `id` da transferência deve existir.

### Respostas possíveis

#### 200 OK

```json
{
  "data": {
    "transfer": {
      "value": "900.00",
      "pagador": "Marcelo Janke",
      "recebedor": "Leroy Merlin",
      "status": "Completa"
    },
    "tentativas": 1,
    "status": "Enviado"
  }
}
```

#### 404 Not Found
Quando o `id` da transferência não existe.

```json
{
  "message": "No query results for model [App\\Models\\Transfer] 344"
}
```

#### 422 Unprocessable Entity (opcional)
Caso exista transferência mas não exista notificação relacionada (depende da sua regra/implementação).

---

# Buscar usuário

## Método
`GET`

## URL
`/api/users/{id}`

## Descrição
Busca um usuário pelo ID.

### Regras

- O `id` do usuário deve existir.

### Respostas possíveis

#### 200 OK

```json
{
  "data": {
    "name": "Marcelo Janke",
    "email": "marcelojanke@socorro.meu.deus",
    "type": "Usuario",
    "wallet_balance": "82.00"
  }
}
```

#### 404 Not Found

```json
{
  "message": "No query results for model [App\\Models\\User] 4"
}
```