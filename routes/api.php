<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator; // ✨ Satpam validasi

// 🔌 Namespace Broker 1: RabbitMQ
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

// 🗼 Namespace Broker 2: Apache Kafka (KRaft Mode)
use longlang\phpkafka\Producer\Producer;
use longlang\phpkafka\Producer\ProducerConfig;
use longlang\phpkafka\Sasl\PlainSasl; // ✨ Kunci gembok SASL untuk Producer

// 🔒 GEMBOK SANCTUM & VALIDASI KETAT
Route::middleware('auth:sanctum')->post('/sensor-stream', function (Request $request) {
    
    // 🛠️ 1. PROSES VALIDASI DATA (Pengecekan Barang Bawaan)
    $validator = Validator::make($request->all(), [
        'ph'        => 'required|numeric|between:0,14',       // Wajib isi, harus angka, rentang pH 0-14
        'suhu'      => 'required|numeric|between:-10,100',    // Wajib isi, harus angka, rentang suhu logis
        'timestamp' => 'required|date_format:Y-m-d\TH:i:s.v\Z' // Wajib format ISO String asli dari HP
    ]);

    // Jika data yang dikirim dari HP ngawur/kosong, langsung tolak di tempat!
    if ($validator->fails()) {
        return response()->json([
            'status' => 'error',
            'message' => 'Data ditolak! Format payload sensor tidak valid.',
            'errors' => $validator->errors()
        ], 422); // Status 422 Unprocessable Entity
    }

    // Jika lolos validasi, ambil data yang sudah bersih
    $data = $request->all(); 
    
    // Catat log lokal di VS Code laptop
    \Log::info("📡 [SECURE & VALIDATED GATEWAY] Data lolos sensor: ", $data);
    
    // ========================================================
    // PIPELINE A: KIRIM KE ANTRIAN RABBITMQ
    // ========================================================
    try {
        // ✨ Bersih dari hardcoded credentials, murni membaca dari .env
        $connection = new AMQPStreamConnection(
            env('RABBITMQ_HOST', '127.0.0.1'),
            env('RABBITMQ_PORT', 5672),
            env('RABBITMQ_USER'),
            env('RABBITMQ_PASSWORD'),
            env('RABBITMQ_VHOST', '/')
        );
        $channel = $connection->channel();
        $channel->queue_declare('sensor_dapi_queue', false, true, false, false);

        $msgBody = json_encode($data);
        $msg = new AMQPMessage($msgBody, [
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT
        ]);
        
        $channel->basic_publish($msg, '', 'sensor_dapi_queue');
        $channel->close();
        $connection->close();
    } catch (\Exception $e) {
        \Log::error("Pipa A (RabbitMQ) Bocor: " . $e->getMessage());
    }

    // ========================================================
    // PIPELINE B: PROSES & ALIRKAN KE APACHE KAFKA
    // ========================================================
    try {
        $config = new ProducerConfig();
        $config->setBootstrapServer(env('KAFKA_BOOTSTRAP_SERVERS', '127.0.0.1:9092'));
        
        // 👇 Bersih dari hardcoded credentials, murni membaca dari .env 👇
        $config->setSasl([
            'type'     => PlainSasl::class,
            'username' => env('KAFKA_SASL_USERNAME'),
            'password' => env('KAFKA_SASL_PASSWORD'),
        ]);

        $config->setUpdateBrokers(true);
        $config->setAcks(-1);

        $producer = new Producer($config);
        $sensorId = 'HYDRO-KAFKA-0' . rand(1, 2);

        $kafkaData = [
            'sensor_id' => $sensorId,
            'ph_level'  => (float) $data['ph'],
            'suhu_air'  => (float) $data['suhu'],
            'timestamp' => $data['timestamp']
        ];
        
        $kafkaPayload = json_encode($kafkaData);
        $producer->send('sensor_stream', $kafkaPayload, null);

    } catch (\Exception $e) {
        \Log::error("Pipa B (Kafka) Bocor: " . $e->getMessage());
    }

    return response()->json([
        'status' => 'success',
        'message' => 'Token & Data Valid! Sukses didistribusikan!'
    ]);
});