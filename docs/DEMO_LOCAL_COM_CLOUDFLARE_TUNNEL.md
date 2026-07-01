# Demonstração Local com Cloudflare Tunnel

Este guia explica como rodar o NephroCore no seu notebook usando WSL Ubuntu e gerar um link público temporário com Cloudflare Tunnel/TryCloudflare para o cliente acessar o protótipo.

Use este processo apenas para demonstração. Ele não substitui deploy de produção, hospedagem com HTTPS configurado, backup, monitoramento, fila supervisionada e políticas completas de segurança.

Neste fluxo, você usa o TryCloudflare: não precisa ter domínio próprio e não precisa fazer login obrigatório na Cloudflare para criar o link temporário.

## Visão geral

Você vai abrir dois terminais no WSL Ubuntu:

- Terminal 1: roda o Laravel em `http://127.0.0.1:8000`.
- Terminal 2: roda o Cloudflare Tunnel e gera um link público temporário.

Enquanto os dois terminais estiverem abertos e o notebook estiver ligado, o cliente consegue acessar o link. Ao fechar o terminal do Laravel, fechar o terminal do Cloudflare Tunnel, desligar o notebook ou perder internet, o link para de funcionar.

## Antes de começar

Confirme que você está dentro da pasta do projeto no WSL:

```bash
cd /home/bruno/projetos/nephrocore
```

Se o caminho do projeto for outro, ajuste o comando acima.

Confira se as dependências já existem:

```bash
ls vendor
ls node_modules
```

Se alguma pasta não existir, instale as dependências:

```bash
composer install
npm ci
```

## Segurança obrigatória antes de enviar ao cliente

Antes da demonstração, revise o arquivo `.env`.

Abra no editor:

```bash
nano .env
```

Para demonstração segura, use:

```env
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
```

Pontos importantes:

- `APP_DEBUG=false` evita mostrar stack traces, caminhos internos e detalhes técnicos ao cliente.
- Não use dados reais ou sensíveis de pacientes, profissionais, convênios, documentos ou faturamento.
- Use dados fictícios de demonstração.
- Não compartilhe senhas administrativas reais.
- Não deixe o túnel aberto depois que a demonstração acabar.
- Isso é apenas protótipo/demonstração, não produção.

Depois de ajustar o `.env`, limpe o cache do Laravel:

```bash
php artisan optimize:clear
```

Esse comando faz o Laravel esquecer configurações antigas em cache e ler novamente o `.env`.

## 1. Verificar se o Laravel está funcionando localmente

No terminal do WSL, rode:

```bash
php artisan about
```

Esse comando mostra informações da aplicação, ambiente, banco, cache e versão do Laravel.

Também é útil listar as rotas:

```bash
php artisan route:list --except-vendor
```

Se esses comandos rodarem sem erro, o Laravel está carregando corretamente.

## 2. Subir o MySQL local, se o projeto usar banco

Se o projeto estiver usando MySQL no WSL, inicie o serviço:

```bash
sudo service mysql start
```

Verifique o status:

```bash
sudo service mysql status
```

Se aparecer `active` ou uma mensagem indicando que o MySQL está rodando, está tudo certo.

Se o MySQL pedir senha do Linux, digite a senha do seu usuário Ubuntu/WSL.

## 3. Rodar migrations, se necessário

Migrations criam ou atualizam as tabelas do banco.

