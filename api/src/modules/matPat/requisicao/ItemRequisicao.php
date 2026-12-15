<?php

namespace api\modules\matPat\requisicao;

class ItemRequisicao
{
    private $id_item_requisicao;
    private $id_requisicao;
    private $id_produto;
    private $qtd_solicitada;
    private $qtd_entregue;

    public function __construct($id_requisicao, $id_produto, $qtd_solicitada, $qtd_entregue = null)
    {
        $this->id_requisicao = $id_requisicao;
        $this->id_produto = $id_produto;
        $this->qtd_solicitada = $qtd_solicitada;
        $this->qtd_entregue = $qtd_entregue;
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
        $this->id_item_requisicao = $id_item_requisicao;
    }

    public function setId_requisicao($id_requisicao)
    {
        $this->id_requisicao = $id_requisicao;
    }

    public function setId_produto($id_produto)
    {
        $this->id_produto = $id_produto;
    }

    public function setQtd_solicitada($qtd_solicitada)
    {
        $this->qtd_solicitada = $qtd_solicitada;
    }

    public function setQtd_entregue($qtd_entregue)
    {
        $this->qtd_entregue = $qtd_entregue;
    }
}
