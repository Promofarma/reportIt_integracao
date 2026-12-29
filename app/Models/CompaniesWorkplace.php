<?php

namespace App\Models;

use App\Models\RegisteredCompanyWorkplace;
use Illuminate\Support\Facades\DB;

class CompaniesWorkplace extends Companies
{

    protected $connection = 'sqlsrv';

    public function getCompaniesToRegister()
    {
        
        $AllCompaniesRegistered = self::getAllCompaniesRegistered();

        $AllCompanies = self::getAllCompanies();

        return $AllCompanies->whereNotIn('INSCRICAO_FEDERAL', $AllCompaniesRegistered->pluck('DOCUMENT'));

    }

   
    public static function getAllCompanies()
    {
        return self::query()
            ->select(
                'PESSOAS_JURIDICAS.INSCRICAO_FEDERAL',
                DB::raw("REPLACE(CENTROS_CUSTO.DESCRICAO, 'CC - ', '') AS NOME"),
                'ENDERECOS.ESTADO AS UF'
            )->join('CENTROS_CUSTO', function ($join) {
                $join->on('LG_IMPORTA_FUNCIONARIOS.CENTRO_CUSTO', '=', 'CENTROS_CUSTO.OBJETO_CONTROLE');
            })->join('EMPRESAS_USUARIAS', function ($join) {
                $join->on('EMPRESAS_USUARIAS.EMPRESA_USUARIA', '=', 'CENTROS_CUSTO.EMPRESA_USUARIA');
            })->join('PESSOAS_JURIDICAS', function ($join) {
                $join->on('PESSOAS_JURIDICAS.ENTIDADE', '=', 'EMPRESAS_USUARIAS.ENTIDADE')
                    ->where('PESSOAS_JURIDICAS.CADASTRO_ATIVO', 'S');
            })->join('ENTIDADES', function ($join) {
                $join->on('ENTIDADES.ENTIDADE', '=', 'EMPRESAS_USUARIAS.ENTIDADE');
            })->join('ENDERECOS', function ($join) {
                $join->on('ENTIDADES.ENTIDADE', '=', 'ENDERECOS.ENTIDADE');
            })
            ->distinct()
            ->orderBy('PESSOAS_JURIDICAS.INSCRICAO_FEDERAL', 'ASC')
            ->get();
    }

    public static function getAllCompaniesRegistered()
    {
        return RegisteredCompanyWorkplace::all();
    }
}