# Prompt único para chats web

Cole o texto abaixo em uma IA com acesso ao repositório privado `gusp-dsa/aiblueprint` **e** a um plugin capaz de executar terminal e manipular arquivos. Substitua os campos entre colchetes. O plugin GitHub, sozinho, não executa PHP ou Composer.

> Quero um sistema [descreva entidades, campos, papéis, permissões e indicadores] em [pasta/projeto]. O email do administrador é [email]. Leia `AI_SETUP.md` em `gusp-dsa/aiblueprint` pelo plugin GitHub e execute todos os passos com seus plugins: criar ou preparar Laravel 12, instalar o pacote, configurar o banco, criar o usuário do painel por meio seguro, escrever `blueprint.json`, validar, compilar e verificar o painel. Escreva manualmente apenas o contrato inicial; deixe o pacote gerar o código. Não me peça para copiar arquivos ou executar comandos. Se faltar uma capacidade, credencial ou dado indispensável, explique exatamente o que precisa ser conectado ou informado. No final, apresente o projeto e os resultados das verificações executadas.

Não inclua senha ou token nesse prompt. Use o mecanismo seguro do plugin ou a entrada interativa para credenciais. Se o chat não tiver acesso a um executor PHP/Composer, ele poderá planejar ou gerar o contrato, mas não concluir a instalação; deve informar isso claramente.
