# Backend Laravel CRUD

[![CI](https://github.com/Jwfelinto/Backend-Laravel-CRUD/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/Jwfelinto/Backend-Laravel-CRUD/actions/workflows/ci.yml)

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>


Este projeto é uma API desenvolvida em Laravel para gerenciamento de **Projetos** de energia solar, com funcionalidades
CRUD (Create, Read, Update, Delete). Ele segue uma arquitetura baseada em **Service**, **Repository** e **Interface**,
garantindo uma separação clara das responsabilidades e um código mais organizado.

## Requisitos

- PHP 8.4+
- Composer
- MySQL
- Docker
- Postman (para testar as rotas da API)

## Instalação

1. Clone o repositório:

```bash
git clone https://github.com/Jwfelinto/Backend-Laravel-CRUD.git
```

2. Instale as dependências:

```bash
composer install
```

3. Configure o arquivo `.env` com as informações do banco de dados:

```bash
cp .env.example .env
php artisan key:generate
```

4. Use o seguinte comando para iniciar o ambiente de desenvolvimento usando o Docker:

```bash
 docker-compose up --build -d
```

5. Acesse o container:

```bash
 docker compose exec app bash
 ```

6. Execute as migrations e seeders para configurar o banco de dados:

```bash
php artisan migrate --seed
```

O seeder cria um usuário **administrador** (veja `database/seeders/UserSeeder.php`). Como não há cadastro público, é com ele que as demais contas são criadas. Troque a senha dele fora do ambiente local.

7. (Opcional) Para a limpeza diária de tokens expirados, rode o agendador do Laravel. Em produção, use uma entrada de cron `* * * * * php artisan schedule:run`; em desenvolvimento:

```bash
php artisan schedule:work
```

## Autenticação e autorização

A API usa tokens do **Laravel Sanctum**:

1. `POST /api/login` com `email` e `password` devolve um `access_token`, o `token_type` (`Bearer`) e o `expires_at`.
2. As demais rotas exigem o header `Authorization: Bearer <token>`.
3. `POST /api/logout` revoga o token atual. Um novo login revoga os tokens anteriores do usuário.

**Proteções:**

- **Expiração:** os tokens expiram em 24 horas. Ajuste em minutos com `SANCTUM_TOKEN_EXPIRATION` (`0` desliga). Os expirados são apagados diariamente pelo agendador.
- **Limite de requisições:**
  - login: 5 tentativas por minuto por e-mail + IP;
  - demais rotas: 60 requisições por minuto por usuário (ou por IP, sem login).
  - Ao estourar o limite, a resposta é `429` com o header `Retry-After`.
- **Paginação:** as listagens aceitam `?pagination=N`, com padrão 10 e máximo 100 por página (`0` equivale ao máximo).
- **Filtros:** os filtros das listagens são validados (por exemplo, datas no formato `AAAA-MM-DD` e `?tools=1,2,3`). Valores inválidos recebem `422` com o campo apontado.

**Papéis:** usuários são comuns ou administradores (`is_admin`). Clientes, projetos e as tabelas de apoio são compartilhados entre todos os usuários autenticados. As contas seguem a `UserPolicy`:

| Ação | Rota | Quem pode |
|---|---|---|
| Listar usuários | `GET /api/usuarios` | admin |
| Criar usuário | `POST /api/usuarios` | admin (não há cadastro público) |
| Ver usuário | `GET /api/usuarios/{id}` | admin, ou o próprio usuário |
| Editar usuário | `PUT /api/usuarios/{id}` | admin, ou o próprio usuário |
| Apagar usuário | `DELETE /api/usuarios/{id}` | admin, exceto a própria conta |
| Alterar `is_admin` | campo em `POST`/`PUT /api/usuarios` | admin, exceto na própria conta |

Ações não permitidas recebem `403`. Requisições sem token válido recebem `401`.

## Estrutura do Projeto

- **App/Services**: Contém as regras de negócio e lógica de aplicação.
- **App/Repositories**: Responsável pela comunicação com o banco de dados, utilizando o padrão Repository.
- **App/Interfaces**: Define contratos para os repositórios.
- **App/Http/Controllers**: Controladores responsáveis por manipular as requisições e respostas da API.
- **App/Models**: Definição das entidades e relacionamentos do banco de dados.
- **App/Policies**: Regras de autorização (quem pode fazer o quê com cada recurso).

## Testes

A suíte usa **SQLite em memória** por padrão, então roda em qualquer máquina com PHP, sem Docker:

```bash
composer test
```

- **`tests/Feature`**: testes de ponta a ponta via HTTP (rotas, validação, autenticação com Sanctum, filtros e regras de negócio), cada um com banco limpo (`RefreshDatabase`).
- **`tests/Unit`**: testes dos services isolados, com os repositórios substituídos por mocks (sem HTTP e sem banco).

Para rodar a mesma suíte no **MySQL**, basta sobrescrever a conexão por variáveis de ambiente. Por exemplo, dentro do container (use um banco separado, como `77-sol-testing`, porque os testes recriam as tabelas a cada execução):

```bash
DB_CONNECTION=mysql DB_HOST=mysql DB_DATABASE=77-sol-testing php artisan test
```

### Estilo de código

O código segue o preset `laravel` do [Pint](https://laravel.com/docs/pint):

```bash
composer lint    # verifica, como no CI
composer format  # corrige
```

### Integração contínua

O [GitHub Actions](.github/workflows/ci.yml) roda em todo pull request e em pushes para `master` e `develop`:

- **Pint** (`--test`) e **`composer audit`**, que falha se alguma dependência tiver vulnerabilidade conhecida;
- a **suíte completa no PHP 8.4**, em matriz com **SQLite** e **MySQL 8**.

## Licença

Este projeto está licenciado sob a licença MIT.
