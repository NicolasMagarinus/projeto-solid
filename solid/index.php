<?php

interface IConta {
    public function getNumero();
    public function getSaldo();
    public function getSaldoDisponivel();
    public function getCliente();
    public function depositar($valor);
    public function sacar($valor);
    public function transferir(IConta $destino, $valor);
    public function getTipo();
}

class Cliente {
    public $nome;
    public $cpf;
    public $endereco;
    public $telefone;

    public function __construct($nome, $cpf, $endereco, $telefone) {
        $this->nome = $nome;
        $this->cpf = $cpf;
        $this->endereco = $endereco;
        $this->telefone = $telefone;
    }

    public function getInfo() {
        return "Nome: $this->nome, CPF: $this->cpf, Endereço: $this->endereco, Telefone: $this->telefone";
    }
}

abstract class Conta implements IConta {
    protected $numero;
    protected $saldo;
    protected $cliente;
    protected $tipo;

    public function __construct($numero, Cliente $cliente, $tipo) {
        $this->numero = $numero;
        $this->cliente = $cliente;
        $this->tipo = $tipo;
        $this->saldo = 0.0;
    }

    public function getNumero() {
        return $this->numero;
    }

    public function getSaldo() {
        return $this->saldo;
    }

    public function getSaldoDisponivel() {
        return $this->saldo;
    }

    public function getCliente() {
        return $this->cliente;
    }

    public function getTipo() {
        return $this->tipo;
    }

    public function depositar($valor) {
        if ($valor <= 0) {
            return false;
        }
        $this->saldo += $valor;
        return true;
    }

    public function sacar($valor) {
        if ($valor <= 0 || $this->getSaldoDisponivel() < $valor) {
            return false;
        }
        $this->saldo -= $valor;
        return true;
    }

    public function transferir(IConta $destino, $valor) {
        if ($this->sacar($valor)) {
            $destino->depositar($valor);
            return true;
        }
        return false;
    }
}

class ContaCorrente extends Conta {
    private $limite;

    public function __construct($numero, Cliente $cliente, $limite = 0.0) {
        parent::__construct($numero, $cliente, "Conta Corrente");
        $this->limite = $limite;
    }

    public function getSaldoDisponivel() {
        return $this->saldo + $this->limite;
    }
}

class ContaPoupanca extends Conta {
    private $rendimento;

    public function __construct($numero, Cliente $cliente, $rendimento = 0.01) {
        parent::__construct($numero, $cliente, "Conta Poupança");
        $this->rendimento = $rendimento;
    }
}

class Transacao {
    private static $nextId = 1;

    private $id;
    private $data;
    private $valor;
    private $tipo;

    public function __construct($valor, $tipo) {
        $this->id = self::$nextId++;
        $this->data = new DateTime();
        $this->valor = $valor;
        $this->tipo = $tipo;
    }

    public function registrar() {
        return "Transação #$this->id | Tipo: $this->tipo | Valor: R$ $this->valor | Data: " . $this->data->format('d/m/Y H:i:s') . "\n";
    }
}

class Operacao {
    private $tipo;
    private $contaOrigem;
    private $contaDestino;
    private $valor;

    public function __construct($tipo, ?IConta $contaOrigem = null, ?IConta $contaDestino = null, $valor = 0) {
        $this->tipo = $tipo;
        $this->contaOrigem = $contaOrigem;
        $this->contaDestino = $contaDestino;
        $this->valor = $valor;
    }

    public function executar() {
        switch ($this->tipo) {
            case 'deposito':
                if ($this->contaDestino && $this->contaDestino->depositar($this->valor)) {
                    return new Transacao($this->valor, 'Depósito');
                }
                break;
            case 'saque':
                if ($this->contaOrigem && $this->contaOrigem->sacar($this->valor)) {
                    return new Transacao($this->valor, 'Saque');
                }
                break;
            case 'transferencia':
                if ($this->contaOrigem && $this->contaDestino && $this->contaOrigem->transferir($this->contaDestino, $this->valor)) {
                    return new Transacao($this->valor, 'Transferência');
                }
                break;
        }
        return null;
    }
}

class Banco {
    private $nome;
    private $contas = [];

    public function __construct($nome) {
        $this->nome = $nome;
    }

    public function criarConta(IConta $conta) {
        $num = $conta->getNumero();
        if (isset($this->contas[$num])) {
            return false;
        }
        $this->contas[$num] = $conta;
        return true;
    }

    public function fecharConta($numero) {
        if (isset($this->contas[$numero])) {
            unset($this->contas[$numero]);
            return true;
        }
        return false;
    }

    public function getConta($numero) {
        return $this->contas[$numero] ?? null;
    }

    public function getContas() {
        return $this->contas;
    }

    public function criarDadosMock() {
        $cliente1 = new Cliente("João Silva", "123.456.789-00", "Rua A, 123", "99999-0000");
        $cliente2 = new Cliente("Maria Oliveira", "987.654.321-00", "Rua B, 456", "98888-1111");

        $conta1 = new ContaCorrente("1001", $cliente1, 500);
        $conta2 = new ContaPoupanca("2001", $cliente2, 0.02);

        $this->criarConta($conta1);
        $this->criarConta($conta2);

        $conta1->depositar(1000);
        $conta2->depositar(2000);
    }
}

class ConsoleUI {
    private $banco;

