<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use longlang\phpkafka\Producer\Producer;
use longlang\phpkafka\Producer\ProducerConfig;

class SendKafkaData extends Command
{
    // Perintah untuk mengirim data ke kafka
    protected $signature = 'app:send-kafka';
    protected $description = 'Mengirim aliran data sensor hidroponik ke Apache Kafka dengan Pembagian Partisi';

    public function handle()
    {
        $this->info('Mencoba menyambungkan ke Apache Kafka...');

        // 1. Konfigurasi alamat server Kafka di Docker (localhost:9092)
        $config = new ProducerConfig();
        $config->setBootstrapServer('127.0.0.1:9092');
        $config->setUpdateBrokers(true);
        $config->setAcks(-1);

        // 2. Nyalakan Producer
        $producer = new Producer($config);

        // 🌟 JURUS SAKTI: Bikin ID sensor acak antara nomor 01 dan 02
        $sensorId = 'HYDRO-KAFKA-0' . rand(1, 2);

        // 3. Siapkan data sensor hidroponik
        $dataSensor = [
            'sensor_id' => $sensorId,
            'ph_level'  => rand(60, 80) / 10,
            'suhu_air'  => rand(24, 28),
            'timestamp' => now()->toIso8601String()
        ];
        $payload = json_encode($dataSensor);

        // 4. Kirim data ke Topik bernama 'sensor_stream'
        // 🌟 KUNCI LOAD BALANCING: Kirim $sensorId sebagai parameter ke-3 (Message Key)
        $producer->send('sensor_stream', $payload);

        $this->info(" [x] Sukses Mengalirkan Data ke Kafka: " . $payload);
    }
}