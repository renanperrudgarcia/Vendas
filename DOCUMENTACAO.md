# Manual do Sistema de Controle de Vendas - Brechó

Sistema simples de caixa para loja de brechó, pensado para ser fácil de usar.

---

## 1. Como ligar o sistema

1. Clique duas vezes no arquivo **`INICIAR_SISTEMA.bat`** (na pasta do projeto).
2. O navegador abre sozinho em `http://localhost:8000`.
3. Para desligar: feche a janela preta que ficou aberta.

---

## 2. Como o dinheiro funciona no sistema (importante)

O sistema separa 3 coisas:

| O que é | Significado |
|---|---|
| **VENDA** | A venda da mercadoria (vestido, calça, etc.) |
| **RECEBIMENTO** | O dinheiro que entrou referente a uma venda |
| **CAIXA** | O resumo do dinheiro do dia (tela "Caixa") |

Uma venda **NÃO** é um recebimento:

- Vender **R$ 100 fiado** = venda de R$ 100 + **conta a receber** de R$ 100.
- Quando o cliente pagar depois, você **NÃO cria uma venda nova** — registra apenas um **recebimento**.
- Uma venda pode ter **vários recebimentos** (ex.: R$ 40 hoje, R$ 60 depois) até quitar.

### Status da venda

| Status | Quando acontece |
|---|---|
| **PENDENTE** | Não recebeu nada ainda |
| **PARCIAL** | Recebeu parte (saldo ainda tem valor) |
| **QUITADA** | Recebeu o valor total (saldo = 0) |

---

## 3. Tela "Nova Venda (PDV)" — registrar uma venda

É a tela inicial do sistema.

**Passo a passo:**

1. **Selecione o Cliente** — no campo de busca, digite o nome (ou telefone) do cliente. O sistema mostra os clientes cadastrados; clique no cliente certo. O **telefone** dele é preenchido automaticamente. (Obrigatório: só finaliza venda com cliente cadastrado.)
2. Clique em **"+ Adicionar Produto"** (ou aperte a tecla **F2**) e preencha:
   - Quantidade
   - **Produto** — escolha no menu suspenso: **C1, C2, C3... até C100** (não precisa digitar)
   - Valor unitário
3. Informe os **Pagamentos** — a venda pode ser paga de **várias formas ao mesmo tempo**:
   - Clique em **"+ Adicionar Pagamento"** para cada forma usada: **Dinheiro, PIX, Cartão Débito ou Cartão Crédito** (não tem mais Transferência).
   - Em cada pagamento informe a **forma** e o **valor** (ex.: venda de R$ 100 → R$ 50 em Dinheiro, R$ 10 em PIX e R$ 40 em Cartão Débito).
   - A tela mostra o **Total pago** e o que **Fica a prazo**.
   - **Se sobrar valor** (pagamentos somam menos que o total), o restante fica **a prazo** (fiado) — cobrado depois na tela **Recebimentos** (ex.: venda de R$ 100, pago R$ 50 + R$ 10 + R$ 20 → R$ 20 ficam a prazo).
   - **Sem nenhum pagamento** → a venda inteira fica a prazo.
4. Confira o **Subtotal** e, se quiser, aplique um **Desconto**.
5. Clique em **"[ FINALIZAR VENDA ]"**.

**Detalhes:**

- O cliente é escolhido do **cadastro de clientes** (tela **Clientes**). Não dá mais para digitar o nome solto — se o cliente ainda não existe, cadastre-o antes na tela Clientes.
- **Pagamentos preenchem o total** → venda **à vista**, já registra os recebimentos na hora (o dinheiro "entra" automaticamente, um recebimento por forma).
- **Pagamentos menores que o total** → venda **a prazo** parcial, com saldo a receber.
- **Sem pagamentos** → venda **a prazo**, status **PENDENTE** até receber pagamento.

---

## 4. Tela "Vendas" — lista de todas as vendas

Mostra **somente as vendas** (não mistura com dinheiro recebido).

- **Filtros** no topo, na ordem: **Cliente**, data inicial e data final. No campo Cliente, ao digitar aparecem **sugestões dos clientes cadastrados** (clique para escolher).
- **Indicadores** (cálculo em cima das vendas):
  - **TOTAL VENDIDO** — soma de todas as vendas do período filtrado
  - **QUANTIDADE DE VENDAS** — quantidade de vendas do período filtrado
  - **VENDAS DO MÊS** — total de vendas do **mês atual**, sempre do dia 1 até o último dia do mês (o sistema calcula sozinho meses com 28, 30 ou 31 dias). O mês é mostrado em português (ex.: **AGOSTO/2026**).
- **Tabela** com: Cliente, Data, Total, Recebido, Saldo, Status e Ações.

