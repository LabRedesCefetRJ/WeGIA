<?php 
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'Conexao.php';
require_once dirname(__FILE__, 2) . DIRECTORY_SEPARATOR . 'dao' . DIRECTORY_SEPARATOR . 'ParentescoDAO.php';

class ParentescoControle {
    private $parentescoDAO;

    public function __construct(?ParentescoDAO $parentescoDAO = null) {
        $this->parentescoDAO = $parentescoDAO ?? new ParentescoDAO(Conexao::connect());
    }

    public function getAll() {
        try {
            $parentescos = $this->parentescoDAO->listarParentescos();
            echo json_encode($parentescos);
        
        } catch (PDOException $e) {
            error_log("Erro {$e->getCode()}: Falha ao buscar parentescos: {$e->getMessage()} em {$e->getFile()} na linha {$e->getLine()}");
            http_response_code(500);
            echo json_encode(["erro" => "Erro ao buscar parentescos."]);        
        }
    }
}