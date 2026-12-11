# GundimSystem Unificado

O cadastro de **Clientes** agora é a tela única para o cadastro usado pelas locações e para a API REST de Pessoas.

## Cadastro unificado
- `clientes.php` concentra nome, CPF, RG, genitora, telefone e e-mail.
- As regras de validação da API continuam valendo para nome, CPF, RG e genitora.
- Criar, editar e excluir em `clientes.php` mantém `clientes` e `pessoas` sincronizados.
- A API `/api/pessoas` também cria, atualiza e remove o cliente correspondente.
- A tela separada `pessoas.php` foi removida do menu para evitar dois cadastros diferentes.

## API
- `GET /api/health`
- `GET /api/pessoas`
- `GET /api/pessoas/{id}`
- `POST /api/pessoas`
- `PUT /api/pessoas/{id}`
- `DELETE /api/pessoas/{id}`

## Docker
```powershell
docker compose down
docker compose up -d --build
docker compose ps
```

A aplicação usa `http://localhost:8081`.