### Ações da tabela

- **Produtos** (botão azul): abre uma janela mostrando os **produtos vendidos** naquela venda (quantidade, produto, valor unitário e total de cada item).
- **Editar** (lápis amarelo):
  - Permite corrigir uma venda errada (trocar produto, valor, forma de pagamento, etc.).
  - Venda **à vista**: ao editar, os recebimentos (pagamentos) são ajustados junto automaticamente (troca por peça mais cara ou mais barata fica certinha).
  - Venda **a prazo sem pagamento**: também pode editar.
  - Se a venda **já tem recebimentos registrados manualmente** (ex.: fiado parcialmente pago), a edição fica bloqueada — nesse caso a opção é cancelar a venda.
- **Cancelar venda** (botão vermelho):
  - Para devolução total ou venda completamente errada.
  - Abre uma confirmação avisando que a venda e **todos os recebimentos** serão removidos.
  - **Cuidado:** essa ação não tem volta.

---

## 5. Tela "Recebimentos" — registrar pagamentos de clientes

Usada quando o cliente **paga uma venda a prazo** (fiado).

- **Filtros** no topo: Cliente, Status, Forma de Pagamento e Período. No campo **Cliente**, ao digitar aparecem **sugestões dos clientes cadastrados** (clique para escolher). O filtro **Forma de Pagamento** mostra apenas as vendas que tiveram pagamento naquela forma (ex.: só as que receberam PIX).
- **Indicadores** (cálculo em cima do dinheiro recebido):
  - **RECEBIDO HOJE**
  - **RECEBIDO NO PERÍODO**
  - **VALOR QUITADO**
  - **A RECEBER (PENDENTE/PARCIAL)**
- **Tabela** com: Cliente, Data Venda, Valor Total, Recebido, Saldo, Status.
  - Na coluna **Cliente** aparece também o **telefone** do cliente (ao lado do nome), útil para cobranças por telefone.

**Para registrar um pagamento:**

1. Clique em **"Registrar Recebimento"** na linha da venda.
2. No modal que abre:
   - **Valor recebido** — pode ser parcial (ex.: saldo R$ 100, recebe R$ 40).
   - **Forma de pagamento** — Dinheiro, PIX, Cartão Débito ou Cartão Crédito.
   - **Observação** (opcional) — ex.: "pagou metade em dinheiro".
3. Clique em **"Salvar Recebimento"**.

**Regras:**

- **NÃO** é possível receber valor maior que o saldo (o sistema avisa).
- Pagamento parcial é permitido (ex.: venda de R$ 300, recebe R$ 100 → fica PARCIAL com saldo R$ 200).
- Quando o saldo chegar a **zero**, o status vira **QUITADA**.

---

## 6. Tela "Clientes" — cadastro de clientes

Central de clientes do brechó. Toda venda precisa de um cliente cadastrado aqui.

- **Cadastrar:** clique em **"Cadastrar Cliente"** e preencha:
  - **CPF** (opcional)
  - **Nome** (obrigatório)
  - **Sobrenome** (obrigatório)
  - **Telefone** (obrigatório)
  - **Endereço** (opcional)
  - **Número** (opcional)
- **Buscar:** use o campo de busca no topo (por nome, sobrenome, telefone ou CPF).
- **Editar:** botão amarelo na linha do cliente → corrige os dados (ex.: telefone trocado).
- **Excluir:** botão vermelho na linha do cliente → remove do cadastro. As vendas já feitas para esse cliente **não** são apagadas.

**Importante:** na tela de venda, o cliente é escolhido pela busca deste cadastro (o telefone vem preenchido sozinho). Venda nova **não** finaliza sem selecionar um cliente cadastrado.

**Máscaras:** os campos **CPF** e **Telefone** formatam sozinhos enquanto você digita (ex.: `(11) 98765-4321`). No banco são gravados **somente os números** — a máscara é só visual.

---

## 7. Tela "Estoque" — registrar entradas de produtos

A tela de estoque controla quantas unidades existem de cada produto do brechó.

- Cada produto tem um **código fixo**: **C1, C2, C3... até C100** (os mesmos da tela de venda).
- A tabela mostra o **código** e o **estoque atual** de cada produto.
  - **Verde** = tem unidades em estoque.
  - **Vermelho** = estoque zerado.
- Para **registrar uma entrada** (ex.: você recebeu mercadoria nova):
  1. Digite a quantidade no campo **"Entrada"** do(s) produto(s) desejado(s).
  2. Clique em **"Registrar Entrada(s)"**.
  3. O valor informado é **somado** ao estoque atual (ex.: estoque 3 + entrada 5 = 8).

### Como o estoque se relaciona com as vendas

