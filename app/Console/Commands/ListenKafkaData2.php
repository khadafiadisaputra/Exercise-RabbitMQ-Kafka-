<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use longlang\phpkafka\Consumer\Consumer;
use longlang\phpkafka\Consumer\ConsumerConfig;
use longlang\phpkafka\Consumer\ConsumeMessage;
use App\Models\SensorData; // Tambahan Model Database

class ListenKafkaData2 extends Command
{
    protected $signature = 'app:listen-kafka-2';
    protected $description = 'Penerima data Kafka Grup 2 (Fitur Baru/Independent)';

    public function handle()
    {
        $config = new ConsumerConfig();
        
        $config->setBootstrapServer(env('KAFKA_BOOTSTRAP_SERVERS', '127.0.0.1:9092'));
        $config->setTopic('sensor_stream');
        
        $config->setSasl([
            'type'     => \longlang\phpkafka\Sasl\PlainSasl::class,
            'username' => env('KAFKA_SASL_USERNAME', 'user_kafka'),
            'password' => env('KAFKA_SASL_PASSWORD', 'KafkaSecure456'),
        ]);
        
        $config->setGroupId(env('KAFKA_CONSUMER_GROUP_ID_2', 'hydro_group_2'));
        
        $config->setGroupInstanceId('worker_2_' . uniqid()); 
        $config->setAutoCommit(false); 

        $this->warn("==================================================");
        $this->warn("GROUP ID (Grup 2): " . $config->getGroupId());
        $this->warn("==================================================");

        $this->info(" [*] Pihak Penerima KAFKA (Grup 2) STANDBY...");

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
                    $this->info(" [Grup 2] Sukses Simpan DB: " . $data['sensor_id'] . " (pH: " . $data['ph_level'] . " | Suhu: " . $data['suhu_air'] . "°C)");
                } else {
                    $this->warn(" [Grup 2] SKIP (Data Duplikat): " . $data['sensor_id']);
                }

                $message->getConsumer()->ack($message);
            } catch (\Exception $e) {
                $this->error(" [Grup 2] Error saat simpan ke DB.");
            }
        });

        $consumer->start();
    }
}