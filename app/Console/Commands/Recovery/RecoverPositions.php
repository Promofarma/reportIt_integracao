<?php


namespace App\Console\Commands\Recovery;

use Illuminate\Console\Command;
use App\Http\Headers;
use App\Console\UrlBase;
use GuzzleHttp\Client;
use App\Models\RegisteredDepartments;
use App\Models\RegisteredPositions;
use App\Models\Logs;

class RecoverPositions  extends Command
{

    protected $signature = "report:recoverpositions";

    protected $description = "Comando para recuperar departamentos na API Report It";

    public function getUrlBase()
    {
        $UrlBase = new UrlBase();
        return $UrlBase->getUrlBaseLg();
    }

    public function handle()
    {
        $client = new Client();
        $headers = Headers::getHeaders();
        $url_base = $this->getUrlBase();


        $command = "positions/getAll";
        $urlCompleta = $url_base . $command;



        try {
            $res = $client->get($urlCompleta, [
                'headers' => $headers
            ]);

            $response = json_decode($res->getBody()->getContents(), true) ?? [];
        } catch (\Throwable $e) {
            Logs::createLog($command . " - Erro na requisição", "erro", date_format(now(), 'd-m-Y H:i:s'));
            $this->error("Erro na requisição {$command}: " . $e->getMessage());
            return 1;
        }
        foreach ($response as $positions) {

            try {
                RegisteredPositions::savePositions($positions['id'], $positions['companyId'], $positions['code'], $positions['title'], $positions['description'], $positions['insertDateTime'], $positions['cboCode']);
                Logs::createLog($command . " - " . $positions['title'], "sucess", date_format(now(), 'd-m-Y H:i:s'));
                $this->info('Cargos recuperados com sucesso!');
            } catch (\Throwable $e) {

                Logs::createLog($command . " - " . ($positions['title'] ?? ''), "erro", date_format(now(), 'd-m-Y H:i:s'));

                $this->error("Erro ao salvar cargo " . ($positions['title'] ?? '') . ": " . $e->getMessage());
                continue;
            }
        }

        return 0;
    }
}