- Ao **vender** um produto C1..C100, o sistema **desconta** a quantidade vendida do estoque automaticamente.
- Se a quantidade vendida for **maior que o estoque disponível**, a venda é **bloqueada** com aviso claro (o botão não libera e o sistema mostra quanto falta).
- Ao **editar** uma venda, o estoque é **devolvido e descontado de novo** com os valores certos.
- Ao **cancelar** uma venda, o estoque é **devolvido** automaticamente.
- Produtos vendidos com nome digitado à mão **antes** (que não são código C) não afetam o estoque — o sistema só controla estoque dos códigos C1..C100.

---

## 8. Tela "Caixa" — resumo do dinheiro do dia

Mostra o movimento financeiro de um dia escolhido (por padrão, o dia de hoje).

- **Escolha o dia** no campo "Dia do Caixa" e clique em **"Ver Caixa"**. Há também os atalhos **"Hoje"** e **"Ontem"**.
- **Blocos por forma de pagamento** — para cada forma (Dinheiro, PIX, Cartão Débito, Cartão Crédito), o bloco mostra o **total recebido** e a **quantidade de recebimentos** daquele dia. Cada bloco tem uma cor para facilitar a leitura:
  - **Dinheiro** = verde
  - **PIX** = ciano
  - **Cartão Débito** = roxo
  - **Cartão Crédito** = preto
- **Indicadores:**
  - **TOTAL VENDIDO NO DIA** (marrom) — soma das vendas feitas no dia
  - **TOTAL RECEBIDO NO DIA** (amarelo) — soma do dinheiro que entrou no dia
  - **TOTAL DAS NOTAS** (vermelho) — o que ficou a receber das vendas do dia (pendente + parcial)
  - **QUANTIDADE DE RECEBIMENTOS** (cinza) — quantos recebimentos foram registrados
- **Tabela** com todos os recebimentos do dia: venda #, cliente, hora, forma de pagamento, observação e valor.

---

## 9. Backup — como gerar e como restaurar

### Como gerar (salvar cópia do banco)

1. Clique no botão **"Gerar Backup"** (amarelo, no menu superior).
2. O navegador baixa um arquivo parecido com: `backup_brecho_2026-08-03_14-30-00.sqlite`
3. Guarde esse arquivo em um lugar seguro (pendrive, e-mail, pasta fora do projeto).

### Como restaurar (voltar um backup salvo)

**1.** Feche o sistema (feche a janela preta do `INICIAR_SISTEMA.bat`).

**2.** Pegue o arquivo de backup (`.sqlite`) que você salvou e **copie** para a pasta:

```
C:\Users\Renan\Documents\projeto\database
```

**3.** Dentro dessa pasta, o arquivo precisa ter o nome exatamente igual a:

```
database.sqlite
```

Se o arquivo baixado tem outro nome (ex.: `backup_brecho_2026-08-03_14-30-00.sqlite`), **renomeie** para `database.sqlite` ao copiar. O Windows vai perguntar se quer substituir o arquivo existente — clique em **Substituir**.

> **Dica de segurança:** antes de substituir, renomeie o `database.sqlite` atual para algo como `database.sqlite.antigo`, para não perder os dados mais recentes se precisar voltar atrás.

**4.** Ligue o sistema de novo (duplo clique no `INICIAR_SISTEMA.bat`). Pronto, os dados do backup aparecem.

### Atenção — local certo da pasta

O banco fica na pasta **`database` DENTRO da pasta do projeto**:

```
C:\Users\Renan\Documents\projeto\database\database.sqlite   ← este é o arquivo usado
```

**Não** confunda com o arquivo `database.sqlite` que existe na **raiz** do projeto (fora da pasta `database`) — esse não é usado pelo sistema.

---

## 10. Resumo das regras mais importantes

- Nunca some um recebimento como se fosse uma venda nova.
- Toda venda exige um **cliente cadastrado** (a busca na tela de venda seleciona do cadastro).
- O telefone do cliente na venda vem automático do cadastro.
- A tela **Vendas** mostra apenas vendas.
- A tela **Recebimentos** mostra apenas dinheiro recebido.
- A tela **Caixa** resume o dinheiro do dia por forma de pagamento.
- Venda à vista → recebimento automático na hora.
- Venda a prazo → recebe depois na tela de Recebimentos.
- Venda errada → edite (se possível) ou cancele.
- Recebimento maior que o saldo → o sistema bloqueia.
- Vender mais do que tem em estoque → o sistema bloqueia (a venda não é gravada).
- Cancelar venda → devolve os produtos para o estoque.
- O controle de **caixa** (abrir/fechar caixa, sangrias, suprimentos) será adicionado no futuro — os recebimentos já ficam gravados prontos para isso, e a tela **Caixa** já mostra o total recebido por forma no dia.
