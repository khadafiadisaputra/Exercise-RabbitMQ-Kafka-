# HydroIoT - Smart Hydroponics Monitoring System

Sistem pemantauan hidroponik berbasis IoT (Internet of Things) yang mengumpulkan data sensor (Suhu & pH) secara real-time. Sistem ini menggunakan Apache Kafka sebagai Message Broker untuk memastikan skalabilitas dan keandalan data (Zero Data Loss).

## 🏗 Arsitektur Sistem (Message Broker)
Sistem ini mengimplementasikan konsep pemrosesan antrian menggunakan Apache Kafka dengan aliran sebagai berikut:
1. **Producer:** Perangkat IoT/Postman mengirim data sensor ke Endpoint API Gateway Laravel.
2. **Broker (Kafka):** API Gateway mem-publish pesan ke dalam topik `sensor_stream`.
3. **Consumer (Workers):** Dua worker berjalan secara paralel menggunakan konsep *Round-Robin* (Load Balancing) untuk mengonsumsi data dan menyimpannya ke dalam Database MySQL.

```mermaid
graph TD
    A[Perangkat IoT / Postman] -->|1. Send HTTP Request| B[Laravel API Gateway]
    
    %% =======================
    %% JALUR APACHE KAFKA
    %% =======================
    B -->|2a. Publish Payload| C[Apache Kafka Topic: sensor_stream]
    
    subgraph Parallel Consumer / Load Balancing
        C -->|Group: hydro_pantang_menyerah_v5| D[Worker 1: ListenKafkaData]
        C -->|Group: hydro_group_2| E[Worker 2: ListenKafkaData2]
    end
    
    D -->|3a. Cek Idempotency & Save| F[(Database MySQL)]
    E -->|3a. Cek Idempotency & Save| F[(Database MySQL)]

    %% =======================
    %% JALUR RABBITMQ
    %% =======================
    B -->|2b. Publish Payload| G[RabbitMQ Queue]
    
    subgraph Single Consumer (RabbitMQ)
        G --> H[Worker: ListenRabbitMQData]
    end
    
    H -->|3b. Save Data| F[(Database MySQL)]