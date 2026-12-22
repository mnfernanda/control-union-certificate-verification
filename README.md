# Control Union - Certificate Verification System

WordPress MU-plugin untuk mengelola data sertifikat dan halaman verifikasi publik.

## Isi repository

- `mu-plugins/certificate-verification.php` - seluruh sistem (custom post type, form admin, halaman verifikasi, import/export CSV).

## Kebutuhan

- WordPress 5.8+
- PHP 7.4+
- Mu-plugin aktif (folder `wp-content/mu-plugins/`)

## Pemasangan

1. Salin `mu-plugins/certificate-verification.php` ke `wp-content/mu-plugins/`.
2. Buat halaman baru (contoh: Verify Certificate) dan isi dengan shortcode `[certificate_lookup]`, lalu Publish.
3. Input data di WordPress Dashboard -> Certificate -> Tambah Baru.
4. Import/export massal ada di Certificate -> Import/Export.

## Shortcode

`[certificate_lookup]` menampilkan form pencarian, banner status (Valid/Expired), kartu Certificate details, Training programme profile, Competency and assessment, Recertification, dan Training availability in Indonesia.

## Struktur data

Setiap sertifikat adalah post dengan post title = Certificate Number, dan field di post meta: `_certificate_number`, `_certificate_holder`, `_training_title`, `_completion_date`, `_issuance_date`, `_expiry_date`, `_training_provider`, `_training_location`, `_programme_profile`, `_training_objectives`, `_training_duration`, `_admission_requirements`, `_prerequisite_knowledge`, `_examination_components`, `_assessment_methodology`, `_required_competencies`, `_skills_developed`, `_learning_outcomes`, `_recertification_intro`, `_recertification_requirements`, `_refresher_training`, `_examination_reassessment`, `_continuing_professional_development`, `_application_process`, `_availability_badge`, `_delivery_format`, `_delivery_location`, `_training_enquiries`.

Field bertipe list memakai satu baris per item. Status sertifikat dihitung otomatis dari Certificate expiry date.

## Format CSV import

Empat kolom pertama wajib berurutan: Certificate Number, Training Title, Certificate Issuance Date, Certificate Expiry Date. Kolom tambahan dicocokkan berdasarkan judul header (contoh: Certificate holder). Nomor yang sudah ada dilewati.

## Keamanan

- Validasi format Certificate ID tanpa batas panjang.
- Pembatasan 30 pencarian per 5 menit per sumber.
- Sanitasi saat simpan, escaping saat tampil, nonce pada form dan import/export.
- Pencegahan Certificate Number duplikat.

## Yang tidak boleh masuk repository

`wp-config.php`, kredensial database, dump database, hasil export CSV berisi data sertifikat asli, backup, dan log.
