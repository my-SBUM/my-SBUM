// Penjelasan edukatif: Model data aplikasi; class di sini membawa nilai yang dipakai layar dan repository.

/// Keterangan kelas: Peralatan adalah class/widget utama yang menyediakan tanggung jawab sesuai file ini.
class Peralatan {
  final int? idAlat;
  final String nama;
  final int stok;
  final bool stokDiketahui;
  final String lokasi;
  final String? gambar;
  final String kode;
  final String kategori;
  final bool dalamPerawatan;
  final bool? statusTersedia;
  final int? jumlahUnit;
  final String? namaPic;
  final String? nomorHpPic;
  final String? deskripsi;

  const Peralatan({
    this.idAlat,
    required this.nama,
    required this.stok,
    this.stokDiketahui = true,
    required this.lokasi,
    this.gambar,
    this.kode = '',
    this.kategori = 'Lainnya',
    this.dalamPerawatan = false,
    this.statusTersedia,
    this.jumlahUnit,
    this.namaPic,
    this.nomorHpPic,
    this.deskripsi,
  });

  bool get tersedia => statusTersedia ?? stok > 0;

  String get statusLabel => dalamPerawatan
      ? 'PERAWATAN'
      : tersedia
      ? 'TERSEDIA'
      : 'TIDAK TERSEDIA';

  factory Peralatan.fromJson(Map<String, dynamic> json) {
    final idAlat = json['id_alat'];
    final nama = json['name_alat'];
    final kode = json['kode_alat'];
    final status = json['status_alat'];
    final gambar = json['foto_url'];
    final kategori = json['kategori'] ?? json['category'];
    final lokasi =
        json['lokasi'] ?? json['location'] ?? json['lokasi_penyimpanan'];
    final rawStok = json['stok_alat'] ?? json['stok'] ?? json['stock'];
    final jumlahUnit = json['jumlah_unit'];
    final namaPic = json['pic_name'];
    final nomorHpPic = json['pic_phone'];
    final deskripsi = json['deskripsi_alat'];

    if ((idAlat != null && idAlat is! int) ||
        nama is! String ||
        kode is! String ||
        status is! String ||
        (gambar != null && gambar is! String) ||
        (kategori != null && kategori is! String) ||
        (lokasi != null && lokasi is! String) ||
        (rawStok != null && (rawStok is! int || rawStok < 0)) ||
        (jumlahUnit != null && (jumlahUnit is! int || jumlahUnit < 0)) ||
        (namaPic != null && namaPic is! String) ||
        (nomorHpPic != null && nomorHpPic is! String) ||
        (deskripsi != null && deskripsi is! String)) {
      throw const FormatException('Data peralatan tidak valid.');
    }

    final normalizedStatus = status.trim().toLowerCase();
    final (tersedia, dalamPerawatan) = switch (normalizedStatus) {
      'tersedia' || 'available' => (true, false),
      'maintenance' || 'perawatan' || 'rusak' => (false, true),
      'tidak tersedia' ||
      'tidak-tersedia' ||
      'tidak_tersedia' ||
      'unavailable' ||
      'habis' ||
      'dipinjam' => (false, false),
      _ => throw const FormatException('Status peralatan tidak valid.'),
    };

    return Peralatan(
      idAlat: idAlat as int?,
      nama: nama,
      stok: rawStok is int ? rawStok : 0,
      stokDiketahui: rawStok is int,
      lokasi: lokasi as String? ?? 'Lokasi belum diatur',
      gambar: gambar as String?,
      kode: kode,
      kategori: kategori as String? ?? 'Lainnya',
      dalamPerawatan: dalamPerawatan,
      statusTersedia: tersedia,
      jumlahUnit: jumlahUnit as int?,
      namaPic: namaPic as String?,
      nomorHpPic: nomorHpPic as String?,
      deskripsi: deskripsi as String?,
    );
  }
}
