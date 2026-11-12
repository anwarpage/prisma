# PRISMA AI Service (FastAPI Microservice)

Layanan *microservice* cerdas berbasis Python FastAPI untuk PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*) BPS Kabupaten Banjar.

## Ruang Lingkup MVP
Sesuai keputusan arsitektur (ADR-003, ADR-009, dan ADR-010):
* **Fitur Aktif:** Analisis Sentimen Ulasan Dua Arah (`POST /api/v1/analyze-review`) dan ekstraksi kata kunci evaluasi untuk dashboard eksekutif pimpinan BPS.
* **Fitur Dibekukan (JANGAN DIEKSEKUSI PADA MVP):** Smart Entity Normalization dan Resume Screening / Auto Mentor Matching.

## Menjalankan Layanan Lokal
```bash
# Buat virtual environment
python -m venv venv
source venv/bin/activate  # Linux/Mac
venv\Scripts\activate     # Windows

# Install dependensi
pip install -r requirements.txt

# Jalankan server FastAPI
uvicorn app.main:app --reload --port 8001
```
