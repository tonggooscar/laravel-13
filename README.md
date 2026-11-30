# Voucher Murah - Web App (Laravel 13 + Kubernetes CI/CD)

Aplikasi web pemesanan voucher digital berbasis Laravel 13 yang di-deploy ke Google Cloud Platform (GCP) menggunakan Kubernetes (Minikube) dengan otomatisasi pipeline CI/CD penuh lewat GitHub Actions.

**Live URL:** http://34.21.159.99

## Arsitektur Sistem

Sistem berjalan menggunakan pola **2-Tier Architecture** di dalam cluster Kubernetes:
1. **Application Tier (`laravel-app-deployment`):** Terdiri dari 2 replika Pod yang masing-masing berisi kontainer **Nginx** (reverse proxy port 80) dan **PHP-FPM Laravel 13** (port 9000) yang berbagi folder `public/` melalui `emptyDir` serta menyimpan file upload lewat `PersistentVolumeClaim`.
2. **Database Tier (`db-laravel`):** Menggunakan **MySQL 8.0** yang terhubung secara internal melalui ClusterIP Service (`db-laravel:3306`) dengan penyimpanan permanen (`data-mysql-pvc`).

## Fitur Teknis & Implementasi

* **CI/CD Otomatis (`.github/workflows/ci-cd.yml`):** Setiap *push* ke branch `main` otomatis menjalankan:
  1. *Automated Testing* (`php artisan test`) menggunakan PHP 8.4 dan SQLite in-memory.
  2. *Build & Push* Docker Image ke Docker Hub (`rezamarkus/app-laravel:latest`).
  3. Pengiriman manifest Kubernetes via SCP dan pembaruan cluster via SSH (*zero-downtime rollout restart*).
* **Keamanan Kredensial:** Tidak ada password atau `APP_KEY` yang ditulis di dalam kode. Seluruh variabel sensitif dikelola lewat **GitHub Secrets** dan **Kubernetes Secret (`laravel-secret`)**.
* **Autoscaling (`k8s/hpa.yaml`):** Menggunakan *Horizontal Pod Autoscaler* (HPA) untuk menyesuaikan jumlah Pod Laravel secara otomatis (minimal 2, maksimal 5 replika) jika beban CPU melewati 70%.
* **Monitoring & Logging:** Menggunakan *Kubernetes Dashboard* + *Metrics Server* untuk memantau CPU/RAM cluster secara visual serta `kubectl logs` untuk pelacakan log kontainer.

## Struktur Direktori Utama

```text
├── .github/workflows/
│   └── ci-cd.yml           # Pipeline CI/CD (Test, Build, Push, Deploy)
├── k8s/
│   ├── database.yaml       # Deployment, Service & PVC MySQL 8.0
│   ├── deployment.yaml     # ConfigMap Nginx, Deployment Laravel+Nginx & Service
│   └── hpa.yaml            # Horizontal Pod Autoscaler (2 - 5 replika)
├── Dockerfile              # Image PHP 8.4-FPM + ekstensi Laravel
└── tests/                  # Feature & Unit test Laravel
```

## Cara Menjalankan di Server Baru (Deployment Manual)

1. Buat objek `Secret` dari file `.env` produksi di cluster Kubernetes:
   ```bash
   kubectl create secret generic laravel-secret --from-env-file=.env.laravel
   ```
2. Terapkan seluruh manifest Kubernetes:
   ```bash
   kubectl apply -f k8s/database.yaml
   kubectl apply -f k8s/deployment.yaml
   kubectl apply -f k8s/hpa.yaml
   ```
3. Jalankan migrasi dan pengisian data awal database:
   ```bash
   kubectl exec -it deploy/laravel-app-deployment -c kontainer-laravel -- php artisan migrate --force
   kubectl exec -it deploy/laravel-app-deployment -c kontainer-laravel -- php artisan db:seed --force
   ```

## Dokumentasi & Monitoring

* **Aplikasi Live:** `http://34.21.159.99`
* **Dashboard Monitoring:** Kubernetes Dashboard aktif berjalan di cluster untuk memantau kesehatan Pod dan pemakaian resource.
*(Catatan: Silakan tempelkan screenshot aplikasi live & dashboard monitoring di bagian ini)*
