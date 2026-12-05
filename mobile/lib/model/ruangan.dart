// Penjelasan edukatif: Model data aplikasi; class di sini membawa nilai yang dipakai layar dan repository.

/// Keterangan kelas: Ruangan adalah class/widget utama yang menyediakan tanggung jawab sesuai file ini.
class Ruangan {
  final String nama;
  final String lokasi;
  final String? gedung;
  final int kapasitas;
  final bool tersedia;
  final String? gambar;
  final String? lantai;
  final List<String> fasilitas;
  final bool dalamPerawatan;
  final String? ringkasanFasilitas;

  const Ruangan({
    required this.nama,
    required this.lokasi,
    this.gedung,
    required this.kapasitas,
    required this.tersedia,
    this.gambar,
    this.lantai,
    this.fasilitas = const [],
    this.dalamPerawatan = false,
    this.ringkasanFasilitas,
  });

  factory Ruangan.fromJson(Map<String, dynamic> json) {
    final nama = json['name'];
    final lokasi = json['location'];
    final status = json['status'];
    final capacity = json['capacity'];
    final floor = json['floor'];
    final building = json['building'];
    final image = json['image_url'];
    final rawFacilities = json['facilities'];

    if (nama is! String ||
        lokasi is! String ||
        status is! String ||
        capacity is! int ||
        (floor != null && floor is! int) ||
        (building != null && building is! String) ||
        (image != null && image is! String) ||
        rawFacilities is! List ||
        rawFacilities.any((item) => item is! String)) {
      throw const FormatException('Data ruangan tidak valid.');
    }

    final facilities = rawFacilities.cast<String>();
    final ringkasan = [
      if (capacity > 0) '$capacity orang',
      ...facilities,
    ].join(' • ');

    return Ruangan(
      nama: nama,
      lokasi: lokasi,
      gedung: building as String?,
      kapasitas: capacity,
      tersedia: status == 'tersedia',
      gambar: image as String?,
      lantai: floor == null ? null : 'Lt. $floor',
      fasilitas: facilities,
      dalamPerawatan: status == 'maintenance',
      ringkasanFasilitas: ringkasan.isEmpty ? null : ringkasan,
    );
  }

  String get statusLabel => dalamPerawatan
      ? 'PERAWATAN'
      : tersedia
      ? 'TERSEDIA'
      : 'TIDAK TERSEDIA';
}
