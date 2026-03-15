# Dokumentasi: Implementasi Audit Trail Persetujuan Aktivitas

Dokumentasi ini menjelaskan langkah-langkah untuk mencatat setiap aksi persetujuan (*approval*) atau penolakan (*rejection*) yang dilakukan oleh Project Manager, Auditor, atau Admin ke dalam sistem log riwayat (*audit trail*).

## Referensi
- [Laravel Eloquent: Relationships](https://laravel.com/docs/11.x/eloquent-relationships)
- [Laravel Migrations](https://laravel.com/docs/11.x/migrations)
- [Laravel Controllers](https://laravel.com/docs/11.x/controllers)

---

## 1. Membuat Migrasi Tabel `activity_log_approvals`

Buatlah tabel baru untuk menyimpan riwayat setiap tindakan yang diambil terhadap `activity_logs`.

**Perintah:**
```bash
php artisan make:migration create_activity_log_approvals_table
```

**Isi File Migrasi:**
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log_approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('activity_log_id')->constrained('activity_logs')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete(); // Siapa yang melakukan aksi
            $table->string('action'); // 'approved', 'rejected', 'submitted'
            $table->string('role_at_action'); // 'project_manager', 'auditor', 'admin'
            $table->text('rejection_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log_approvals');
    }
};
```

---

## 2. Membuat Model `ActivityLogApproval`

Buat model untuk berinteraksi dengan tabel riwayat tersebut.

**Perintah:**
```bash
php artisan make:model ActivityLogApproval
```

**Isi Model (`app/Models/ActivityLogApproval.php`):**
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class ActivityLogApproval extends Model
{
    use HasUuids;

    protected $fillable = [
        'activity_log_id',
        'user_id',
        'action',
        'role_at_action',
        'rejection_note',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function activityLog()
    {
        return $this->belongsTo(ActivityLog::class, 'activity_log_id');
    }
}
```

---

## 3. Modifikasi `ActivityApprovalController`

Perbarui fungsi `update` di `app/Http/Controllers/Auditor/ActivityApprovalController.php` untuk menyimpan riwayat setiap kali status diperbarui.

**Langkah-langkah:**
1. Tambahkan `use App\Models\ActivityLogApproval;` di bagian atas file.
2. Di dalam fungsi `update`, setelah `$activityLog->update(...)`, tambahkan logika untuk menyimpan riwayat.

**Potongan Kode yang Ditambahkan:**
```php
// ... kode sebelumnya (setelah update activityLog)
$activityLog->update([
    'status' => $newStatus,
    'rejection_note' => $request->rejection_note ?? $activityLog->rejection_note
]);

// SIMPAN KE LOG RIWAYAT (AUDIT TRAIL)
\App\Models\ActivityLogApproval::create([
    'activity_log_id' => $activityLog->id,
    'user_id' => $user->id,
    'action' => $request->status, // Aksi asli dari request (approved/rejected)
    'role_at_action' => $user->roles->first()->role_name ?? 'unknown', // Mengambil role user saat ini
    'rejection_note' => $request->rejection_note
]);

event(new ActivityLogUpdated($activityLog, $message));
// ... kode selanjutnya
```

---

## 4. Strategi Penanganan Revisi (Versioning)

Tabel `activity_logs` Anda sudah memiliki kolom `version` dan `is_current_version`. Sangat disarankan untuk menggunakan sistem **Snapshot** saat staf melakukan revisi:

1. **Jangan menimpa (overwrite)** data yang sudah ditolak.
2. Saat staf mengirimkan revisi, buat record baru di `activity_logs` dengan `version` yang naik (+1).
3. Tandai record lama dengan `is_current_version = false`.

Hal ini memastikan:
- **Audit Trail:** Anda tetap memiliki bukti data asli sebelum direvisi.
- **Transparansi:** PM bisa membandingkan apa yang diubah oleh staf.

---

## 7. Kesimpulan Teknis: Audit Trail & Performa

Implementasi menggunakan tabel `activity_log_revisis` dan `activity_log_approvals` memenuhi standar industri karena:
1. **Akuntabilitas (Who/When):** Setiap perubahan status dan data tercatat siapa pelakunya dan kapan waktunya.
2. **Integritas (Before/After):** Data asli sebelum revisi diarsipkan, sehingga perubahan tidak bisa dimanipulasi tanpa jejak.
3. **Optimasi Performa:** Tabel utama tetap ramping karena tidak menyimpan data historis yang sudah tidak aktif, memastikan query harian tetap cepat seiring bertambahnya volume data.


Anda dapat menambahkan relasi di model `ActivityLog` agar riwayat persetujuan dapat dipanggil di frontend.

**Di `app/Models/ActivityLog.php`:**
```php
public function approvals()
{
    return $this->hasMany(ActivityLogApproval::class, 'activity_log_id')->orderBy('created_at', 'asc');
}
```

Kemudian di controller, Anda bisa menggunakan `with('approvals.user')` saat memanggil data log.
