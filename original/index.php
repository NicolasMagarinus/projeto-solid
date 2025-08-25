<?php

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

abstract class Conta {
    public $numero;
    public $saldo;
    public $cliente;
    public $tipo;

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

    public function getCliente() {
        return $this->cliente;
    }

    public function depositar($valor) {
        if ($valor <= 0) {
            echo "Valor inválido para depósito.\n";
            return false;
        }
        $this->saldo += $valor;
        return true;
    }

    public function sacar($valor) {
        if ($valor <= 0) {
            echo "Valor inválido para saque.\n";
            return false;
        }
        if ($this->saldo >= $valor) {
            $this->saldo -= $valor;
            return true;
        }
    
    }


    public function transferir(Conta $destino, $valor) {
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


    public function sacar($valor) {
        if ($valor <= 0) {
            echo "Valor inválido para saque.\n";
            return false;
        }
        if (($this->saldo + $this->limite) >= $valor) {
            $this->saldo -= $valor;
            return true;
        }
    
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
        echo "Transação #$this->id | Tipo: $this->tipo | Valor: R$ $this->valor | Data: ".$this->data->format('d/m/Y H:i:s')."\n";
    }
}

class Operacao {
    private $tipo;
    private $contaOrigem;
    private $contaDestino;
    private $valor;

    public function __construct($tipo, Conta $contaOrigem = null, Conta $contaDestino = null, $valor = 0) {
        $this->tipo = $tipo;
        $this->contaOrigem = $contaOrigem;
        $this->contaDestino = $contaDestino;
        $this->valor = $valor;
    }

    public function executar() {
        switch ($this->tipo) {
            case 'deposito':
                if ($this->contaDestino) {
                    $this->contaDestino->depositar($this->valor);
                    echo "Depósito de R$ {$this->valor} realizado na conta {$this->contaDestino->getNumero()}.\n";
                }
                break;
            case 'saque':
                if ($this->contaOrigem) {
                    if ($this->contaOrigem->sacar($this->valor)) {
                        echo "Saque de R$ {$this->valor} realizado na conta {$this->contaOrigem->getNumero()}.\n";
                    } else {
                        echo "Saldo insuficiente para saque.\n";
                    }
                }
                break;
            case 'transferencia':
                if ($this->contaOrigem && $this->contaDestino) {
                    if ($this->contaOrigem->transferir($this->contaDestino, $this->valor)) {
                        echo "Transferência de R$ {$this->valor} da conta {$this->contaOrigem->getNumero()} para a conta {$this->contaDestino->getNumero()} realizada com sucesso.\n";
                    } else {
                        echo "Saldo insuficiente para transferência.\n";
                    }
                }
                break;
            default:
                echo "Operação inválida.\n";
        }
    }
}

class Banco {
    private $nome;
    private $contas = [];

    public function __construct($nome) {
        $this->nome = $nome;
    }

    public function criarConta(Conta $conta) {
        $num = $conta->getNumero();
        if (isset($this->contas[$num])) {
            echo "Conta $num já existe.\n";
            return false;
        }
        $this->contas[$num] = $conta;
        echo "Conta $num criada para cliente {$conta->getCliente()->nome}.\n";
        return true;
    }

    public function fecharConta($numero) {
        if (isset($this->contas[$numero])) {
            unset($this->contas[$numero]);
            echo "Conta $numero fechada.\n";
            return true;
        }
        echo "Conta $numero não encontrada.\n";
        return false;
    }

    public function listarContas() {
        if (empty($this->contas)) {
            echo "Nenhuma conta cadastrada.\n";
            return;
        }
        echo "=== Lista de Contas ===\n";
        foreach ($this->contas as $conta) {
            echo "Número: {$conta->getNumero()} | Cliente: {$conta->getCliente()->nome} | Tipo: {$conta->tipo} | Saldo: R$ {$conta->getSaldo()}\n";
        }
    }

