<?php


namespace App\Console\Commands\Recovery;

use Illuminate\Console\Command;
use App\Http\Headers;
use App\Console\UrlBase;
use GuzzleHttp\Client;
use App\Models\Users;
use App\Models\Logs;

class RecoverUserDisable  extends Command
{

    protected $signature = "report:recoveruserdisable";

    protected $description = "Comando para recuperar usuários desabilitados na API Report It";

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


        $command = "users/getAll/false/false";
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

        foreach ($response as $item) {
            try {
                Users::saveUsers([$item]);

                Logs::createLog($command . " - " . ($item['login'] ?? ''), "sucess", date_format(now(), 'd-m-Y H:i:s'));
                $this->info('Usuário recuperado com sucesso!');
            } catch (\Throwable $e) {
                Logs::createLog($command . " - " . ($item['login'] ?? ''), "erro", date_format(now(), 'd-m-Y H:i:s'));

                $this->error("Erro ao salvar usuário " . ($item['login'] ?? '') . ": " . $e->getMessage());
                continue;
            }
        }

        return 0;
    }
}
