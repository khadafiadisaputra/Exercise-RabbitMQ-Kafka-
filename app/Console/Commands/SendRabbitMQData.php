<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class SendRabbitMQData extends Command
{
    protected $signature = 'app:send-rmq';
    protected $description = 'Mengirim data ke RabbitMQ menggunakan fitur Routing';

    public function handle()
    {
        $connection = new AMQPStreamConnection('127.0.0.1', 5672, 'khadafi', 'hydro123');
        $channel = $connection->channel();

        // 1. Buat Pusat Sortir (Exchange) bertipe 'direct'
        $exchangeName = 'sensor_hub';
        $channel->exchange_declare($exchangeName, 'direct', false, false, false);

        // 2. Siapkan data acak
        $jenisSensor = rand(1, 2) == 1 ? 'jalur_suhu' : 'jalur_ph';
        $nilai = rand(10, 50);
        $data = json_encode(['tipe' => $jenisSensor, 'nilai' => $nilai]);

        // 3. Kirim ke Exchange DENGAN Routing Key
        $msg = new AMQPMessage($data);
        $channel->basic_publish($msg, $exchangeName, $jenisSensor);

        $this->info(" [x] Dikirim ke Exchange via jalur: {$jenisSensor} | Data: {$data}");

        $channel->close();
        $connection->close();
    }
}