Antes de rodar, confirme se o `.env` aponta para o banco correto:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nephrocore
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha
```

Depois rode:

```bash
php artisan migrate
```

Atenção: migrations alteram o banco de dados. Só rode quando tiver certeza de que está usando o banco de demonstração correto.

## 4. Popular o banco, se necessário

Se o banco estiver vazio e você precisar criar dados iniciais:

```bash
php artisan db:seed
```

Se o projeto tiver um seeder específico de demonstração, você também pode usar o comando próprio do NephroCore:

```bash
php artisan nephrocore:demo-prepare
```

Use apenas dados fictícios. Nunca use dados reais de paciente em link público temporário.

## 5. Limpar cache do Laravel

Sempre que mudar `.env`, rotas, views ou configurações, rode:

```bash
php artisan optimize:clear
```

Esse comando limpa cache de configuração, rotas, views e serviços.

## 6. Rodar o Laravel em localhost

No Terminal 1, rode:

```bash
php artisan serve --host=127.0.0.1 --port=8000
```

Você deve ver algo parecido com:

```text
Server running on [http://127.0.0.1:8000].
```

Abra no navegador do próprio notebook:

```text
http://127.0.0.1:8000
```

Se a tela do sistema abrir, o Laravel está pronto.

Importante: deixe esse terminal aberto. Se você fechar esse terminal, o Laravel para e o link público também deixa de funcionar.

## 7. Instalar o cloudflared no WSL Ubuntu

Se você ainda não tem o Cloudflare Tunnel instalado, rode:

```bash
wget https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64.deb
sudo dpkg -i cloudflared-linux-amd64.deb
```

Teste a instalação:

```bash
cloudflared --version
```

Se aparecer a versão do `cloudflared`, a instalação deu certo.

## 8. Criar um túnel público temporário com TryCloudflare

Abra um segundo terminal no WSL.

Entre na pasta do projeto, se quiser manter tudo organizado:

```bash
cd /home/bruno/projetos/nephrocore
```

Com o Laravel ainda rodando no Terminal 1, rode no Terminal 2:

```bash
cloudflared tunnel --url http://127.0.0.1:8000
```

Depois de alguns segundos, o Cloudflare vai mostrar um link público temporário parecido com:

```text
https://alguma-coisa.trycloudflare.com
```

Copie esse link e envie ao cliente.

Importante:

- Envie somente o link `https://...trycloudflare.com`, nunca senhas, tokens ou conteúdo do arquivo `.env`.
- O link muda a cada vez que você cria um novo túnel.
- O link só funciona enquanto o terminal do Cloudflare Tunnel estiver aberto.
- O notebook precisa ficar ligado e conectado à internet.
- O Terminal 1 com Laravel também precisa continuar aberto.
- O protótipo deve usar dados fictícios, sem dados reais ou sensíveis.

## 9. Encerrar a demonstração com segurança

Quando terminar a apresentação:

1. Avise o cliente que o link será encerrado.
2. No Terminal 2, onde está o Cloudflare Tunnel, pressione `Ctrl + C`.
3. No Terminal 1, onde está o Laravel, pressione `Ctrl + C`.
4. Confirme que o link público não abre mais.

Isso derruba o acesso externo.

Se quiser limpar arquivos baixados do instalador:

```bash
rm -f cloudflared-linux-amd64.deb
```

## Script opcional do projeto

Este projeto possui um script opcional na raiz:

```bash
./demo-local.sh
```

Se o Linux bloquear a execução, rode uma vez:

```bash
chmod +x demo-local.sh
```

O script:

- Limpa o cache do Laravel.
- Lembra você de verificar o MySQL.
- Sobe o Laravel em `127.0.0.1:8000`.

Ele não roda migrations, não roda seeders e não altera o `.env`.

## Fluxo rápido para demonstração

Terminal 1:

```bash
cd /home/bruno/projetos/nephrocore
php artisan optimize:clear
php artisan serve --host=127.0.0.1 --port=8000
```

Terminal 2:

```bash
cd /home/bruno/projetos/nephrocore
cloudflared tunnel --url http://127.0.0.1:8000
```

Copie o link `https://...trycloudflare.com` e envie ao cliente.

## Erros comuns e soluções

### Erro: `php: command not found`

O PHP não está instalado ou não está disponível no PATH do WSL.

Verifique:

```bash
php -v
```

Instale o PHP compatível com o projeto antes de continuar.

### Erro: `Composer dependencies not found`

As dependências PHP não foram instaladas.

Rode:

```bash
composer install
```

### Erro: `No application encryption key has been specified`

A chave do Laravel não foi gerada no `.env`.

Rode:

```bash
php artisan key:generate
php artisan optimize:clear
```

### Erro de conexão com banco

Confirme se o MySQL está rodando:

```bash
sudo service mysql status
```

Se não estiver, inicie:

```bash
sudo service mysql start
```

Depois revise `DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD` no `.env`.

### Erro: `SQLSTATE[HY000] [2002] Connection refused`

Normalmente significa que o MySQL não está rodando ou o `DB_HOST` está errado.

Tente:

```bash
sudo service mysql start
```

E use no `.env`:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
```

### Erro: tabela não existe

O banco foi criado, mas as migrations ainda não rodaram.

Rode:

```bash
php artisan migrate
```

### Erro: tela vazia ou mudança no `.env` não aplicada

Limpe cache:

```bash
php artisan optimize:clear
```

### Erro: porta 8000 já está em uso

Algum processo já está usando a porta.

Use outra porta:

```bash
php artisan serve --host=127.0.0.1 --port=8001
```

Nesse caso, o túnel precisa apontar para a mesma porta:

```bash
cloudflared tunnel --url http://127.0.0.1:8001
```

### Erro: `cloudflared: command not found`

O Cloudflare Tunnel não está instalado.

Instale:

```bash
wget https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64.deb
sudo dpkg -i cloudflared-linux-amd64.deb
```

Teste:

```bash
cloudflared --version
```

### O link do Cloudflare abre, mas mostra erro 502 ou 1033

O Cloudflare Tunnel não conseguiu acessar o Laravel local.

Confira:

- O Terminal 1 ainda está rodando `php artisan serve`.
- O Laravel está em `http://127.0.0.1:8000`.
- O comando do túnel está apontando para a porta correta.

Teste localmente:

```bash
curl -I http://127.0.0.1:8000
```

### Cliente não consegue acessar o link

Confira:

- O notebook está ligado.
- A internet está funcionando.
- O Terminal 1 está aberto.
- O Terminal 2 está aberto.
- O link enviado é o link atual do TryCloudflare.
- Você não fechou o túnel com `Ctrl + C`.

## Checklist final antes de mandar o link

- [ ] Estou no WSL Ubuntu dentro da pasta do projeto.
- [ ] O `.env` está configurado para demonstração.
- [ ] `APP_DEBUG=false`.
- [ ] Não há dados reais ou sensíveis no banco de demonstração.
- [ ] O MySQL está rodando, se o projeto usa MySQL.
- [ ] Rodei `php artisan optimize:clear`.
- [ ] O Laravel abre em `http://127.0.0.1:8000`.
- [ ] O Terminal 1 continua aberto com `php artisan serve`.
- [ ] O `cloudflared --version` funciona.
- [ ] O Terminal 2 continua aberto com `cloudflared tunnel --url http://127.0.0.1:8000`.
- [ ] Copiei o link `https://...trycloudflare.com`.
- [ ] Testei o link em uma janela anônima ou outro navegador.
- [ ] Combinei com o cliente que é um acesso temporário de protótipo.
