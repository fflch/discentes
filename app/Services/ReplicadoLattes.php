<?php

namespace App\Services;

use SimpleXMLElement;
use Uspdev\Replicado\DB;
use Uspdev\Replicado\Replicado;
use Uspdev\Replicado\Uteis;

/**
 * Currículos Lattes no replicado (DIM_PESSOA_XMLUSP), como em Uspdev\Replicado\Lattes.
 * As consultas são feitas aqui porque Lattes::obterZip() descarta a configuração
 * passada em setConfig() e deixa de funcionar com config:cache.
 */
class ReplicadoLattes extends ReplicadoAlunos
{
    /** Currículo completo, ou null se o arquivo não puder ser lido */
    public function xml(string $idLattes): ?SimpleXMLElement
    {
        // busca pela chave primária: por codpes leva mais de 2s por currículo
        // com sybase = true a conversão para UTF-8 estraga o zip
        Replicado::getInstance()->sybase = false;
        try {
            $linha = DB::fetch('SELECT imgarqxml FROM DIM_PESSOA_XMLUSP WHERE idfpescpq = :id', ['id' => $idLattes]);
        } finally {
            Replicado::getInstance()->sybase = (bool) config('replicado.sybase');
        }

        $xml = $linha ? Uteis::unzip($linha['imgarqxml']) : false;

        return $xml ? (@simplexml_load_string($xml) ?: null) : null;
    }
}
