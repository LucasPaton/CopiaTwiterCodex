# CodeConnect 🚀

> A modern, fast, and secure social network tailored for developers to share snippets, connect, and collaborate.

![CodeConnect Banner](assets/img/default_banner.jpg)

## 📌 Visão Geral

O **CodeConnect** é uma plataforma desenhada de desenvolvedores para desenvolvedores. Compartilhe seus snippets de código, acompanhe tendências (trending topics), troque mensagens e conecte-se com pessoas do mundo da tecnologia em uma interface focada em performance e usabilidade.

## ✨ Funcionalidades

- **Autenticação Segura**: Login e cadastro com senhas protegidas por hash.
- **Feed Interativo**: Acompanhe as postagens das pessoas que você segue ou explore novos conteúdos na aba "Para você".
- **Postagem de Snippets**: Compartilhe trechos de código com contador de caracteres ao vivo e suporte a imagens.
- **Interações**: Curta, comente, reposte (Retweet) e interaja com a comunidade.
- **Busca e Explorar**: Encontre novos *devs* e veja as tags em alta.
- **Mensagens Diretas**: Converse em tempo real.
- **Notificações**: Fique por dentro de interações, novos seguidores e curtidas.
- **Perfil Customizável**: Altere seu avatar, capa, biografia e link do GitHub.

## 🛠 Tecnologias Utilizadas

- **Front-end**: HTML5, Vanilla CSS (com variáveis modernas, Flexbox e Grid) e JavaScript puro (AJAX/Fetch API).
- **Back-end**: PHP Orientado a Objetos (PDO).
- **Banco de Dados**: MySQL / MariaDB.
- **Ícones**: Bootstrap Icons.

## ⚙️ Como Executar Localmente

### Pré-requisitos
- Um servidor web local como [XAMPP](https://www.apachefriends.org/index.html) ou [WAMP](https://www.wampserver.com/).
- PHP 8.0+
- MySQL/MariaDB.

### Passo a Passo

1. **Clone o repositório:**
   ```bash
   git clone git@github.com:LucasPaton/CopiaTwiterCodex.git
   cd CopiaTwiterCodex
   ```

2. **Configure o Banco de Dados:**
   - Abra o seu cliente MySQL (ex: phpMyAdmin).
   - Crie um banco de dados chamado `copiatwiterrs`.
   - Importe o arquivo de esquema `db_schema.sql` localizado na raiz do projeto.

3. **Configure as Credenciais (se necessário):**
   - O projeto utiliza credenciais padrão no arquivo `includes/Database.php` (usuário: `root`, senha: `root`).
   - Se o seu ambiente utilizar credenciais diferentes, atualize-as neste arquivo.

4. **Inicie o Servidor:**
   - Mova a pasta do projeto para o diretório de execução do seu servidor (ex: `htdocs` no XAMPP).
   - Acesse no navegador: `http://localhost/CopiaTwiterCodex`

## 👨‍💻 Autor

- **Lucas Paton** - [GitHub](https://github.com/LucasPaton)

---
*Este projeto foi construído focado em boas práticas de estruturação e separação de conceitos em PHP.*
