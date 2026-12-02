# Sistema de Questões — funcionalidades

## 1. Visão geral

O Sistema de Questões apoia a preparação para concursos por meio de resolução de questões, acompanhamento de desempenho, revisão programada, análise de erros, metas de aprovação e simulados.

O sistema atende a dois perfis:

- **Estudante:** resolve questões, acompanha resultados, organiza estudos e realiza simulados.
- **Administrador:** além das funções de estudante, cadastra provas e mantém o conteúdo das questões.

Os dados pessoais de estudo — como filtros, caderno de erros, metas, bancas acompanhadas, grade e simulados — são associados à conta que os criou.

## 2. Acesso e conta

### Entrada no sistema

O usuário pode:

- entrar com e-mail e senha;
- escolher a opção de permanecer conectado no dispositivo;
- solicitar por e-mail a redefinição de uma senha esquecida;
- definir uma nova senha a partir do link recebido;
- encerrar a sessão pela opção **Sair**.

Não há criação pública de novas contas. As telas relacionadas à confirmação de e-mail existem, mas a confirmação não é aplicada de forma uniforme como condição para acessar o painel principal.

### Meu Perfil

Na tela **Meu Perfil**, o usuário pode:

- alterar o nome;
- alterar o endereço de e-mail;
- definir uma nova senha, deixando o campo vazio quando desejar manter a senha atual;
- ativar ou desativar a opção **Conta de Administrador** exibida na versão atual;
- visualizar mensagens de confirmação ou erros de preenchimento.

## 3. Navegação principal

Após entrar, o menu principal oferece acesso a:

- **Responder**;
- **Relatórios**, com **Desempenho** e **Curva de Aprendizagem**;
- **Caderno de Erros**;
- **Simulados**;
- **Admin > Provas**, para contas identificadas como administradoras;
- **Meu Perfil**, **Zerar Estatísticas** e **Sair**, no menu da conta.

A marca do sistema leva de volta ao painel de estudos.

A **Grade de Estudos** e o **Modo Reaplicação** também fazem parte do sistema, mas não possuem atalho no menu principal atual.

## 4. Painel de estudos

O painel reúne uma visão geral da preparação e sugere o próximo passo de estudo.

### Sugestão de estudo do dia

O painel apresenta uma matéria sugerida e um botão **Estudar agora**, que abre o banco de questões já filtrado para essa matéria.

A sugestão segue estas regras:

1. quando existe uma meta de aprovação, considera apenas as matérias relacionadas ao cargo da meta;
2. prioriza uma matéria ainda não estudada;
3. quando todas já foram estudadas, prioriza a matéria com menor aproveitamento;
4. sem meta, considera todas as matérias disponíveis;
5. a sugestão permanece estável durante o mesmo dia.

### Visão geral de desempenho

O painel exibe:

- aproveitamento geral;
- total de questões respondidas;
- total e percentual de acertos;
- total e percentual de erros;
- gráfico de acertos e erros dos últimos 14 dias;
- tabela textual com os mesmos dados do gráfico;
- quantidade de matérias cadastradas e quantas já foram iniciadas.

### Evolução do estudante

O usuário recebe um nível de acordo com a quantidade acumulada de respostas:

- **Novato:** nenhuma resposta;
- **Iniciante:** de 1 a 9 respostas;
- **Estudioso:** de 10 a 49 respostas;
- **Dedicado:** de 50 a 199 respostas;
- **Avançado:** de 200 a 499 respostas;
- **Expert:** a partir de 500 respostas.

O painel informa o progresso até o próximo nível, a quantidade de questões restante, a sequência de dias de estudo e quando ocorreu o último estudo. A sequência permanece ativa quando a última atividade ocorreu hoje ou ontem e conta os dias consecutivos anteriores.

## 5. Meta de aprovação

O estudante pode manter uma meta ativa por vez.

Ao definir a meta, escolhe:

- o cargo desejado;
- um ou mais anos de referência;
- nenhum ano, caso queira considerar todos os anos disponíveis.

