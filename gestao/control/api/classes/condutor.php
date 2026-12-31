<?php
require_once __DIR__ . '/../../../../config/queries.php';
    date_default_timezone_set('America/Sao_Paulo');
    class Condutor
    {
        public function showAll()
        {
            $db_name = "bdfrota";
            $con = app_db_for_name($db_name);
            $sql = "SELECT * FROM bdfrota.tbcondutor;";

            $sql = app_prepare_strict($con, $sql);
            app_stmt_execute($sql);

            $resultados = array();
            
            while($row = $sql->fetch(PDO::FETCH_ASSOC)){
                $row = array_map('utf8_encode', $row);
                $resultados[] = $row;
            }

            if(!$resultados){
                throw new Exception("Nenhum condutor encontrado");
            }else{
                return $resultados;
            }
        }
        public function select($dados_condutor)
        {
            $db_name = "bdfrota";
            $con = app_db_for_name($db_name);
            $sql = "SELECT f.nome as nome, f.matricula as matricula, f.cpf as cpf, cn.numcnh as cnh, f.ccusto as centrocusto FROM bdfrota.tbcondutor c join bdcorp.tbfuncionario f on c.matricula = f.matricula join bdfrota.tbcnh cn on c.matricula = cn.matricula where f.nome like '%$dados_condutor%' or f.matricula like '%$dados_condutor%' or f.ccusto like '%$dados_condutor%' or cn.numcnh like '%$dados_condutor%' group by f.matricula limit 10";

            $sql = app_prepare_strict($con, $sql);
            app_stmt_execute($sql);

            $resultados = array();
            
            while($row = $sql->fetch(PDO::FETCH_ASSOC)){
                $row = array_map('utf8_encode', $row);
                $resultados[] = $row;
            }

            if(!$resultados){
                throw new Exception("Nenhum condutor encontrado");
            }else{
                return $resultados;
            }
        }
    }
