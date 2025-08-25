## Alterações Realizadas
    1. SRP – Single Responsibility Principle (Responsabilidade Única)

    Banco: separou lógica de interface (entrada/saída de dados) para a nova classe ConsoleUI. Agora Banco foca apenas em gerenciar contas.

    Conta: removeu mensagens echo em depositar e sacar. As operações retornam valores booleanos, deixando a responsabilidade de exibição para a ConsoleUI.

    2. OCP – Open/Closed Principle (Aberto/Fechado)

    Conta: adicionado método aplicarJuros(), permitindo que subclasses como ContaPoupanca implementem regras de rendimento sem alterar a classe base.

    3. LSP – Liskov Substitution Principle (Substituição de Liskov)

    Conta e ContaCorrente: criado método getSaldoDisponivel().
    Na base, retorna apenas o saldo.
    Em ContaCorrente, considera o limite de crédito.
    Garante comportamento consistente entre classe pai e subclasses.

    4. DIP – Dependency Inversion Principle (Inversão de Dependência)
    Operacao: passou a depender da interface IConta, em vez da classe concreta Conta.
    Reduz acoplamento.
    Facilita testes e futuras extensões.

## Classes Modificadas

## Banco
Problema: misturava lógica de negócio com interface.
Alteração: UI movida para ConsoleUI; criados métodos getConta() e getContas().
Princípio: SRP.

## Conta
Problema: misturava lógica com saída de dados; difícil extensão.
Alteração: removeu echo, adicionou aplicarJuros() e getSaldoDisponivel(). Propriedades agora protected.
Princípios: SRP, OCP, LSP.

## ContaCorrente
Problema: sacar() permitia saldo negativo de forma insegura.
Alteração: sobrescreveu getSaldoDisponivel() para incluir limite.
Princípio: LSP.

## Operacao
Problema: dependia de Conta concreta e gerava avisos de depreciação.
Alteração: agora usa IConta e ?IConta; método executar() retorna Transacao.
Princípios: DIP + correção de depreciação.

## ConsoleUI (nova classe)

Propósito: gerenciar toda a interação com o usuário.
Princípio: SRP.