A criação da meta também cria automaticamente um filtro de questões com o cargo, o órgão relacionado e, quando informados, os anos escolhidos. Esse filtro pode ser usado para estudar o conteúdo da meta.

O progresso considera, para cada questão da meta, somente a resposta mais recente. O percentual usa o saldo de acertos menos erros em relação ao total de questões do cargo e dos anos selecionados, sempre limitado entre 0% e 100%.

Os níveis da meta são:

- **Ruim:** 0%;
- **Regular:** de 1% a 15%;
- **Bom:** de 16% a 35%;
- **Excelente:** de 36% a 70%;
- **Aprovado:** de 71% a 100%.

O painel mostra o cargo-alvo, o percentual, o nível atual e uma orientação correspondente. Ao excluir a meta, o filtro criado para ela também é removido.

## 6. Domínio por banca

O estudante pode selecionar uma ou várias bancas para acompanhar no painel.

Ao iniciar o acompanhamento, o sistema aproveita as respostas já registradas para cada banca. Depois disso, novas respostas atualizam automaticamente:

- quantidade de acertos;
- quantidade de erros;
- total de questões disponíveis da banca;
- percentual de domínio.

O percentual usa o saldo de acertos menos erros em relação ao total de questões da banca, limitado entre 0% e 100%.

É possível adicionar novas bancas e parar de acompanhar uma banca. A remoção deixa de exibir o acompanhamento, mas não apaga o histórico de respostas do estudante.

## 7. Banco de questões

### Filtros de estudo

O usuário pode combinar várias opções em cada um destes filtros:

- órgão;
- banca;
- ano;
- cargo;
- matéria;
- grupo de assuntos;
- assunto.

Os grupos de assuntos e os assuntos disponíveis são ajustados conforme as matérias selecionadas. Também é possível limpar todos os filtros.

### Filtros salvos

O estudante pode:

- dar um nome à seleção atual de filtros;
- salvar órgão, banca, ano, cargo, matéria e assunto para reutilizá-los;
- defini-la como filtro padrão;
- carregar um filtro salvo;
- excluir um filtro salvo.

Quando o banco de questões é aberto sem outra seleção, o filtro padrão é aplicado automaticamente. O filtro criado por uma meta de aprovação também aparece entre os filtros salvos.

A seleção de grupo de assuntos não é preservada no filtro salvo atual, embora continue disponível para uso direto na pesquisa.

### Seleção e ordem das questões

As questões são apresentadas em páginas de até dez itens. A ordem procura favorecer o aprendizado nesta sequência:

1. assuntos com menos respostas;
2. entre eles, assuntos com maior proporção de erros;
3. questões cuja revisão está vencida ou próxima;
4. variação aleatória dentro dessas prioridades.

### Conteúdo apresentado

Cada questão pode mostrar:

- número da questão;
- órgão;
- matéria;
- assunto;
- ano;
- banca;
- imagem;
- texto complementar expansível;
- tabelas e outros conteúdos de apoio;
- enunciado;
- alternativas, inclusive com imagens.

As alternativas aparecem em ordem variada no modo normal de resolução.

### Resposta e registro

O estudante escolhe uma alternativa e envia a resposta. O sistema:

- informa se a resposta foi correta ou incorreta;
- registra a tentativa no histórico;
- atualiza a meta de aprovação, quando houver;
- atualiza o domínio da banca, quando ela estiver sendo acompanhada;
- agenda a próxima revisão da questão;
- registra respostas incorretas no Caderno de Erros.

Uma mesma questão pode ser respondida novamente, gerando novas tentativas no histórico.

## 8. Revisão espaçada pelo método Leitner

Toda questão respondida entra em um ciclo de cinco caixas de revisão:

- **Caixa 1:** revisão em 1 dia;
- **Caixa 2:** revisão em 3 dias;
- **Caixa 3:** revisão em 7 dias;
- **Caixa 4:** revisão em 15 dias;
- **Caixa 5:** revisão em 30 dias.

