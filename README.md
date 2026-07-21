# HydroIoT - Smart Hydroponics Monitoring System

Sistem pemantauan hidroponik berbasis IoT (Internet of Things) yang mengumpulkan data sensor (Suhu & pH) secara real-time. Sistem ini menggunakan Apache Kafka sebagai Message Broker untuk memastikan skalabilitas dan keandalan data (Zero Data Loss).

## 🏗 Arsitektur Sistem (Message Broker)
Sistem ini mengimplementasikan konsep pemrosesan antrian menggunakan Apache Kafka dengan aliran sebagai berikut:
1. **Producer:** Perangkat IoT/Postman mengirim data sensor ke Endpoint API Gateway Laravel.
2. **Broker (Kafka):** API Gateway mem-publish pesan ke dalam topik `sensor_stream`.
3. **Consumer (Workers):** Dua worker berjalan secara paralel menggunakan konsep *Round-Robin* (Load Balancing) untuk mengonsumsi data dan menyimpannya ke dalam Database MySQL.

## 🚀 Cara Menjalankan Worker (Load Balancing)
Untuk mengaktifkan pemrosesan data secara paralel dan mencegah penumpukan antrian (Consumer Lag), jalankan perintah berikut di dua terminal yang berbeda:

**Terminal 1 (Worker Grup Utama):**
```bash
php artisan app:listen-kafka

**Terminal 2 (Worker Grup Independen)**
```bash
php artisan app:listen-kafka-2