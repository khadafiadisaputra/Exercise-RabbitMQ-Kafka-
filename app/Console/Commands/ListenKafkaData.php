<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use longlang\phpkafka\Consumer\Consumer;
use longlang\phpkafka\Consumer\ConsumerConfig;
use longlang\phpkafka\Consumer\ConsumeMessage;
use App\Models\SensorData;

class ListenKafkaData extends Command
{
    protected $signature = 'app:listen-kafka';
    protected $description = 'Mendengarkan stream data Kafka dan menyimpannya ke Database (Manual ACK)';

    public function handle()
    {
        $config = new ConsumerConfig();
        
        // Konfigurasi Server
        $config->setBootstrapServer(env('KAFKA_BOOTSTRAP_SERVERS', '127.0.0.1:9092'));
        $config->setTopic('sensor_stream');
        
        // Otentikasi SASL
        $config->setSasl([
            'type'     => \longlang\phpkafka\Sasl\PlainSasl::class,
            'username' => env('KAFKA_SASL_USERNAME', 'user_kafka'),
            'password' => env('KAFKA_SASL_PASSWORD', 'KafkaSecure456'),
        ]);
        
        // Group ID Dinamis
        $config->setGroupId(env('KAFKA_CONSUMER_GROUP_ID', 'hydro_pantang_menyerah_v5'));
        
        // ID Unik per Terminal
        $config->setGroupInstanceId('worker_' . uniqid()); 
        
        $config->setAutoCommit(false); 

        // Info di Terminal
        $this->warn("==================================================");
        $this->warn("GROUP ID    : " . $config->getGroupId());
        $this->warn("INSTANCE ID : " . $config->getGroupInstanceId());
        $this->warn("==================================================");

        $this->info(" [*] Pihak Penerima KAFKA STANDBY (Database Mode). Menunggu stream data...");

        $consumer = new Consumer($config, function (ConsumeMessage $message) {
            $payload = $message->getValue();
            $data = json_decode($payload, true);

            try {
                // LOGIKA IDEMPOTENCY (ANTI-DUPLIKAT)
                $isDuplicate = SensorData::where('sensor_id', $data['sensor_id'])
                    ->where('timestamp', $data['timestamp'])
                    ->exists();

                if (!$isDuplicate) {
                    SensorData::create([
                        'sensor_id' => $data['sensor_id'],
                        'ph_level'  => $data['ph_level'],
                        'suhu_air'  => $data['suhu_air'],
                        'timestamp' => $data['timestamp']
                    ]);
                    $this->info(" [v] Sukses masuk DB: " . $data['sensor_id'] . " (pH: " . $data['ph_level'] . " | Suhu: " . $data['suhu_air'] . "°C)");
                } else {
                    $this->warn(" [-] SKIP (Data Duplikat): " . $data['sensor_id'] . " pada " . $data['timestamp']);
                }

                $message->getConsumer()->ack($message);

            } catch (\Exception $e) {
                $this->error(" [x] Gagal menyimpan data ke DB! Pesan dibatalkan.");
            }
        });

        $consumer->start();
    }
}