    public function depositar() {
        if (empty($this->contas)) {
            echo "Nenhuma conta cadastrada para depósito.\n";
            return;
        }

        echo "Contas disponíveis para depósito:\n";
        foreach ($this->contas as $conta) {
            echo "- Número: {$conta->getNumero()} | Cliente: {$conta->getCliente()->nome}\n";
        }

        echo "Digite o número da conta para depósito: ";
        $numero = trim(fgets(STDIN));

        if (!isset($this->contas[$numero])) {
            echo "Conta não encontrada.\n";
            return;
        }

        $conta = $this->contas[$numero];

        echo "Digite o valor para depositar: ";
        $valor = trim(fgets(STDIN));
        if (!is_numeric($valor) || $valor <= 0) {
            echo "Valor inválido.\n";
            return;
        }

        $conta->depositar(floatval($valor));
        echo "Depósito de R$ $valor realizado na conta $numero.\n";
    }

    public function sacar() {
        if (empty($this->contas)) {
            echo "Nenhuma conta cadastrada para saque.\n";
            return;
        }

        echo "Contas disponíveis para saque:\n";
        foreach ($this->contas as $conta) {
            echo "- Número: {$conta->getNumero()} | Cliente: {$conta->getCliente()->nome} | Saldo: R$ {$conta->getSaldo()}\n";
        }

        echo "Digite o número da conta para saque: ";
        $numero = trim(fgets(STDIN));

        if (!isset($this->contas[$numero])) {
            echo "Conta não encontrada.\n";
            return;
        }

        $conta = $this->contas[$numero];

        echo "Digite o valor para sacar: ";
        $valor = trim(fgets(STDIN));
        if (!is_numeric($valor) || $valor <= 0) {
            echo "Valor inválido.\n";
            return;
        }

        if ($conta->sacar(floatval($valor))) {
            echo "Saque de R$ $valor realizado na conta $numero.\n";
        } else {
            echo "Saldo insuficiente para saque.\n";
        }
    }

    public function transferir() {
        if (empty($this->contas)) {
            echo "Nenhuma conta cadastrada para transferência.\n";
            return;
        }

        echo "Contas disponíveis:\n";
        foreach ($this->contas as $conta) {
            echo "- Número: {$conta->getNumero()} | Cliente: {$conta->getCliente()->nome} | Saldo: R$ {$conta->getSaldo()}\n";
        }

        echo "Digite o número da conta de origem: ";
        $origemNum = trim(fgets(STDIN));
        if (!isset($this->contas[$origemNum])) {
            echo "Conta de origem não encontrada.\n";
            return;
        }

        echo "Digite o número da conta de destino: ";
        $destinoNum = trim(fgets(STDIN));
        if (!isset($this->contas[$destinoNum])) {
            echo "Conta de destino não encontrada.\n";
            return;
        }

        if ($origemNum === $destinoNum) {
            echo "Conta de origem e destino devem ser diferentes.\n";
            return;
        }

        $contaOrigem = $this->contas[$origemNum];
        $contaDestino = $this->contas[$destinoNum];

        echo "Digite o valor para transferir: ";
        $valor = trim(fgets(STDIN));
        if (!is_numeric($valor) || $valor <= 0) {
            echo "Valor inválido.\n";
            return;
        }

        if ($contaOrigem->transferir($contaDestino, floatval($valor))) {
            echo "Transferência de R$ $valor da conta $origemNum para a conta $destinoNum realizada com sucesso.\n";
        } else {
            echo "Saldo insuficiente para transferência.\n";
        }
    }

    public function criar_dados_mock() {
        $cliente1 = new Cliente("João Silva", "123.456.789-00", "Rua A, 123", "99999-0000");
        $cliente2 = new Cliente("Maria Oliveira", "987.654.321-00", "Rua B, 456", "98888-1111");

        $conta1 = new ContaCorrente("1001", $cliente1, 500);
        $conta2 = new ContaPoupanca("2001", $cliente2, 0.02);

        $this->criarConta($conta1);
        $this->criarConta($conta2);

        $conta1->depositar(1000);
        $conta2->depositar(2000);
    }

    public function menu() {
        $this->criar_dados_mock();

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
$banco->menu();