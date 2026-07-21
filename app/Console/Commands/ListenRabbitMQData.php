<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;

class ListenRabbitMQData extends Command
{
    // Tambahkan parameter {kunci_routing} di belakang perintah
    protected $signature = 'app:listen-rmq {kunci_routing}';
    protected $description = 'Mendengarkan RabbitMQ berdasarkan Routing Key tertentu';

    public function handle()
    {
        $routingKey = $this->argument('kunci_routing');
        $this->info(" [*] STANDBY menunggu data di jalur: " . strtoupper($routingKey));

        $connection = new AMQPStreamConnection('127.0.0.1', 5672, 'khadafi', 'hydro123');
        $channel = $connection->channel();

        // 1. Deklarasikan Exchange
        $exchangeName = 'sensor_hub';
        $channel->exchange_declare($exchangeName, 'direct', false, false, false);

        // 2. Buat nama antrean permanen berdasarkan parameter terminal (misal: antrean_jalur_suhu)
        $queueName = 'antrean_' . $routingKey;

        // 3. Deklarasi Antrean Permanen
        // Parameter: nama, passive, durable (true biar awet), exclusive (false), auto_delete (false)
        $channel->queue_declare($queueName, false, true, false, false);

        // Mengatur agar listener ini cuma mengambil maksimal 10 tugas sekaligus
        $channel->basic_qos(null, 10, null);
        
        // 4. KUNCI ROUTING: Hubungkan antrean ini ke Exchange
        $channel->queue_bind($queueName, $exchangeName, $routingKey);

        $callback = function ($msg) {
            $this->comment(" [v] Paket Diterima! Isi: " . $msg->body);
        };

        $channel->basic_consume($queueName, '', false, true, false, false, $callback);

        while ($channel->is_open()) {
            $channel->wait();
        }
    }
}