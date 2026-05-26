---

## Funcionalidades implementadas

### Área pública
- Página inicial com eventos em destaque e estatísticas
- Listagem de todos os workshops
- Pesquisa por título, data e categoria
- Página de detalhes do evento com informação completa
- Barra de disponibilidade de vagas
- Registo de novos utilizadores
- Login e logout
- Interface totalmente responsiva (Bootstrap 5)

### Área do utilizador (precisa de login)
- Compra de bilhetes com botões +/- de quantidade
- Carrinho de compras (adicionar, ver, remover com modal de confirmação)
- Página de checkout com resumo da compra e método de pagamento
- Histórico de compras no perfil
- Edição de dados pessoais (nome, email, telemóvel)
- Alteração de password

### Painel de administração
- Dashboard com estatísticas (eventos, utilizadores, compras, receita)
- CRUD completo de workshops (criar, listar, editar, apagar)
- Upload de imagem para cada workshop
- Listagem de utilizadores com edição e remoção
- Visualização do histórico de compras por utilizador
- Listagem de todas as compras com filtros
- Gestão do estado das compras com botões Confirmar, Cancelar e Reverter

---

## Base de dados

4 tabelas principais:

- **users** — utilizadores registados (admins e users normais)
- **events** — workshops disponíveis
- **cart** — itens no carrinho (ainda não comprados)
- **purchases** — compras finalizadas com estado (pendente, confirmado, cancelado)

---

## Notas importantes

- As passwords são guardadas com password_hash() (bcrypt) — nunca em texto simples
- Uso mysqli_prepare() e mysqli_stmt_bind_param() em todas as queries para prevenir SQL injection
- Uso htmlspecialchars() em todos os dados que vêm do utilizador antes de mostrar no HTML
- As novas compras ficam com estado pendente por defeito — o administrador confirma manualmente
- O login e o registo estão na mesma página com tabs animadas

---

Projeto desenvolvido como trabalho final da formação Web Developer — Jorge Ferreira