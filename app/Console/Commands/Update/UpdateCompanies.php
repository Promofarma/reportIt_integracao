<?php

namespace App\Console\Commands\Update;

use GuzzleHttp\Client;
use App\Http\Headers;
use Illuminate\Console\Command;
use App\Console\UrlBase;
use App\Models\CompaniesWorkplace;
use App\Models\RegisteredCompanyWorkplace;
use App\Models\Logs;

class UpdateCompanies extends Command
{
    protected $signature = "report:updatedecompanies";

    protected $description = "Comando para atualizar o nome dos locais de trabalho (estabelecimentos) na API Report It";


    protected const UPDATE_FIELDS = [
        'id',
        'uf',
        'companyId',
        'name',
        'type',
        'document',
        'subscriptionType',
        'subscriptionDocument',
        'technicalResponsible',
        'technicalResponsibleSignature',
        'companyResponsible',
        'companyResponsibleSignature',
    ];

    protected function getUrlBase()
    {
        $UrlBase = new UrlBase();
        return $UrlBase->getUrlBaseLg();
    }

    public function handle()
    {
        $client = new Client();
        $headers = Headers::getHeaders();
        $url_base = $this->getUrlBase();
        $command = "companyworkplaces/update";
        $urlCompleta = $url_base . $command;

        try {
            $res = $client->get($url_base . "companyworkplaces/getAll", ['headers' => $headers]);
            $workplacesApi = collect(json_decode($res->getBody()->getContents(), true) ?? [])
                ->keyBy(fn($item) => (string) $item['id']);
        } catch (\Throwable $e) {
            Logs::createLog("companyworkplaces/getAll - Erro na requisição", "erro", date_format(now(), 'd-m-Y H:i:s'));
            $this->error("Erro ao listar locais de trabalho: " . $e->getMessage());
            return 1;
        }

        $companiesToUpdate = $this->getCompaniesToUpdate($workplacesApi);

        if ($companiesToUpdate->isEmpty()) {
            $this->info("Nenhum local de trabalho pendente de atualização.");
            return 0;
        }

        foreach ($companiesToUpdate as $company) {
            $current = $company['current'];

            $body = collect($current)->only(self::UPDATE_FIELDS)->all();
            $body['name'] = $company['name'];

            // UF é obrigatória no update; usa a do cadastro quando o local está sem UF na Report It.
            if (empty($body['uf'])) {
                $body['uf'] = $company['uf'];
            }

            try {
                $client->put($urlCompleta, [
                    'headers' => $headers,
                    'json'    => $body,
                ]);

                RegisteredCompanyWorkplace::where('ID_REPORT_IT', $current['id'])->update([
                    'NAME' => $company['name'],
                ]);

                Logs::createLog($command . " - " . $company['name'], "sucess", date_format(now(), 'd-m-Y H:i:s'));
                $this->info("Local de trabalho atualizado: {$current['document']} - {$current['name']} -> {$company['name']}");
            } catch (\GuzzleHttp\Exception\ClientException $e) {
                Logs::createLog($command . " - " . $company['name'], "erro", date_format(now(), 'd-m-Y H:i:s'));
                $this->error(
                    "Erro ao atualizar local de trabalho {$current['document']} - {$company['name']}: " .
                        $e->getResponse()->getBody()->getContents()
                );
            } catch (\Throwable $e) {
                Logs::createLog($command . " - " . $company['name'], "erro", date_format(now(), 'd-m-Y H:i:s'));
                $this->error("Erro ao atualizar local de trabalho {$current['document']} - {$company['name']}: " . $e->getMessage());
            }
        }

        return 0;
    }


    public function getCompaniesToUpdate($workplacesApi)
    {
        $registered = $this->getAllCompaniesRegistered()
            ->keyBy(fn($item) => trim($item->DOCUMENT));

        $result = collect();

        foreach ($this->getAllCompanies()->groupBy(fn($item) => trim($item->INSCRICAO_FEDERAL)) as $document => $rows) {
            if (!$registered->has($document)) {
                continue;
            }

            $names = $rows->map(fn($item) => trim($item->NOME))->unique();


            if ($names->count() > 1) {
                $this->warn("CNPJ {$document} possui mais de um nome ({$names->implode(' | ')}). Ignorado.");
                continue;
            }

            $idReportIt = (string) $registered[$document]->ID_REPORT_IT;

            if (!$workplacesApi->has($idReportIt)) {
                $this->warn("Local de trabalho {$idReportIt} ({$document}) não encontrado na Report It. Ignorado.");
                continue;
            }

            $current = $workplacesApi[$idReportIt];
            $name = $names->first();

            if ($name !== trim($current['name'] ?? '')) {
                $result->push([
                    'current' => $current,
                    'name'    => $name,
                    'uf'      => strtoupper(trim($rows->first()->UF ?? '')) ?: null,
                ]);
            }
        }

        return $result;
    }

    public function getAllCompanies()
    {
        return CompaniesWorkplace::getAllCompanies();
    }

    public function getAllCompaniesRegistered()
    {
        return CompaniesWorkplace::getAllCompaniesRegistered();
    }
}
