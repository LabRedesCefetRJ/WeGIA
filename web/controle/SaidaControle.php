<?php
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'html' . DIRECTORY_SEPARATOR . 'seguranca' . DIRECTORY_SEPARATOR . 'sessaoCookie.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'classes' . DIRECTORY_SEPARATOR . 'Util.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'service' . DIRECTORY_SEPARATOR . 'EstoqueService.php';
include_once ROOT .'/classes/Saida.php';
include_once ROOT .'/dao/SaidaDAO.php';
include_once ROOT .'/classes/Destino.php';
include_once ROOT .'/dao/DestinoDAO.php';
include_once ROOT .'/classes/Almoxarifado.php';
include_once ROOT .'/dao/AlmoxarifadoDAO.php';
include_once ROOT .'/classes/TipoSaida.php';
include_once ROOT .'/dao/TipoSaidaDAO.php';
include_once ROOT .'/classes/Isaida.php';
include_once ROOT .'/dao/IsaidaDAO.php';
include_once ROOT .'/classes/Produto.php';
include_once ROOT .'/dao/ProdutoDAO.php';
class SaidaControle
{
    public function verificar(){
        iniciarSessaoWeb();
        extract($_REQUEST);
        Util::definirFusoHorario();
        $horadata = date('Y-m-d H:i');
        $horadata = explode(" ", $horadata);
        $data = $horadata[0];
        $hora = $horadata[1];
        $valor_total = $total_total;
        $responsavel = $_SESSION['id_pessoa'];
        $saida = new Saida($responsavel,$data,$hora,$valor_total);
        
        return $saida;
    }
    
    public function listarTodos(){
        header('Content-Type: application/json; charset=utf-8');

        try{
            $saidaDAO= new SaidaDAO();
            $origens = $saidaDAO->listarTodos();
            
            echo json_encode([
                "sucesso" => true,
                "dados" => $origens
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "sucesso" => false,
                "mensagem" => "Erro ao listar saídas"
            ]);
        }
        
        exit;
    }
    
    public function incluir(){
        header('Content-Type: application/json; charset=utf-8');

        try{
            extract($_REQUEST);
            $saida = $this->verificar();
        

            $saidaDAO = new SaidaDAO();
            $destinoDAO = new DestinoDAO();
            $almoxarifadoDAO = new AlmoxarifadoDAO();
            $TipoSaidaDAO = new TipoSaidaDAO();
            $estoqueService = new EstoqueService();
            $destino = explode("-", $destino);
            $destino = $destino[0];
            $destino = $destinoDAO->listarUm($destino);
            $almoxarifado = $almoxarifadoDAO->listarUm($almoxarifado);
            $idAlmoxarifado = $almoxarifado->getId_almoxarifado();
            $TipoSaida =$TipoSaidaDAO->listarUm($tipo_saida);

            $saida->setId_destino($destino);
            $saida->setId_almoxarifado($almoxarifado);
            $saida->setId_tipo($TipoSaida);

            $saidaDAO->incluir($saida);

            $id_responsavel = $saidaDAO->ultima();
            $id_responsavel = implode("",$id_responsavel);

            $x = 1;
            $id = "id";
            $qtdd = "qtd";
            $valor_unitario = "valor_unitario";
            while($x<=$conta){
                if(isset(${$id.$x})){
                    $isaida = new Isaida(${$qtdd.$x},${$valor_unitario.$x});
                    $isaidaDAO = new IsaidaDAO();
                    $produtoDAO = new ProdutoDAO();
                    //$produto = $produtoDAO->listarUm(${$id.$x});
                    $idProduto = (int) ${$id.$x};
                    $produto = $produtoDAO->listarUm($idProduto);
                    $saida = $saidaDAO->listarUm($id_responsavel);

                    $isaida->setId_produto($produto->getId_produto());
                    $isaida->setId_saida($saida->getId_saida());

                    $isaida = $isaidaDAO->incluir($isaida);

                    $estoqueService->verificarEstoqueMinimo($idProduto, (int) $idAlmoxarifado);

                }
                $x++;
            }

            echo json_encode([
                "sucesso" => true,
                "mensagem" => "Saída cadastrada com sucesso"
            ]);
        } catch (Exception $e){
            http_response_code(400);
            echo json_encode([
                "sucesso" => false,
                "mensagem" => $e->getMessage()
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "sucesso" => false,
                "mensagem" => "Não foi possível cadastrar a saída"
            ]);
        }

        exit;
    }

