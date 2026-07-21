# HydroIoT - Smart Hydroponics Monitoring System

Sistem pemantauan hidroponik berbasis IoT (Internet of Things) yang mengumpulkan data sensor (Suhu & pH) secara real-time. Sistem ini mengeksplorasi penggunaan Apache Kafka dan RabbitMQ sebagai Message Broker untuk memastikan skalabilitas dan keandalan data (Zero Data Loss).

## 🏗 Arsitektur Sistem (Message Broker)
Sistem ini mengimplementasikan konsep pemrosesan antrian dengan aliran sebagai berikut:
1. **Producer:** Perangkat IoT/Postman mengirim data sensor ke Endpoint API Gateway Laravel.
2. **Broker:** API Gateway mem-publish pesan ke Kafka atau RabbitMQ.
3. **Consumer (Workers):** Worker berjalan untuk mengonsumsi data secara mandiri maupun paralel (Load Balancing) dan menyimpannya ke dalam Database MySQL.

```mermaid
graph TD
    A[Perangkat IoT / Postman] -->|1. Send HTTP Request| B[Laravel API Gateway]
    
    %% =======================
    %% JALUR APACHE KAFKA
    %% =======================
    B -->|2a. Publish Payload| C[Apache Kafka Topic: sensor_stream]
    
    subgraph KafkaGroup [Parallel Consumer - Load Balancing]
        C -->|Group: hydro_pantang_menyerah_v5| D[Worker 1: ListenKafkaData]
        C -->|Group: hydro_group_2| E[Worker 2: ListenKafkaData2]
    end
    
    D -->|3a. Cek Idempotency & Save| F[(Database MySQL)]
    E -->|3a. Cek Idempotency & Save| F[(Database MySQL)]

    %% =======================
    %% JALUR RABBITMQ
    %% =======================
    B -->|2b. Publish Payload| G[RabbitMQ Queue]
    
    subgraph RabbitGroup [Single Consumer - RabbitMQ]
        G --> H[Worker: ListenRabbitMQData]
    end
    
    H -->|3b. Save Data| F[(Database MySQL)]