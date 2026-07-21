<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use App\Models\SensorLog;

class RabbitMQConsumer extends Command
{
    // Nama perintah yang akan dipanggil di terminal nanti
    protected $signature = 'rabbitmq:consume';
    protected $description = 'Mengkonsumsi data sensor dari RabbitMQ dan simpan ke MySQL';

    public function handle()
    {
        $this->info("🤖 Worker RabbitMQ mulai berjalan... Menunggu data sensor masuk.");

        // 1. Konek ke RabbitMQ (Sudah dinamis pakai .env dan VHOST)
        $connection = new AMQPStreamConnection(
            env('RABBITMQ_HOST', '127.0.0.1'),
            env('RABBITMQ_PORT', 5672),
            env('RABBITMQ_USER', 'admin_pln'),
            env('RABBITMQ_PASSWORD', 'SecretPLN123!'),
            env('RABBITMQ_VHOST', '/hydro_project')
        );
        $channel = $connection->channel();

        $channel->queue_declare('sensor_dapi_queue', false, true, false, false);

        // 2. Fungsi Callback saat data diterima dari antrean
        $callback = function ($msg) {
            $rawData = json_encode(json_decode($msg->body), JSON_PRETTY_PRINT);
            $this->info("📥 Data diambil dari RabbitMQ:\n" . $rawData);

            // Parsing data JSON menjadi array
            $data = json_decode($msg->body, true);

            // 3. Simpan permanen ke MySQL via Eloquent ORM
            SensorLog::create([
                'ph' => $data['ph'],
                'suhu' => $data['suhu'],
                'recorded_at' => date('Y-m-d H:i:s', strtotime($data['timestamp'])),
            ]);

            $this->warn("💾 Sukses diamankan ke Database MySQL!");
            
            // Kirim sinyal ke RabbitMQ kalau pesan sukses diproses
            $msg->ack();
        };

        // Mulai mendengarkan antrean
        $channel->basic_consume('sensor_dapi_queue', '', false, false, false, false, $callback);

        // Biar terminalnya terus berjalan standby
        while ($channel->is_open()) {
            $channel->wait();
        }

        $channel->close();
        $connection->close();
    }
}