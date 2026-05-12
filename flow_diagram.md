# 🍽️ Flow Sistem Pesanan QR — Ruema Awan Nano

![Flow Diagram Sistem Pesanan QR](C:\Users\firda\.gemini\antigravity\brain\00ee1b92-49be-42e4-87f3-b6bf6b96887b\qr_order_flow_1778383422231.png)

## Aliran Lengkap Sistem

```mermaid
flowchart LR
    A["📱 Pelanggan\nImbas QR Kod\ndi Meja"] -->|"Buka URL\nmenu.html?table=X"| B["🍜 Menu Digital\nPilih Hidangan\nTambah ke Troli"]
    B -->|"POST api.php\naction=create"| C[("🗄️ SQLite DB\norders.db")]
    C -->|"Poll setiap 3s\naction=list"| D["🔥 Papan Dapur\nTerima Pesanan\nBunyi Notifikasi"]
    D -->|"POST api.php\naction=update"| C
    C -->|"Poll setiap 4s\naction=get"| E["📊 Status Tracking\nPelanggan Nampak\nKemaskini Live"]
    D -->|"Hidang ke Meja"| F["✅ Selesai\nPelanggan\nNikmati Hidangan"]

    style A fill:#1A1814,stroke:#C9A84C,color:#F0EAD6
    style B fill:#1A1814,stroke:#C9A84C,color:#F0EAD6
    style C fill:#252320,stroke:#C9A84C,color:#C9A84C
    style D fill:#1A1814,stroke:#F39C12,color:#F0EAD6
    style E fill:#1A1814,stroke:#3498DB,color:#F0EAD6
    style F fill:#1A1814,stroke:#2ECC71,color:#F0EAD6
```

## Status Pesanan

| Status | Warna | Bermaksud |
|--------|-------|-----------|
| 🔵 **Baru** | Biru | Pesanan baru diterima, menunggu dapur |
| 🟠 **Dimasak** | Oren | Chef sedang menyediakan hidangan |
| 🟡 **Sedia Hantar** | Emas | Hidangan siap, menunggu dihidang |
| 🟢 **Selesai** | Hijau | Pelanggan telah menerima hidangan |

## Komponen Teknikal

| Fail | Peranan |
|------|---------|
| `order/menu.html` | UI Pelanggan — scan QR, pilih menu, hantar pesanan |
| `order/kitchen.html` | UI Dapur — terima, proses, hidang |
| `order/qr-generator.html` | Jana & cetak QR kod untuk setiap meja |
| `order/api.php` | REST API — baca/tulis SQLite |
| `order/db/orders.db` | SQLite Database — simpan semua pesanan |
| `order/setup.php` | Semak keperluan server (padam selepas setup) |