Ao acertar, a questão avança uma caixa, até o limite da caixa 5. Ao errar, retorna para a caixa 1. A data da última resposta e a próxima revisão são atualizadas após cada tentativa.

As datas de revisão influenciam a ordem das questões no banco e alimentam o relatório de Curva de Aprendizagem.

## 9. Caderno de Erros

### Registro do erro

Quando o estudante erra uma questão, o sistema cria uma pendência no Caderno de Erros e apresenta uma análise opcional. O estudante pode informar:

- que respondeu por chute por não conhecer o conteúdo;
- que conhecia a matéria, mas errou por distração;
- uma explicação livre sobre o motivo do erro.

Também é possível pular essa análise naquele momento; a pendência permanece registrada.

### Consulta do caderno

Por padrão, o caderno mostra os erros pendentes do dia mais antigo que ainda possui pendências. O estudante também pode escolher uma data específica, caso em que visualiza os registros daquele dia, inclusive os já superados.

Cada registro apresenta:

- data e hora do erro;
- situação **Pendente** ou **Superado**;
- órgão, matéria, assunto, ano e banca;
- conteúdo completo da questão;
- alternativa incorreta escolhida;
- classificações e motivo informados pelo estudante;
- campo para anotar como resolver corretamente a questão.

A anotação de resolução pode ser criada ou atualizada a qualquer momento.

## 10. Modo Reaplicação

O modo de reaplicação usa as questões pendentes do Caderno de Erros para uma nova tentativa.

O fluxo previsto permite:

- selecionar aleatoriamente uma pendência;
- tentar responder novamente sem ver inicialmente as anotações anteriores;
- marcar o erro como **Superado** quando a nova resposta for correta;
- mostrar o motivo do erro e a anotação de resolução quando o estudante errar novamente;
- seguir para outra pendência.

Na versão analisada, a tela de responder à reaplicação está presente, mas as telas de entrada e de conclusão do modo não estão disponíveis. Por isso, o percurso completo não pode ser realizado normalmente pela interface atual.

## 11. Relatório de desempenho

O relatório **Desempenho** apresenta somente matérias que já possuem respostas.

Para cada matéria, mostra:

- total de respostas;
- quantidade e percentual de acertos;
- quantidade e percentual de erros;
- aproveitamento geral.

Dentro de cada matéria, o relatório detalha por assunto:

- número de respostas;
- quantidade total de questões existentes;
- acertos e respectivo percentual;
- erros e respectivo percentual;
- aproveitamento.

## 12. Curva de Aprendizagem

O relatório pode ser filtrado por matéria e, depois, por assunto. Somente opções que já possuem progresso aparecem nos filtros.

### Indicadores

O relatório mostra:

- **Domínio médio:** percentual de questões que chegaram às caixas 4 e 5;
- **Cartões ativos:** quantidade de questões acompanhadas no ciclo de revisão;
- **Revisões hoje:** questões programadas para revisão no dia;
- **Sequência:** dias consecutivos de estudo contados a partir do dia atual.

### Gráficos

São apresentados:

- curva do percentual de acertos nos últimos 30 dias;
- distribuição das questões entre as cinco caixas do método Leitner.

### Desempenho por assunto

Para cada assunto, o relatório informa:

- percentual de domínio;
- quantidade de questões acompanhadas;
- próxima revisão, destacando revisões atrasadas e as previstas para hoje;
- situação atual.

As situações são:

- **Iniciante:** domínio abaixo de 20%;
- **Aprendizado:** de 20% a 49,9%;
- **Em progresso:** de 50% a 79,9%;
- **Dominado:** a partir de 80%.

## 13. Grade de Estudos

A Grade de Estudos permite organizar matérias em grupos e distribuir esses grupos durante a semana.

### Grupos de estudo

O estudante pode:

- criar grupos com nome próprio, como “Foco em TI”;
- adicionar uma ou mais matérias a cada grupo;
- remover matérias do grupo;
- visualizar quantas matérias existem em cada grupo;
- excluir um grupo.

