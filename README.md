# PicPay Simplificado

API REST simples para simular o fluxo de **transferência entre usuários** (comum/lojista), com:
- validação de saldo
- bloqueio de lojista como pagador
- consulta a **autorizador externo** antes de efetivar
- transação + lock no banco (evita saldo negativo em concorrência)
- disparo de **job de notificação** (fila), com tentativas (`attempts`) e status

---

## Stack

- Laravel
- MySQL 
- Nginx 
- PHP-FPM 
- Redis para filas
- Pest

## Como rodar 

### instalar as dependencias

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/app" \
    -w /app \
    laravelsail/php84-composer:latest \
    bash -c "composer global require laravel/installer && /tmp/composer/vendor/bin/laravel new your-project-name"

```

### Subir containers
```bash
./vendor/bin/sail up -d --build
```

### Rodar migrations e popular o banco de dados
```bash
./vendor/bin/sail artisan migrate --seed
```
### Consumir a fila de jobs
```bash
./vendor/bin/sail artisan queue:work
```

### rodar os testes
```bash
./vendor/bin/sail pest
```

# Endpoint principal: Transferência
## POST /api/transfer

### Request

```json
{
  "value": 100.0,
  "payer": 4,
  "payee": 15
}
```

### Validacoes
- payer e payee devem existir 

- payer != payee

- value > 0 

- lojista não pode reralizar transferencia 

- saldo do payer deve ser suficiente 

- antes de efetivar, chama autorizador externo (GET) 


### Resposta (sucesso)

### 201 Created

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

### Erros comuns

 - 422 Unprocessable Entity: payload inválido / saldo insuficiente

 - 403 Forbidden: lojista tentando pagar / não autorizado

 - 500: erro inesperado

## GET /transfers/{id}
 - endpoint para buscar a transferencia pelo id

 ### Regra
  - o id deve existir

### Resposta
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

## GET /transfers/{id}/notification
 - endpoint para buscar a notificacao da transferencia

 ### Regra
  - o id da transferencia deve existir

### Resposta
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