    public function listarId(){
        extract($_REQUEST);
        try{
            $saidaDAO = new SaidaDAO();
            $saida = $saidaDAO->listarId($id_saida);
            iniciarSessaoWeb();
            $_SESSION['saida'] = $saida;
            header('Location: ' . $nextPage);
            exit;
        } catch (PDOException $e) {
            echo "ERROR: " . $e->getMessage();
        }
    }

    public function listarArquivados()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $saidaDAO = new SaidaDAO();
            $saida = $saidaDAO->listarArquivados();
            echo json_encode([
                "sucesso" => true,
                "dados" => $saida
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode([
                "sucesso" => false,
                "mensagem" => "Erro ao listar saídas arquivadas"
            ]);
        }
    }

    public function anular()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $idSaida = filter_input(INPUT_POST, 'id_saida', FILTER_VALIDATE_INT);

            if (!$idSaida || $idSaida < 1) {
                throw new InvalidArgumentException("ID da saída inválido.");
            }

            $saidaDAO = new SaidaDAO();
            $resultado = $saidaDAO->anular($idSaida);

            if (!empty($resultado['produtos'])) {
                $estoqueService = new EstoqueService();

                foreach ($resultado['produtos'] as $idProduto) {
                    $estoqueService->verificarEstoqueMinimo(
                        (int)$idProduto,
                        (int)$resultado['id_almoxarifado']
                    );
                }
            }

            echo json_encode([
                "sucesso" => true,
                "mensagem" => "Saída anulada com sucesso."
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                "sucesso" => false,
                "mensagem" => $e->getMessage()
            ]);
        }

        exit;
    }

    public function editar()
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $idSaida = filter_input(INPUT_POST, 'id_saida', FILTER_VALIDATE_INT);
            $idDestino = filter_input(INPUT_POST, 'id_destino', FILTER_VALIDATE_INT);
            $idTipo = filter_input(INPUT_POST, 'id_tipo', FILTER_VALIDATE_INT);

            $data = trim($_POST['data'] ?? '');
            $hora = trim($_POST['hora'] ?? '');
            $itensJson = $_POST['itens'] ?? '[]';

            if (!$idSaida || $idSaida < 1) {
                throw new InvalidArgumentException("ID da saída inválido.");
            }

            if (!$idDestino || $idDestino < 1) {
                throw new InvalidArgumentException("Destino inválido.");
            }

            if (!$idTipo || $idTipo < 1) {
                throw new InvalidArgumentException("Tipo de saída inválido.");
            }

            $dataValida = DateTime::createFromFormat('Y-m-d', $data);

            if (!$dataValida || $dataValida->format('Y-m-d') !== $data) {
                throw new InvalidArgumentException("Data inválida.");
            }

            if (!$hora) {
                throw new InvalidArgumentException("Hora inválida.");
            }

            if (strlen($hora) === 5) {
                $hora .= ':00';
            }

            if (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $hora)) {
                throw new InvalidArgumentException("Hora inválida.");
            }

            $itens = json_decode($itensJson, true);

            if (!is_array($itens) || empty($itens)) {
                throw new InvalidArgumentException("Nenhum item informado para edição.");
            }

            $saidaDAO = new SaidaDAO();
            $saidaDAO->editarBasico($idSaida, $data, $hora, $idDestino, $idTipo, $itens);

            if (session_status() === PHP_SESSION_NONE) {
                iniciarSessaoWeb();
            }

            $isaidaDAO = new IsaidaDAO();

            $_SESSION['isaida'] = $isaidaDAO->listarId($idSaida);
            $_SESSION['saidaUnica'] = $saidaDAO->listarUmCompletoPorId($idSaida);

            echo json_encode([
                "sucesso" => true,
                "mensagem" => "Saída atualizada com sucesso."
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                "sucesso" => false,
                "mensagem" => $e->getMessage()
            ]);
        }

        exit;
    }
}