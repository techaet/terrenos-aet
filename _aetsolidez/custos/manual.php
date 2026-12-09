<?php
// Manual da Central de custos, lido pelo assistente (assistente.php) a cada pergunta. É a versão "para o dono" da regra que está em
// scripts/ESPECIFICACAO_CENTRAL_CUSTOS.md: mudou uma tela ou uma regra da central, mude aqui junto, senão o assistente explica errado.
return <<<'MD'
# Manual da Central de custos

## Para que serve
A Central é a verdade do custo de cada centro da AET Solidez. Todo outro sistema que mostra custo (o painel da pousada, por exemplo) lê dela.
Centros: Pousada, Tecnologia, Casa, Veterinária, Alta Vista, Galeria, Terrenos AET Solidez e AET Solidez (a holding).
A Casa é a despesa pessoal da família e tem divisões (Leo, Fernanda, Filhas, Mercado e feira, Restaurantes, Seguros e outras).
A família mora na pousada: luz, água e internet da casa entram na Pousada. Plano de saúde é pago pela AET.

## As regras
1. Custo é dinheiro que saiu. Não existe "previsto", conta "a pagar" nem imposto estimado na soma.
2. Cada pagamento conta uma vez, pela linha do dinheiro: saída do Banco Inter (lido sozinho, pela ligação com o banco), compra no cartão (fatura enviada), saída da conta pessoal (extrato enviado) ou gasto em dinheiro lançado à mão.
3. Mês do custo: Pix, boleto e débito contam no dia em que saíram do banco. Cartão conta no dia da compra, não no mês da fatura. Compra parcelada: cada parcela no mês em que é cobrada.
4. Conta anual (IPTU, seguro, domínio) entra inteira no mês em que foi paga. Nada é dividido por 12.
5. O cadastro de Contas fixas nunca soma. Serve para lembrar de pagar e conferir se a conta veio.
6. O que outros sistemas sabem (recibo por e-mail, tarefa do executor, conta de anúncio) serve para classificar e detalhar a linha do dinheiro, nunca para somar.

Consequências: limpeza e manutenção contam pelo Pix pago ao executor. Anúncios e WhatsApp da Meta contam pela cobrança no cartão ou Pix à Meta. Imposto é o Darf pago, dividido entre Pousada e Galeria pela receita dos 3 meses anteriores. Cobrança em dólar vale o valor em reais cobrado no cartão.

## O topo e a navegação
Barra fixa no alto: o mês (as setas trocam; tocar no nome do mês abre o calendário), as abas Início, Lançamentos e Contas fixas (e Classificar, quando há pendência), ↻ para ler tudo de novo agora, ⚙ para os Ajustes e o botão do Assistente. No celular as abas e o Assistente ficam numa barra no pé da tela.

## Tela Início
As pílulas do alto escolhem o que a tela mostra: Tudo, Negócios (todos menos a Casa), Casa, ou um negócio só (Pousada, Tecnologia, Veterinária, Alta Vista, Galeria, Terrenos, AET Solidez = a holding). Com um negócio só, a tela mostra quanto saiu e entrou nele, os maiores gastos do mês e o custo nos últimos meses.
- No alto, uma linha com o mês (e, à direita, "✓ Tudo classificado" ou quantos lançamentos esperam classificação, com o link) e três blocos: Entrou, Saiu e Resultado do mês (entrou menos saiu; verde se sobrou, vermelho se faltou), cada um com o valor do mês anterior embaixo. A tela Início mostra os valores em reais inteiros, sem centavos; os centavos aparecem em Lançamentos e Contas fixas. A Casa e o negócio sem receita só têm o bloco Saiu.
- "Entrou": receita dos negócios (Pousada pelo painel dela, com as noites vendidas do mês; Veterinária pelo TechVet; Galeria pelos aluguéis), mais renda da casa e aporte de sócio. "Saiu": a soma dos custos de todos os centros.
- Filtro Tudo, Negócios, Casa: muda só o recorte da conta.
- Aviso amarelo "Este mês ainda pode mudar": falta dado. O cartão só fecha um mês quando uma fatura cobre até o último dia dele ou quando já apareceu compra de depois do mês. A conta pessoal só é lida pelo extrato enviado.
- "Para onde foi": o custo de cada centro, do maior para o menor, com a diferença para o mês anterior. Tocar abre as linhas.
- "Fora da conta": dinheiro que saiu e não é custo. Distribuição de lucros (retirada do sócio), estorno a hóspede e transferências.
- "Quem põe e quem tira": receita menos custo de cada negócio. Para a direita sobrou, para a esquerda consumiu. A sobra dos negócios paga a Tecnologia (custo comum, não dividido) e depois a Casa; a renda da casa ajuda a pagar a Casa. "No fim do mês" é o que resta.
- "Mês a mês": o resultado de cada mês. Mês incompleto aparece marcado.

