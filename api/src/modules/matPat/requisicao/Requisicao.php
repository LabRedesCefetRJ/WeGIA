<?php

namespace api\modules\matPat\requisicao;

use InvalidArgumentException;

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
    private ?int $idAlmoxarifadoDestino = null;

    public function __construct($id_destino, $id_almoxarifado, $id_solicitante, $dataHora = null, $status = 'pendente', $idAlmoxarifadoDestino = null)
    {
        $this->setId_destino($id_destino);
        $this->setId_almoxarifado($id_almoxarifado);
        $this->setId_solicitante($id_solicitante);
        $this->setDataHora($dataHora);
        $this->setStatus($status);
        $this->setIdAlmoxarifadoDestino($idAlmoxarifadoDestino);
    }

    public static function validarId(mixed $valor): int
    {
        if ((!is_int($valor) && !is_string($valor))
            || filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new InvalidArgumentException('Identificador inválido.', 400);
        }
        return (int) $valor;
    }

    public function setIdAlmoxarifadoDestino(mixed $valor): void
    {
        $id = $valor === null ? null : self::validarId($valor);
        if ($id !== null && $id === $this->id_almoxarifado) {
            throw new InvalidArgumentException('Os almoxarifados de origem e destino devem ser diferentes.', 400);
        }
        $this->idAlmoxarifadoDestino = $id;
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

    public function setDataEntregaDesejada(mixed $dataEntregaDesejada): void
    {
        self::validarDatas($this->dataHora, $dataEntregaDesejada);
        $this->dataEntregaDesejada = $dataEntregaDesejada;
    }

    public function setId_requisicao($id_requisicao)
    {
        $this->id_requisicao = self::validarId($id_requisicao);
    }

    public function setId_destino($id_destino)
    {
        $this->id_destino = $id_destino === null ? null : self::validarId($id_destino);
    }

    public function setId_almoxarifado($id_almoxarifado)
    {
        $id = self::validarId($id_almoxarifado);
        if ($id === $this->idAlmoxarifadoDestino) {
            throw new InvalidArgumentException('Os almoxarifados de origem e destino devem ser diferentes.', 400);
        }
        $this->id_almoxarifado = $id;
    }

    public function setId_solicitante($id_solicitante)
    {
        $this->id_solicitante = self::validarId($id_solicitante);
    }

    public function setDataHora($dataHora)
    {
        self::validarDatas($dataHora, $this->dataEntregaDesejada);
        $this->dataHora = $dataHora;
    }

    private static function validarDatas(mixed $dataHora, mixed $entrega): void
    {
        foreach (['Y-m-d H:i:s' => $dataHora, 'Y-m-d' => $entrega] as $formato => $valor) {
            if ($valor === null) {
                continue;
            }
            if (!is_string($valor) || str_contains($valor, "\0")
                || !preg_match('/^[1-9][0-9]{3}-/', $valor)
                || !($data = \DateTimeImmutable::createFromFormat('!' . $formato, $valor))
                || $data->format($formato) !== $valor) {
                throw new InvalidArgumentException(
                    $formato === 'Y-m-d' ? 'Data de entrega desejada inválida.' : 'Data e hora da requisição inválidas.', 400
                );
            }
        }
        if ($entrega !== null && $dataHora !== null && $entrega < substr($dataHora, 0, 10)) {
            throw new InvalidArgumentException('A data de entrega desejada deve ser igual ou posterior à data da requisição.', 400);
        }
    }

    public function setStatus($status)
    {
        if (!in_array($status, ['pendente', 'concluida', 'parcial'], true)) {
            throw new InvalidArgumentException('Status da requisição inválido.', 400);
        }
        $this->status = $status;
    }
}
