<?php

class RelatorioItem
{

    private $relatorio;
    private $origem;
    private $destino;
    private $tipo;
    private $tiposEntrada;
    private $tiposSaida;
    private $responsavel;
    private $periodo; // Array('inicio' => data de inicio, 'fim' => data de fim)
    private $almoxarifado;
    private $mostrarZerado;
    private $tipoMedia;
    private $modoRequisicao;

    public function __construct($relat, $o_d, $t, $tsE, $tsS, $resp, $p, $a, $z = false, $tipoMedia = 'dia', $modoRequisicao = 'movimentados')
    {
        $this
            ->setRelatorio($relat)
            ->setOrigem($o_d)
            ->setDestino($o_d)
            ->setTipo($t)
            ->setTiposEntrada($tsE)
            ->setTiposSaida($tsS)
            ->setResponsavel($resp)
            ->setPeriodo($p)
            ->setAlmoxarifado($a)
            ->setMostrarZerado($z)
            ->setTipoMedia($tipoMedia)
            ->setModoRequisicao($modoRequisicao);
    }

    public function hasValue()
    {
        return ($this->getOrigem()
            || $this->getTipo()
            || $this->getTiposEntrada()
            || $this->getTiposSaida()
            || $this->getResponsavel()
            || $this->getPeriodo()['inicio']
            || $this->getPeriodo()['fim']
            || $this->getAlmoxarifado()
            || $this->getMostrarZerado()
        );
    }

    public static function idOpcional($valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        if ((!is_int($valor) && !is_string($valor))
            || filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new InvalidArgumentException('Identificador inválido.', 400);
        }
        return (int) $valor;
    }

    public static function validarPeriodo($inicio, $fim): void
    {
        foreach ([$inicio, $fim] as $data) {
            if ($data === null || $data === '') {
                continue;
            }
            if (!is_string($data) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $data, $partes)
                || !checkdate($partes[2], $partes[3], $partes[1])) {
                throw new InvalidArgumentException('Data inválida.', 400);
            }
        }
        if ($inicio && $fim && $inicio > $fim) {
            throw new InvalidArgumentException('Aviso: A data de início é maior que a data de fim.', 400);
        }
    }

    public function getRelatorio()
    {
        return $this->relatorio;
    }

    public function setRelatorio($relatorio)
    {
        if (!in_array($relatorio, ['entrada', 'saida', 'estoque', 'requisicao', 'itens_compra'], true)) {
            throw new InvalidArgumentException('Tipo de relatório inválido.', 400);
        }
        $this->relatorio = $relatorio;

        return $this;
    }

    public function getOrigem()
    {
        return $this->origem;
    }

    public function setOrigem($origem)
    {
        $this->origem = self::idOpcional($origem);

        return $this;
    }

    public function getTipo()
    {
        return $this->tipo;
    }

    public function setTipo($tipo)
    {
        $this->tipo = self::idOpcional($tipo);

        return $this;
    }

    public function getResponsavel()
    {
        return $this->responsavel;
    }

    public function setResponsavel($responsavel)
    {
        $this->responsavel = self::idOpcional($responsavel);

        return $this;
    }

    public function getPeriodo()
    {
        return $this->periodo;
    }

    public function setPeriodo($periodo)
    {
        if (!is_array($periodo)) {
            throw new InvalidArgumentException('Período inválido.', 400);
        }
        $inicio = $periodo['inicio'] ?? '';
        $fim = $periodo['fim'] ?? '';
        self::validarPeriodo($inicio, $fim);
        $this->periodo = compact('inicio', 'fim');

        return $this;
    }

    public function getAlmoxarifado()
    {
        return $this->almoxarifado;
    }

    public function setAlmoxarifado($almoxarifado)
    {
        $this->almoxarifado = self::idOpcional($almoxarifado);

        return $this;
    }

    public function getDestino()
    {
        return $this->destino;
    }

    public function setDestino($destino)
    {
        $this->destino = self::idOpcional($destino);

        return $this;
    }

    public function getMostrarZerado()
    {
        return $this->mostrarZerado;
    }

    public function setMostrarZerado($mostrarZerado)
    {
        if (!is_bool($mostrarZerado)) {
            throw new InvalidArgumentException('Opção de estoque inválida.', 400);
        }
        $this->mostrarZerado = $mostrarZerado;

        return $this;
    }

    public function getTipoMedia()
    {
        return $this->tipoMedia;
    }

    public function setTipoMedia($tipoMedia)
    {
        $tiposPermitidos = ['dia', 'mes', 'ano'];

        if (!in_array($tipoMedia, $tiposPermitidos, true)) {
            $tipoMedia = 'dia';
        }

        $this->tipoMedia = $tipoMedia;

        return $this;
    }

    public function getModoRequisicao()
    {
        return $this->modoRequisicao;
    }

    public function setModoRequisicao($modoRequisicao)
    {
        $modosPermitidos = ['movimentados', 'completo'];

        if (!in_array($modoRequisicao, $modosPermitidos, true)) {
            $modoRequisicao = 'movimentados';
        }

        $this->modoRequisicao = $modoRequisicao;

        return $this;
    }

    public static function normalizarTipos($tipos)
    {
        if (!is_array($tipos)) {
            throw new InvalidArgumentException('Seleção de tipos inválida.', 400);
        }

        $ids = [];
        foreach ($tipos as $tipo) {
            $id = self::idOpcional($tipo);
            if ($id === null) {
                throw new InvalidArgumentException('Seleção de tipos inválida.', 400);
            }
            $ids[] = $id;
        }
        return array_values(array_unique($ids));
    }

    public function getTiposEntrada()
    {
        return $this->tiposEntrada;
    }

    public function setTiposEntrada($tiposEntrada)
    {
        $this->tiposEntrada = self::normalizarTipos($tiposEntrada);

        return $this;
    }

    public function getTiposSaida()
    {
        return $this->tiposSaida;
    }

    public function setTiposSaida($tiposSaida)
    {
        $this->tiposSaida = self::normalizarTipos($tiposSaida);

        return $this;
    }
}