## Tela Lançamentos
Todos os movimentos do mês numa lista só: saídas e entradas do Inter, compras das faturas, movimentos dos extratos e gastos em dinheiro.
Cada linha tem a categoria (o destino) e, à direita, quem decidiu:
- painel: o painel da pousada reconhece como custo dela (não se muda aqui).
- auto: a Central achou sozinha. Transferência entre as suas contas, pagamento da fatura, cobrança da Meta casada com a conta de anúncio, OpenAI e Higgsfield divididos pelo uso.
- IOF: o IOF de compra em moeda de fora não é linha separada. Ele entra na linha da compra que o gerou (o valor da linha já é compra + IOF, e o detalhe diz "inclui R$ X de IOF"). Só fica como linha sozinha o IOF cuja compra a Central não achou.
- regra: uma regra de nome decidiu.
- IA: palpite da inteligência artificial ao ler a fatura. "a conferir": a IA ficou em dúvida.
- sem marca: você escolheu.
Ordem de quem vale mais: painel, depois auto, depois a sua escolha, depois pagamento de fatura, depois regra.
Escolher a categoria numa linha vale também para o mesmo nome nos outros meses e nos próximos (vira regra do nome exato).
Destinos especiais: "Galeria + Pousada (dividido)" põe metade em cada; "Imposto" divide pela receita; "OpenAI" e "Higgsfield" dividem cada recarga pelo uso de cada marca no mês; "Estorno a hóspede", "Distribuição de lucros" e "Transferência / não é custo" ficam fora do custo.
Entradas têm destinos próprios: receita de Galeria, Veterinária ou Pousada; "Renda da casa" (dinheiro de fora que entrou na conta pessoal); "Aporte de sócio"; "Retirada de lucro" (o sócio tirou lucro de uma empresa: não soma de novo); "Transferência / não é receita".
A barra da tela: procurar (nome, valor ou conta), Saídas / Entradas / Tudo, os filtros "Conta" e "De quem", "Selecionar" (mostra as caixinhas para classificar vários de uma vez) e "+ Adicionar".
"+ Adicionar" abre duas caixas: "Enviar faturas e extratos" (PDF, OFX ou CSV; a IA vê o que é, de quem é, lê as linhas e classifica) e "Lançar gasto em dinheiro" (para o que não passa por banco nem cartão).
A lista vem em blocos, um por dia, com o total que saiu no dia. Tocar na categoria de uma linha troca a categoria.

## Tela Classificar
Só aparece quando há lançamento esperando. Mostra os palpites da IA e o que ficou sem categoria. "✓ Certo" confirma o palpite com um toque.

## Tela Contas fixas
Cadastro único das contas que se repetem (luz, internet, seguros, assinaturas). Não soma nada: confere se cada conta veio no mês.
No alto, quanto já foi pago e quantas contas estão em cada estado. O bloco "Precisa de você" traz o que não veio ou veio com valor diferente. Depois, uma tabela por centro: conta, dia, como paga, pago e estado. Tocar numa conta abre o porquê do estado, "Paguei por fora", "✦ Perguntar" e "Editar". "+ Nova conta" cadastra.
Estados:
- Pago: achou a linha do dinheiro com as palavras cadastradas em "como aparece no banco ou no cartão".
- Valor diferente: achou, mas o valor foge mais de 5% do esperado.
- Paga por fora: você marcou "Paguei por fora" neste mês.
- A vencer: o dia ainda não chegou.
- Esperando a fatura do cartão: é conta de cartão e a fatura que traz as compras do mês ainda não chegou.
- Esperando o extrato da conta pessoal: conta da Casa fora do cartão, e o extrato do mês ainda não foi enviado.
- Sem gasto: conta sem dia certo (anúncios, gás) que não teve linha no mês. Não é alerta.
- Sem como conferir: falta dizer como a conta aparece no banco ou no cartão.
- Não veio: passou do dia e não achou a linha. É o alerta.
- Não é mês desta conta: conta anual ou trimestral fora do mês dela. Parada: desligada.
Radar de assinaturas: acha sozinho cobranças que se repetem todo mês, avisa assinatura nova, aumento de preço e cobrança repetida. Loja onde se compra várias vezes não é assinatura.

## Ajustes (a engrenagem)
- Arquivos e avisos: as faturas e extratos enviados no mês, com "Desfazer"; avisos no Telegram; contas de anúncio da Meta; "OpenAI por marca" e "Higgsfield por marca" (a divisão do mês).
- Categorias: as divisões da Casa (criar, renomear, apagar movendo os lançamentos).
- Regras: nome exato ou "contém" → destino. Mudar ou esquecer uma regra.

## Avisos no Telegram
Um bot só, o da Central, uma mensagem por dia às 8h: contas que vencem, atrasadas, pagas sozinhas, radar de assinaturas e o que falta classificar.

## Ligações com outros sistemas
- Painel da pousada: manda o que sabe (executores, recibos, reservas) e mostra o custo que a Central soma. A tela Custos de lá só mostra, em Fixos e Variáveis.
- Banco Inter: lido sozinho. Cartão e conta pessoal: só pelo arquivo enviado.
- OpenAI: o gasto é informado por projeto, e cada projeto é de uma marca. Higgsfield: o Mac manda o registro de cada geração com a marca.
- Este assistente usa a OpenAI pelo projeto "Tecnologia AET": o custo dele cai em Tecnologia.

## O que a Central não faz
Não prevê o mês seguinte, não controla contas a receber e não tem fluxo de caixa. Mudança no funcionamento (código) é feita pelo Claude Code, a pedido do Leonardo.
MD;
