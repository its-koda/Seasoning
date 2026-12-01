# 🌮 Tempero | Seasoning

Sistema web de gestão culinária desenvolvido em PHP e MySQL para organização de receitas, chefs e conteúdo gastronômico.

---

## 📋 Sumário | Table of Contents

- [📸 Screenshots](#-screenshots)
- [🇧🇷 Português](#-português)
  - [Sobre o Projeto](#sobre-o-projeto)
  - [Funcionalidades](#-funcionalidades)
  - [Tecnologias](#-tecnologias)
  - [Banco de Dados](#-banco-de-dados)
  - [Estrutura do Projeto](#-estrutura-do-projeto)
  - [Instalação](#-instalação)
  - [Requisitos](#-requisitos)

---

## 📸 Screenshots

## 📸 Screenshots

| 🔐 Login | 🍽️ Painel Principal & Receitas |
| :---: | :---: |
| <img width="1874" height="887" alt="image" src="https://github.com/user-attachments/assets/15bd317b-4d1b-4d72-8d4b-a7c0120ac790" />
| <img width="1876" height="889" alt="image" src="https://github.com/user-attachments/assets/186a03c4-1d52-4c4a-a85f-1627e5da6d7a" /> |

| 👨‍🍳 Gestão de Chefs |
| :---: |
| <img width="1882" height="887" alt="image" src="https://github.com/user-attachments/assets/9ca4b890-31c9-44b4-9229-8cfde7d73b9b" /> |

---

## Sobre o Projeto

**Tempero** é uma plataforma web de gerenciamento culinário desenvolvida para centralizar o cadastro e a organização de receitas e chefs em um único ambiente.

O sistema permite relacionar cada receita ao seu respectivo chef, possibilitando uma gestão completa de ingredientes, modos de preparo, categorias, imagens e links de vídeos. Além disso, a aplicação oferece recursos de busca, filtros avançados e indicadores em tempo real para facilitar a administração do acervo gastronômico.

---

## ✨ Funcionalidades

### 🔐 Autenticação e Controle de Acesso
- Login seguro com sessões PHP e logout
- Proteção de páginas restritas via controle de sessão

### 📊 Painel Principal & Gestão de Receitas (CRUD Completo)
- **Indicadores em tempo real:** Cards no topo da tela exibindo total de receitas, categorias distintas, chefs cadastrados e receitas sem vídeo vinculado.
- **Gerenciamento completo:** Cadastro, edição, exclusão (com confirmação) e upload/remoção de imagens.
- **Busca e filtros:** Pesquisa por título ou ingredientes e filtros combinados por chef e categoria.
- **Visualização em modal:** Detalhes completos da receita com ingredientes, modo de preparo e link para o YouTube.

### 👨‍🍳 Gestão de Chefs (CRUD Completo)
- Cadastro, edição de perfil e upload de foto
- Gerenciamento de especialidade e biografia
- Busca por nome, filtro por especialidade e ordenação de registros
- Visualização das receitas vinculadas ao chef

### ✅ Regras de Negócio
- Um chef pode possuir várias receitas (`1:N`)
- Um chef não pode ser excluído enquanto possuir receitas vinculadas
- Receitas devem estar associadas a um chef previamente cadastrado

---

## 🛠️ Tecnologias

- **Back-end:** PHP 8+, PDO (*Prepared Statements*), Sessões PHP
- **Banco de Dados:** MySQL / MariaDB
- **Front-end:** HTML5, CSS3 (Flexbox & CSS Grid), JavaScript Vanilla
- **Segurança:** Proteção contra SQL Injection (*Prepared Statements*) e controle de acesso por sessão

---

## 🚀 Instalação

### Clone o repositório

```bash
git clone https://github.com/seu-usuario/seasoning.git
```

### Configure o banco de dados

Crie um banco de dados chamado:

```sql
biblioteca_culinaria
```

Importe:

```text
database/biblioteca_culinaria.sql
```

### Configure a conexão do banco de dados

Atualize as credenciais do seu banco de dados em:

```text
config/database.php
```

### Execute a aplicação

Abra:

```text
http://localhost/biblioteca_culinaria
```
