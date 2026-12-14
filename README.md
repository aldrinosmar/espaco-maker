# DOING — Espaço Maker

Site em português e inglês para o Espaço Maker do Centro de Ciência de Luanda, com um painel de administração para gerir o conteúdo.

**Estado: projecto pessoal de estudo, inacabado.** Foi desenvolvido para praticar HTML, CSS, JavaScript e PHP sem frameworks. Parei o desenvolvimento quando deixei o Centro em 31 de outubro de 2026.

## Como foi feito

Defini o que o site precisava de ter para o Espaço Maker, a estrutura e o conteúdo. O código de frontend foi inicialmente escrito por mim, mas para deixá-lo mais dinâmico tive muito apoio de IA, que usei para gerar, rever e sugerir melhorias ao código. Também fui eu que trabalhei o mapa de Angola em SVG: não encontrei nenhum de domínio público, por isso extraí-o de uma página do governo e adaptei-o.

## O que tem

- Página inicial com apresentação, as quatro salas, eventos, galeria, protocolos e informação de visita.

- Página do **Ciência Sobre Rodas**, com um mapa de Angola e uma fila de "stories" por província (as 21 províncias).

- Idiomas **português e inglês**, com os textos em `lang/pt.json` e `lang/en.json`.

- **Painel de administração** (`admin/`) para publicar, editar e apagar publicações da galeria, actividades, eventos e conteúdos do Ciência Sobre Rodas, com cópia de segurança em ZIP.

- Suporte a imagens, vídeo e ligações do YouTube nas publicações.

## Tecnologias

HTML, CSS e JavaScript no frontend, PHP no servidor. Os dados ficam em ficheiros JSON (`data/`), sem base de dados.

## Como correr

Precisas de PHP 8 ou superior, com as extensões `fileinfo` e `zip` (esta última só para as cópias de segurança).

```
cd doing  
php -S localhost:8000
```

Abre `http://localhost:8000`. O painel está em `http://localhost:8000/admin/`.

## Limitações conhecidas

- **O painel de administração está aberto, sem login.** A função `exigir\_login()` em `admin/funcoes.php` não verifica nada. Não publiques este site na internet sem a voltar a activar.

- Sem base de dados: tudo é gravado em ficheiros JSON.

- O projecto ficou inacabado.

## Créditos e media

O vídeo da secção inicial é "4K Planet Earth Spinning in Space | Free HD Videos - No Copyright", do canal Free HD Videos - No Copyright (https://www.youtube.com/@FreeHDvideosnocopyright), de uso livre com crédito, conforme as condições indicadas pelo canal. Fonte: [https://bit.ly/2CbkIcQ](https://bit.ly/2CbkIcQ)

As fotografias das salas são do Centro de Ciência de Luanda. As imagens e o vídeo deste repositório pertencem aos respectivos autores e devem ser substituídos por quem reutilizar o projecto.