Ao excluir um grupo, suas associações com matérias e dias da semana também são removidas.

### Planejamento semanal

Para cada dia, de segunda-feira a domingo, o estudante pode:

- escolher um grupo de estudo;
- visualizar o grupo atribuído;
- liberar o dia removendo a atribuição.

Cada dia comporta um grupo. Uma nova escolha para o mesmo dia substitui a anterior. A grade funciona como planejamento visual e não inicia automaticamente uma sessão de questões.

## 14. Simulados

### Criação

Para criar um simulado, o estudante escolhe:

- órgão;
- cargo;
- banca;
- ano;
- nome opcional.

Se nenhum nome for informado, o sistema cria um nome com data, hora, banca e ano. O simulado inclui todas as questões encontradas para a combinação escolhida. As questões são agrupadas por matéria, e as matérias são organizadas alfabeticamente.

Quando não há questões para a prova selecionada, o simulado não é criado.

### Lista e pesquisa

A lista de simulados pode ser filtrada por:

- nome;
- situação;
- data inicial;
- data final.

As situações possíveis são:

- **Não iniciado**;
- **Em andamento**;
- **Pausado**;
- **Finalizado**.

A lista exibe data de criação, acertos, erros, quantidade respondida, progresso e ações para abrir ou excluir. São mostrados até quinze simulados por página.

### Realização

Antes do início, o estudante vê a quantidade de questões e a indicação de que o cronômetro começará ao iniciar.

Durante o simulado:

- as questões ficam separadas em abas por matéria;
- cada aba mostra quantas questões da matéria foram respondidas;
- o estudante pode consultar imagens, textos complementares e tabelas;
- as respostas já marcadas permanecem selecionadas quando o simulado é retomado;
- o total respondido é atualizado na tela;
- é possível pausar e voltar à lista;
- um simulado pausado pode ser retomado;
- o cronômetro é exibido durante a execução;
- a finalização só é permitida quando todas as questões estão respondidas.

As respostas de um simulado são próprias desse simulado. Elas não alimentam o histórico do banco de questões, o Caderno de Erros, a revisão Leitner, a meta de aprovação ou o domínio por banca.

### Resultado individual

Após a finalização, o estudante visualiza:

- total de questões;
- total de acertos;
- total de erros;
- percentual de aproveitamento;
- tempo total;
- resultado por matéria;
- representação individual de acertos e erros em cada matéria;
- detalhes expansíveis de cada questão;
- resposta escolhida;
- resposta correta quando houve erro.

### Estatísticas de simulados

Considerando apenas simulados finalizados, a área de estatísticas apresenta:

- quantidade de simulados;
- total de questões respondidas;
- aproveitamento médio;
- tempo médio;
- evolução do aproveitamento ao longo dos simulados;
- comparação entre acertos e erros por matéria.

### Exportação

O estudante pode baixar um arquivo com os dados completos do simulado, incluindo identificação, situação, resultados, tempos, questões, conteúdos, alternativas, respostas e indicação de acerto.

### Exclusão

Qualquer simulado do próprio estudante pode ser excluído após confirmação, independentemente da situação em que se encontre.

## 15. Administração de provas e questões

As funções administrativas ficam disponíveis para contas identificadas como administradoras.

### Lista de provas

A área administrativa apresenta as provas agrupadas por:

- órgão;
- cargo;
- banca;
- ano.

Para cada prova, mostra a quantidade de questões e oferece acesso à sua edição.

### Cadastro de prova por arquivo

O administrador pode importar um arquivo de prova no formato JSON, com tamanho de até 10 MB.

A importação:

