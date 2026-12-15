<?php

namespace api\modules\matPat\requisicao;

class Requisicao
{
    public const ID_RECURSO = 27;

    private $id_requisicao;
    private $id_destino;
    private $id_almoxarifado;
    private $id_solicitante;
    private $dataHora;
    private ?string $dataEntregaDesejada = null;
    private $status;

    public function __construct($id_destino, $id_almoxarifado, $id_solicitante, $dataHora = null, $status = 'pendente', private ?int $idAlmoxarifadoDestino = null)
    {
        $this->id_destino = $id_destino;
        $this->id_almoxarifado = $id_almoxarifado;
        $this->id_solicitante = $id_solicitante;
        $this->dataHora = $dataHora;
        $this->status = $status;
    }

    public function getId_requisicao()
    {
        return $this->id_requisicao;
    }

    public function getId_destino()
    {
        return $this->id_destino;
    }

    public function getIdAlmoxarifadoDestino(): ?int
    {
        return $this->idAlmoxarifadoDestino;
    }

    public function getId_almoxarifado()
    {
        return $this->id_almoxarifado;
    }

    public function getId_solicitante()
    {
        return $this->id_solicitante;
    }

    public function getDataHora()
    {
        return $this->dataHora;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function getDataEntregaDesejada(): ?string
    {
        return $this->dataEntregaDesejada;
    }

    public function setDataEntregaDesejada(?string $dataEntregaDesejada): void
    {
        $this->dataEntregaDesejada = $dataEntregaDesejada;
    }

    public function setId_requisicao($id_requisicao)
    {
        $this->id_requisicao = $id_requisicao;
    }

    public function setId_destino($id_destino)
    {
        $this->id_destino = $id_destino;
    }

    public function setId_almoxarifado($id_almoxarifado)
    {
        $this->id_almoxarifado = $id_almoxarifado;
    }

    public function setId_solicitante($id_solicitante)
    {
        $this->id_solicitante = $id_solicitante;
    }

    public function setDataHora($dataHora)
    {
        $this->dataHora = $dataHora;
    }

    public function setStatus($status)
    {
        $this->status = $status;
    }
}
