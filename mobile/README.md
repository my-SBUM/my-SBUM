# my_sbum

Aplikasi Flutter untuk peminjaman ruangan dan peralatan SBUM.

## Struktur sumber

- `lib/inti/`: konfigurasi aplikasi dan routing bersama.
- `lib/komponen/`: widget yang digunakan lintas fitur.
- `lib/fitur/<fitur>/*.dart`: halaman dan UI fitur, langsung di folder fitur
  tanpa folder `presentation` atau `screens`.
- `lib/fitur/<fitur>/domain/`: entity dan kontrak repository.
- `lib/data/sumber_data/`: katalog ruangan/peralatan, riwayat, notifikasi,
  daftar pilihan formulir, dan data lokal untuk layar detail.
- `lib/data/repositori/`: implementasi repository yang membaca datasource lokal.
- `lib/data/layanan/`: layanan login Laravel dan layanan simulasi untuk fitur lain.
- `lib/data/model/`: model data transport yang tidak bergantung pada widget UI.

Katalog ruangan dimuat dari API Laravel (`GET /api/rooms`), termasuk status,
fasilitas, lokasi, dan foto yang tersimpan di database. Profil dimuat dan
diperbarui melalui API Laravel; foto profil disimpan di penyimpanan publik,
sedangkan perubahan kata sandi diverifikasi dan disimpan sebagai hash. Data
riwayat, notifikasi, lookup formulir, dan fallback detail lainnya masih berupa
fixture di `lib/data`, bukan di halaman yang menampilkannya. Nilai yang
merupakan copy UI atau placeholder formulir tetap berada pada widget. Entity
dan kontrak repository tetap berada di `lib/fitur/<fitur>/domain/`.

Endpoint profil (`GET /api/me`, `PATCH /api/profile`,
`POST /api/profile/picture`, dan `POST /api/profile/password`) memerlukan token
Bearer dari proses login mobile.

## Menjalankan aplikasi

```sh
cd mobile
flutter pub get
flutter run
```

Secara default, aplikasi memakai API produksi `https://mysbum.site/api`.
Untuk memakai server lain, jalankan dengan `--dart-define=API_BASE_URL=https://alamat-server/api`.

## Validasi

```sh
flutter analyze
flutter test
```

## Build Android App Bundle untuk Play Store
Application ID rilis adalah `site.mysbum.mobile`.

Buat upload keystore dari folder `mobile`:

```sh
keytool -genkey -v \
  -keystore android/app/upload-keystore.jks \
  -keyalg RSA -keysize 2048 -validity 10000 \
  -alias upload
```

Simpan password dan jawaban yang diminta dengan aman. Jangan kirim atau commit
file keystore.

Simpan password keystore dan alias dengan aman. Buat
`android/key.properties` secara lokal dengan isi berikut, lalu ganti nilai
password sesuai keystore:

```properties
storePassword=PASSWORD_KEYSTORE
keyPassword=PASSWORD_KEY
keyAlias=upload
storeFile=upload-keystore.jks
```

Jangan commit file keystore atau `key.properties`. Keduanya sudah diabaikan
oleh Git. Gradle akan menolak build release jika konfigurasi signing belum ada.

Build AAB release:

```sh
flutter pub get
flutter analyze
flutter test
flutter build appbundle --release \
  --dart-define=API_BASE_URL=https://mysbum.site/api
```

File AAB berada di
`build/app/outputs/bundle/release/app-release.aab`. Gunakan upload key yang
sama untuk update aplikasi berikutnya dan simpan backup keystore dengan aman.

## Getting Started

This project is a starting point for a Flutter application.

A few resources to get you started if this is your first Flutter project:

- [Learn Flutter](https://docs.flutter.dev/get-started/learn-flutter)
- [Write your first Flutter app](https://docs.flutter.dev/get-started/codelab)
- [Flutter learning resources](https://docs.flutter.dev/reference/learning-resources)

For help getting started with Flutter development, view the
[online documentation](https://docs.flutter.dev/), which offers tutorials,
samples, guidance on mobile development, and a full API reference.
