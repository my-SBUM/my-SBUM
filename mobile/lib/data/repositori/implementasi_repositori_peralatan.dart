// Penjelasan edukatif: Implementasi repository yang menjadi perantara layar dengan sumber data lokal; operasi baca/tulis dipusatkan di sini.
// Repository biasanya dipanggil layar, sedangkan sumber data lokal menyimpan sumber nilai simulasi.

import '../../model/peralatan.dart';
import '../../model/alat.dart';
import '../sumber_data/sumber_data_peralatan_lokal.dart';
import '../sumber_data/sumber_data_peralatan_api.dart';

/// Repository menggabungkan katalog dari API dengan data lokal untuk detail cadangan.
class PeralatanRepositoryImpl {
  const PeralatanRepositoryImpl({
    this.dataSource = const LocalPeralatanDataSource(),
    this.apiDataSource = const ApiPeralatanDataSource(),
  });

  final LocalPeralatanDataSource dataSource;
  final ApiPeralatanDataSource apiDataSource;

  Future<List<Peralatan>> getAll() => apiDataSource.getAll();

  Future<List<Peralatan>> getAdditional() async =>
      (await apiDataSource.getAll()).skip(4).toList(growable: false);

  List<String> getCategories(List<Peralatan> equipment) {
    final categories =
        equipment
            .map((item) => item.kategori)
            .where((category) => category.isNotEmpty)
            .toSet()
            .toList()
          ..sort();
    return ['Semua Kategori', ...categories];
  }

  List<String> getSortOptions() => dataSource.getSortOptions();

  Equipment getDefaultDetailItem() => dataSource.getDefaultDetailItem();
}
