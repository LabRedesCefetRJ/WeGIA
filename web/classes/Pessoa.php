<?php
require_once dirname(__FILE__) . DIRECTORY_SEPARATOR . 'Util.php';

abstract class Pessoa
{

    private $idpessoa;

    private $cpf;

    private $senha;

    private $nome;

    private $sobrenome;

    private $sexo;

    private $email;

    private $telefone;

    private $dataNascimento;

    private $imagem;

    private $cep;
    
    private $estado;

    private $cidade;

    private $bairro;

    private $logradouro;

    private $numeroEndereco;

    private $complemento;

    private $ibge;

    private $registroGeral;

    private $orgaoEmissor;

    private $dataExpedicao;

    private $nomeMae;

    private $nomePai;

    private $filiacao;
    
    private $tipoSanguineo;

    private $cns;

    public function __construct($cpf,$nome,$sobrenome,$sexo,$dataNascimento,$registroGeral,$orgaoEmissor,$dataExpedicao,$nomeMae,$nomePai,$tipoSanguineo,$senha,$email,$telefone,$imagem,$cep,$estado,$cidade,$bairro,$logradouro,$numeroEndereco,$complemento,$ibge)
    {
        $this->cpf = $cpf;
        if ($nome !== null && trim($nome) !== '') {
            $this->setNome($nome);
        } else {
            $this->nome = $nome;
        }
        if ($sobrenome !== null && trim($sobrenome) !== '') {
            $this->setSobrenome($sobrenome);
        } else {
            $this->sobrenome = $sobrenome;
        }
        // Permite registros antigos/incompletos, mas valida qualquer gênero informado.
        $this->sexo = $sexo;
        if ($sexo !== null && $sexo !== '')
            $this->setSexo($sexo);
        $this->dataNascimento = $dataNascimento;
        $this->registroGeral = $registroGeral;
        $this->orgaoEmissor = $orgaoEmissor;
        $this->dataExpedicao = $dataExpedicao;
        $this->setNomeMae($nomeMae);
        $this->setNomePai($nomePai);
        $this->setFiliacao(trim(implode(' / ', array_filter([$nomePai, $nomeMae], static function ($nome) {
            return $nome !== null && trim((string)$nome) !== '';
        }))));
        $this->tipoSanguineo = $tipoSanguineo;
        $this->senha = $senha;
        $this->email = $email;
        $this->telefone = $telefone;
        $this->imagem = $imagem;
        $this->cep = $cep;
        $this->estado = $estado;
        $this->cidade = $cidade;
        $this->bairro = $bairro;
        $this->logradouro = $logradouro;
        $this->numeroEndereco = $numeroEndereco;
        $this->complemento = $complemento;
        $this->ibge = $ibge;
    }
    
    public function getEstado()
    {
        return $this->estado;
    }

    public function setEstado($estado)
    {
        $this->estado=$estado;
    }
    
    public function getIbge()
    {
        return $this->ibge;
    }
    public function setIbge($ibge)
    {
        $this->ibge=$ibge;
    }
    public function getIdpessoa()
    {
        return $this->idpessoa;
    }

    public function getCpf()
    {
        return $this->cpf;
    }

    public function getSenha()
    {
        return $this->senha;
    }

    public function getNome()
    {
        return $this->nome;
    }

    public function getSobrenome()
    {
        return $this->sobrenome;
    }

    public function getPrimeiroSobrenome()
    {
        return Util::primeiroSobrenome($this->sobrenome);
    }