    public function __construct(Banco $banco) {
        $this->banco = $banco;
    }

    private function listarContas() {
        $contas = $this->banco->getContas();
        if (empty($contas)) {
            echo "Nenhuma conta cadastrada.\n";
            return;
        }
        echo "=== Lista de Contas ===\n";
        foreach ($contas as $conta) {
            echo "Número: {$conta->getNumero()} | Cliente: {$conta->getCliente()->nome} | Tipo: {$conta->getTipo()} | Saldo: R$ {$conta->getSaldo()}\n";
        }
    }

    private function depositar() {
        $contas = $this->banco->getContas();
        if (empty($contas)) {
            echo "Nenhuma conta cadastrada para depósito.\n";
            return;
        }

        echo "Contas disponíveis para depósito:\n";
        foreach ($contas as $conta) {
            echo "- Número: {$conta->getNumero()} | Cliente: {$conta->getCliente()->nome}\n";
        }

        echo "Digite o número da conta para depósito: ";
        $numero = trim(fgets(STDIN));

        $conta = $this->banco->getConta($numero);
        if (!$conta) {
            echo "Conta não encontrada.\n";
            return;
        }

        echo "Digite o valor para depositar: ";
        $valor = trim(fgets(STDIN));
        if (!is_numeric($valor) || $valor <= 0) {
            echo "Valor inválido.\n";
            return;
        }

        $operacao = new Operacao('deposito', null, $conta, floatval($valor));
        $transacao = $operacao->executar();
        if ($transacao) {
            echo "Depósito de R$ $valor realizado na conta $numero.\n";
            echo $transacao->registrar();
        } else {
            echo "Falha no depósito.\n";
        }
    }

    private function sacar() {
        $contas = $this->banco->getContas();
        if (empty($contas)) {
            echo "Nenhuma conta cadastrada para saque.\n";
            return;
        }

        echo "Contas disponíveis para saque:\n";
        foreach ($contas as $conta) {
            echo "- Número: {$conta->getNumero()} | Cliente: {$conta->getCliente()->nome} | Saldo: R$ {$conta->getSaldo()}\n";
        }

        echo "Digite o número da conta para saque: ";
        $numero = trim(fgets(STDIN));

        $conta = $this->banco->getConta($numero);
        if (!$conta) {
            echo "Conta não encontrada.\n";
            return;
        }

        echo "Digite o valor para sacar: ";
        $valor = trim(fgets(STDIN));
        if (!is_numeric($valor) || $valor <= 0) {
            echo "Valor inválido.\n";
            return;
        }

        $operacao = new Operacao('saque', $conta, null, floatval($valor));
        $transacao = $operacao->executar();
        if ($transacao) {
            echo "Saque de R$ $valor realizado na conta $numero.\n";
            echo $transacao->registrar();
        } else {
            echo "Saldo insuficiente para saque.\n";
        }
    }

    private function transferir() {
        $contas = $this->banco->getContas();
        if (empty($contas)) {
            echo "Nenhuma conta cadastrada para transferência.\n";
            return;
        }

        echo "Contas disponíveis:\n";
        foreach ($contas as $conta) {
            echo "- Número: {$conta->getNumero()} | Cliente: {$conta->getCliente()->nome} | Saldo: R$ {$conta->getSaldo()}\n";
        }

        echo "Digite o número da conta de origem: ";
        $origemNum = trim(fgets(STDIN));
        $contaOrigem = $this->banco->getConta($origemNum);
        if (!$contaOrigem) {
            echo "Conta de origem não encontrada.\n";
            return;
        }

        echo "Digite o número da conta de destino: ";
        $destinoNum = trim(fgets(STDIN));
        $contaDestino = $this->banco->getConta($destinoNum);
        if (!$contaDestino) {
            echo "Conta de destino não encontrada.\n";
            return;
        }

        if ($origemNum === $destinoNum) {
            echo "Conta de origem e destino devem ser diferentes.\n";
            return;
        }

        echo "Digite o valor para transferir: ";
        $valor = trim(fgets(STDIN));
        if (!is_numeric($valor) || $valor <= 0) {
            echo "Valor inválido.\n";
            return;
        }

        $operacao = new Operacao('transferencia', $contaOrigem, $contaDestino, floatval($valor));
        $transacao = $operacao->executar();
        if ($transacao) {
            echo "Transferência de R$ $valor da conta $origemNum para a conta $destinoNum realizada com sucesso.\n";
            echo $transacao->registrar();
        } else {
            echo "Saldo insuficiente para transferência.\n";
        }
    }

    public function menu() {
        $this->banco->criarDadosMock();

        while (true) {
            echo "\n=== MENU ===\n";
            echo "1 - Listar contas\n";
            echo "2 - Depositar\n";
            echo "3 - Sacar\n";
            echo "4 - Transferir\n";
            echo "5 - Sair\n";
            echo "Escolha uma opção: ";

            $opcao = trim(fgets(STDIN));

            switch ($opcao) {
                case '1':
                    $this->listarContas();
                    break;
                case '2':
                    $this->depositar();
                    break;
                case '3':
                    $this->sacar();
                    break;
                case '4':
                    $this->transferir();
                    break;
                case '5':
                    echo "Saindo...\n";
                    return;
                default:
                    echo "Opção inválida.\n";
            }
        }
    }
}

$banco = new Banco("Banco");
$ui = new ConsoleUI($banco);
$ui->menu();