- aceita um bloco de prova ou uma lista de blocos;
- exige a identificação da prova, da matéria, das questões, das alternativas e do gabarito;
- cadastra automaticamente órgãos, bancas, anos, cargos, matérias e assuntos que ainda não existam;
- aceita texto complementar, imagens e tabelas quando presentes;
- reúne sob **Tecnologia da Informação** algumas denominações equivalentes de matérias de TI;
- atualiza uma questão já existente quando o mesmo código é importado novamente;
- substitui as alternativas anteriores da questão atualizada pelas alternativas do novo arquivo;
- informa quantas questões foram processadas ao concluir.

### Consulta de uma prova

Ao abrir uma prova, o administrador vê:

- órgão e cargo;
- total de questões;
- número e código de cada questão;
- matéria;
- assunto;
- trecho do enunciado;
- acesso para editar cada questão.

A listagem mostra até vinte questões por página.

### Pesquisa administrativa de questões

Existe também uma listagem geral de questões com filtros por:

- órgão;
- banca;
- ano;
- cargo;
- matéria.

O resultado mostra identificação, matéria, órgão, ano, banca, assunto e uma prévia do enunciado, com até dez questões por página.

### Edição de questão

O administrador pode alterar:

- matéria;
- assunto;
- cargo;
- enunciado com formatação rica;
- presença e conteúdo de texto complementar;
- conteúdo das alternativas A, B, C, D e E;
- indicação de gabarito.

O editor permite inserir formatação, listas, links, imagens, tabelas e blocos de código. O ano e a banca são apresentados apenas para consulta na edição individual.

Depois de salvar, o administrador retorna à prova de origem quando entrou por ela ou à lista geral de questões quando iniciou por essa listagem.

Não há, na interface atual, ações para excluir provas ou questões nem telas completas para administrar separadamente órgãos, bancas, anos, cargos, matérias, assuntos e alternativas.

## 16. Zerar estatísticas

A opção **Zerar Estatísticas** exige confirmação e remove o progresso de estudo da conta.

São zerados ou removidos:

- histórico de respostas do banco de questões;
- Caderno de Erros;
- posição e agendamento das questões nas caixas de revisão;
- contadores de acertos e erros das bancas acompanhadas;
- percentual e nível da meta de aprovação;
- dados usados pela Curva de Aprendizagem.

Permanecem cadastrados:

- a definição da meta, reiniciada em 0% e no nível **Ruim**;
- as bancas escolhidas para acompanhamento, com contadores zerados;
- filtros salvos;
- grupos e grade de estudos;
- simulados e seus resultados;
- dados da conta.

Essa ação não pode ser desfeita pela interface.

## 17. Comportamentos gerais

- As áreas de estudo exigem que o usuário esteja conectado.
- Conteúdos de estudo de uma conta não podem ser alterados por outra conta nos fluxos que possuem verificação de propriedade.
- Ações de exclusão relevantes pedem confirmação na interface.
- O sistema informa sucessos, erros de preenchimento e ausência de resultados.
- Questões podem conter conteúdo formatado, imagens, tabelas e texto complementar.
- As telas principais são preparadas para uso em computador e dispositivos móveis e adotam tema escuro.

## 18. Disponibilidade funcional observada

O inventário acima descreve o comportamento disponível ou previsto nas telas atuais. As seguintes limitações afetam o uso funcional:

- não há cadastro público de usuários;
- Grade de Estudos e Modo Reaplicação não aparecem no menu principal;
- o Modo Reaplicação não possui atualmente as telas de entrada e conclusão, embora a tela de nova tentativa exista;
- a tela oferece a exclusão de filtros salvos, mas a escolha feita na lista não é vinculada corretamente à ação de excluir na versão atual;
- não há telas independentes concluídas para manter os catálogos de órgãos, bancas, anos, cargos, matérias, assuntos e alternativas;
- algumas áreas gerais de desempenho não separam de forma consistente os resultados de contas diferentes, enquanto módulos pessoais como caderno, metas, grade, bancas acompanhadas e simulados trabalham com a conta conectada;
- as funções de verificação de e-mail existem, mas não formam uma exigência uniforme de acesso;
- a opção de administrador é exibida no próprio perfil da conta na versão analisada.