    public function getSexo()
    {
        return $this->sexo;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function getTelefone()
    {
        return $this->telefone;
    }

    public function getDataNascimento()
    {
        return $this->dataNascimento;
    }

    public function getImagem()
    {
        return $this->imagem;
    }

    public function getCep()
    {
        return $this->cep;
    }

    public function getCidade()
    {
        return $this->cidade;
    }

    public function getBairro()
    {
        return $this->bairro;
    }

    public function getLogradouro()
    {
        return $this->logradouro;
    }

    public function getNumeroEndereco()
    {
        return $this->numeroEndereco;
    }

    public function getComplemento()
    {
        return $this->complemento;
    }

    public function getRegistroGeral()
    {
        return $this->registroGeral;
    }

    public function getOrgaoEmissor()
    {
        return $this->orgaoEmissor;
    }

    public function getDataExpedicao()
    {
        return $this->dataExpedicao;
    }

    public function getNomeMae()
    {
        return $this->nomeMae;
    }

    public function getNomePai()
    {
        return $this->nomePai;
    }

    public function getFiliacao()
    {
        return $this->filiacao;
    }

    public function getTipoSanguineo()
    {
        return $this->tipoSanguineo;
    }

    public function setIdpessoa($idpessoa)
    {
        $this->idpessoa = $idpessoa;
    }

    public function setCpf($cpf)
    {
        $this->cpf = $cpf;
    }

    public function setSenha($senha)
    {
        $this->senha = $senha;
    }

    public function setNome($nome)
    {
        Util::validarNomePessoaOuLancar($nome, 'nome', 412);
        $this->nome = $nome;
    }

    public function setSobrenome($sobrenome)
    {
        Util::validarNomePessoaOuLancar($sobrenome, 'sobrenome', 412);
        $this->sobrenome = $sobrenome;
    }

    public function setSexo($sexo)
    {
        if (!Util::validarGenero($sexo))
            throw new InvalidArgumentException('O gênero informado não é válido.', 412);

        $this->sexo = $sexo;
        return $this;
    }

    public function setEmail($email)
    {
        $this->email = $email;
    }

    public function setTelefone($telefone)
    {
        if ($telefone !== null && !Util::validarTelefone($telefone)) {
            throw new InvalidArgumentException('O telefone fornecido não é válido.', 412);
        }
        $this->telefone = $telefone;
    }


    public function setDataNascimento($dataNascimento)
    {
        $this->dataNascimento = $dataNascimento;
    }

    public function setImagem($imagem)
    {
        $this->imagem = $imagem;
    }

    public function setCep($cep)
    {
        $this->cep = $cep;
    }

    public function setCidade($cidade)
    {
        $this->cidade = $cidade;
    }

    public function setBairro($bairro)
    {
        $this->bairro = $bairro;
    }

    public function setLogradouro($logradouro)
    {
        $this->logradouro = $logradouro;
    }

    public function setNumeroEndereco($numeroEndereco)
    {
        $this->numeroEndereco = $numeroEndereco;
    }

    public function setComplemento($complemento)
    {
        $this->complemento = $complemento;
    }

    public function setRegistroGeral($registroGeral)
    {
        $this->registroGeral = $registroGeral;
    }

    public function setOrgaoEmissor($orgaoEmissor)
    {
        $this->orgaoEmissor = $orgaoEmissor;
    }

    public function setDataExpedicao($dataExpedicao)
    {
        $this->dataExpedicao = $dataExpedicao;
    }

    public function setNomeMae($nomeMae)
    {
        Util::validarNomePessoaOpcionalOuLancar($nomeMae, 'nome da mãe', 412);
        $this->nomeMae = $nomeMae;
    }

    public function setNomePai($nomePai)
    {
        Util::validarNomePessoaOpcionalOuLancar($nomePai, 'nome do pai', 412);
        $this->nomePai = $nomePai;
    }

    public function setFiliacao($filiacao)
    {
        if ($filiacao !== null && strlen((string)$filiacao) > 256) {
            throw new InvalidArgumentException('A filiação não pode ultrapassar 256 caracteres.', 412);
        }
        $this->filiacao = trim((string)($filiacao ?? ''));
    }

    public function setTipoSanguineo($tipoSanguineo)
    {
        $this->tipoSanguineo = $tipoSanguineo;
    }

    public function getCns()
    {
        return $this->cns;
    }

    public function setCns(?string $cns)
    {
        $this->cns = $cns;
    }
}
