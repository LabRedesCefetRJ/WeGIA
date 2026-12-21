<?php

final class MediaConsumo
{
    public static function divisorSql(array $periodo, string $tipoMedia, array &$params): string
    {
        $inicio = 'COALESCE((SELECT MIN(data) FROM saida WHERE ativo = 1), CURDATE())';
        $fim = 'CURDATE()';
        if (!empty($periodo['inicio'])) {
            $inicio = ':inicioDivisor';
            $params[$inicio] = $periodo['inicio'];
        }
        if (!empty($periodo['fim'])) {
            $fim = ':fimDivisor';
            $params[$fim] = $periodo['fim'];
        }
        $dias = "(TIMESTAMPDIFF(DAY, $inicio, $fim) + 1)";

        switch ($tipoMedia) {
            case 'mes':
                return "GREATEST(ROUND($dias / 30), 1)";
            case 'ano':
                return "GREATEST(ROUND($dias / 365), 1)";
            default:
                return "GREATEST($dias, 1)";
        }
    }
}
