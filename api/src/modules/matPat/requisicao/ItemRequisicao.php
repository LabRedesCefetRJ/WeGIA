<?php

namespace api\modules\matPat\requisicao;

use InvalidArgumentException;

class ItemRequisicao
{
    private $id_item_requisicao;
    private $id_requisicao;
    private $id_produto;
    private $qtd_solicitada;
    private $qtd_entregue;

    public function __construct($id_requisicao, $id_produto, $qtd_solicitada, $qtd_entregue = null)
    {
        $this->setId_requisicao($id_requisicao);
        $this->setId_produto($id_produto);
        $this->setQtd_solicitada($qtd_solicitada);
        $this->setQtd_entregue($qtd_entregue);
    }

    public function getId_item_requisicao()
    {
        return $this->id_item_requisicao;
    }

    public function getId_requisicao()
    {
        return $this->id_requisicao;
    }

    public function getId_produto()
    {
        return $this->id_produto;
    }

    public function getQtd_solicitada()
    {
        return $this->qtd_solicitada;
    }

    public function getQtd_entregue()
    {
        return $this->qtd_entregue;
    }

    public function setId_item_requisicao($id_item_requisicao)
    {
        $this->id_item_requisicao = Requisicao::validarId($id_item_requisicao);
    }

    public function setId_requisicao($id_requisicao)
    {
        $this->id_requisicao = Requisicao::validarId($id_requisicao);
    }

    public function setId_produto($id_produto)
    {
        $this->id_produto = Requisicao::validarId($id_produto);
    }

    public function setQtd_solicitada($qtd_solicitada)
    {
        $quantidade = self::validarQuantidade($qtd_solicitada);
        if ($this->qtd_entregue !== null && $this->qtd_entregue > $quantidade) {
            throw new InvalidArgumentException('A quantidade solicitada não pode ser menor que a entregue.', 400);
        }
        $this->qtd_solicitada = $quantidade;
    }

    public static function validarQuantidade(mixed $valor): int
    {
        if ((!is_int($valor) && !is_string($valor))
            || filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new InvalidArgumentException('A quantidade solicitada deve ser um inteiro positivo.', 400);
        }
        return (int) $valor;
    }

    public function setQtd_entregue($qtd_entregue)
    {
        $this->qtd_entregue = $qtd_entregue === null
            ? null : self::validarEntrega($qtd_entregue, $this->qtd_solicitada);
    }

    public static function validarEntrega(mixed $valor, int $solicitada): int
    {
        $limites = ['min_range' => 0, 'max_range' => $solicitada];
        if ((!is_int($valor) && !is_string($valor))
            || filter_var($valor, FILTER_VALIDATE_INT, ['options' => $limites]) === false) {
            throw new InvalidArgumentException('A quantidade entregue deve estar entre zero e a quantidade solicitada.', 400);
        }
        return (int) $valor;
    }
}
