// Penjelasan edukatif: Layar fitur aplikasi; widget membangun UI, state menyimpan perubahan sementara, dan aksi pengguna memicu navigasi atau repository.
// Pemula dapat mengikuti alur dari build() ke callback interaksi, lalu melihat perubahan state atau perpindahan rute.

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:file_picker/file_picker.dart';
import 'package:my_sbum/komponen/kerangka_aplikasi.dart';
import 'package:my_sbum/inti/rute/rute_aplikasi.dart';
import 'package:my_sbum/komponen/latar_halaman_aplikasi.dart';
import 'package:my_sbum/komponen/kepala_halaman_aplikasi.dart';
import 'package:my_sbum/data/sumber_data/sumber_data_pengajuan_ruangan_api.dart';

/// Keterangan kelas: IsiFoRuanganScreen adalah widget layar yang menjadi titik interaksi pengguna dan dapat meneruskan navigasi.
class IsiFoRuanganScreen extends StatefulWidget {
  const IsiFoRuanganScreen({
    super.key,
    this.initialDate,
    this.initialStartTime,
    this.initialEndTime,
  });

  final String? initialDate;
  final String? initialStartTime;
  final String? initialEndTime;

  @override
  State<IsiFoRuanganScreen> createState() => _IsiFoRuanganScreenState();
}

/// Keterangan kelas: _IsiFoRuanganScreenState adalah widget/helper internal untuk menyusun bagian kecil UI atau state.
class _IsiFoRuanganScreenState extends State<IsiFoRuanganScreen> {
  final _requestDataSource = const ApiRoomRequestDataSource();
  List<PenanggungJawab> _responsiblePeople = const [];
  final _kegiatanController = TextEditingController();
  final _notesController = TextEditingController();
  PlatformFile? _lampiranPdf;
  List<int>? _lampiranPdfBytes;
  bool _isLoadingResponsiblePeople = true;
  String? _responsiblePeopleError;
  String? _pilihanPenanggungJawabId;
  late String _tanggalPeminjaman;
  late int _jamMulaiHour;
  late int _jamMulaiMinute;
  late int _jamSelesaiHour;
  late int _jamSelesaiMinute;
  int get _durasiJam =>
      ((_jamSelesaiHour * 60 +
                  _jamSelesaiMinute -
                  _jamMulaiHour * 60 -
                  _jamMulaiMinute) /
              60)
          .ceil();

  @override
  void initState() {
    super.initState();
    _tanggalPeminjaman = widget.initialDate ?? '12/04/2026';
    final start = _parseTime(widget.initialStartTime, 12, 30);
    final end = _parseTime(widget.initialEndTime, 14, 30);
    _jamMulaiHour = start.$1;
    _jamMulaiMinute = start.$2;
    _jamSelesaiHour = end.$1;
    _jamSelesaiMinute = end.$2;
    _loadResponsiblePeople();
  }

  @override
  void dispose() {
    _kegiatanController.dispose();
    _notesController.dispose();
    super.dispose();
  }

  Future<void> _loadResponsiblePeople() async {
    if (!_isLoadingResponsiblePeople && mounted) {
      setState(() {
        _isLoadingResponsiblePeople = true;
        _responsiblePeopleError = null;
      });
    }

    try {
      final people = await _requestDataSource.getResponsiblePeople();
      if (!mounted) return;
      setState(() {
        _responsiblePeople = people;
        _responsiblePeopleError = null;
        if (!_responsiblePeople.any(
          (person) => person.idNumber == _pilihanPenanggungJawabId,
        )) {
          _pilihanPenanggungJawabId = null;
        }
      });
    } on RoomRequestException catch (error) {
      if (!mounted) return;
      setState(() => _responsiblePeopleError = error.message);
    } finally {
      if (mounted) setState(() => _isLoadingResponsiblePeople = false);
    }
  }

  Future<void> _pilihLampiranPdf() async {
    try {
      final result = await FilePicker.pickFiles(
        type: FileType.custom,
        allowedExtensions: const ['pdf'],
      );
      if (result.isEmpty || !mounted) return;

      final file = result.single;
      if (!file.name.toLowerCase().endsWith('.pdf')) {
        _tampilkanPesan('Pilih file dengan format PDF.');
        return;
      }
      final fileSize = await file.length();
      if (fileSize == null) {
        _tampilkanPesan('Ukuran file PDF tidak dapat dibaca.');
        return;
      }
      if (fileSize > 10 * 1024 * 1024) {
        _tampilkanPesan('Ukuran file PDF maksimal 10 MB.');
        return;
      }
      final bytes = await file.readAsBytes();
      if (!mounted) return;
      setState(() {
        _lampiranPdf = file;
        _lampiranPdfBytes = bytes;
      });
    } on PlatformException catch (error) {
      if (mounted) {
        _tampilkanPesan(
          error.message ?? 'Tidak dapat membuka pemilih file PDF.',
        );
      }
    }
  }

  void _tampilkanPesan(String pesan) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(pesan)));
  }

  String _tanggalApi() {
    final parts = _tanggalPeminjaman.split('/');
    if (parts.length != 3) {
      throw const FormatException('Format tanggal peminjaman tidak valid.');
    }
    return '${parts[2]}-${parts[1].padLeft(2, '0')}-${parts[0].padLeft(2, '0')}';
  }

  (int, int) _parseTime(String? value, int fallbackHour, int fallbackMinute) {
    final parts = value?.split(':');
    if (parts == null || parts.length != 2) {
      return (fallbackHour, fallbackMinute);
    }
    final hour = int.tryParse(parts[0]);
    final minute = int.tryParse(parts[1]);
    if (hour == null ||
        hour < 0 ||
        hour > 23 ||
        minute == null ||
        minute < 0 ||
        minute > 59) {
      return (fallbackHour, fallbackMinute);
    }
    return (hour, minute);
  }

  @override
  Widget build(BuildContext context) {
    return AppScaffold(
      showBackground: true,
      body: Stack(
        children: [
          const AppPageBackgroundLayer(),
          SafeArea(
            top: false,
            child: Column(
              children: [
                const AppPageHeader(title: 'Detail Ruangan'),
                Expanded(
                  child: SingleChildScrollView(
                    physics: const BouncingScrollPhysics(),
                    padding: const EdgeInsets.fromLTRB(18, 16, 18, 24),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        // Step indicator
                        Row(
                          children: [
                            Expanded(
                              child: Column(
                                children: [
                                  Container(
                                    width: 36,
                                    height: 36,
                                    decoration: const BoxDecoration(
                                      color: Color(0xFF0A6332),
                                      shape: BoxShape.circle,
                                    ),
                                    child: const Center(
                                      child: Icon(
                                        Icons.check_rounded,
                                        color: Colors.white,
                                        size: 20,
                                      ),
                                    ),
                                  ),
                                  const SizedBox(height: 8),
                                  const Text(
                                    'Cek Jadwal',
                                    style: TextStyle(
                                      fontSize: 14,
                                      color: Color(0xFF1E293B),
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Expanded(
                              child: Column(
                                children: [
                                  Container(
                                    width: 36,
                                    height: 36,
                                    decoration: const BoxDecoration(
                                      color: Color(0xFF0A6332),
                                      shape: BoxShape.circle,
                                    ),
                                    child: const Center(
                                      child: Text(
                                        '2',
                                        style: TextStyle(
                                          color: Colors.white,
                                          fontSize: 18,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                    ),
                                  ),
                                  const SizedBox(height: 8),
                                  const Text(
                                    'Isi form',
                                    style: TextStyle(
                                      fontSize: 14,
                                      color: Color(0xFF1E293B),
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            Expanded(
                              child: Column(
                                children: [
                                  Container(
                                    width: 36,
                                    height: 36,
                                    decoration: const BoxDecoration(
                                      color: Color(0xFFE2E8F0),
                                      shape: BoxShape.circle,
                                    ),
                                    child: const Center(
                                      child: Text(
                                        '3',
                                        style: TextStyle(
                                          color: Color(0xFF475569),
                                          fontSize: 18,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                    ),
                                  ),
                                  const SizedBox(height: 8),
                                  const Text(
                                    'Konfirmasi',
                                    style: TextStyle(
                                      fontSize: 14,
                                      color: Color(0xFF64748B),
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),

                        const SizedBox(height: 26),

                        // Detail pengajuan section
                        const Text(
                          'Detail pengajuan',
                          style: TextStyle(
                            fontSize: 22,
                            fontWeight: FontWeight.w800,
                            color: Color(0xFF1E293B),
                          ),
                        ),

                        const SizedBox(height: 18),

                        // Pilih Kegiatan
                        const Text(
                          'Pilih Kegiatan:',
                          style: TextStyle(
                            fontSize: 16,
                            color: Color(0xFF1E293B),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 4,
                          ),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF1F5F1),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: const Color(0xFFE2E8F0),
                              width: 1.2,
                            ),
                          ),
                          child: TextField(
                            controller: _kegiatanController,
                            textCapitalization: TextCapitalization.sentences,
                            decoration: const InputDecoration(
                              hintText: 'Ketik kegiatan',
                              hintStyle: TextStyle(
                                color: Color(0xFF64748B),
                                fontSize: 14,
                              ),
                              border: InputBorder.none,
                            ),
                            style: const TextStyle(
                              fontSize: 16,
                              color: Color(0xFF1E293B),
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),

                        const SizedBox(height: 16),

                        // Pilih Penanggung Jawab
                        const Text(
                          'Pilih penanggung Jawab :',
                          style: TextStyle(
                            fontSize: 16,
                            color: Color(0xFF1E293B),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 8),
                        _buildResponsibleDropdown(),

                        const SizedBox(height: 16),

                        // Tanggal Peminjaman
                        const Text(
                          'Tanggal Peminjaman:',
                          style: TextStyle(
                            fontSize: 16,
                            color: Color(0xFF1E293B),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 12,
                          ),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF1F5F1),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: const Color(0xFFE2E8F0),
                              width: 1.2,
                            ),
                          ),
                          child: Text(
                            _tanggalPeminjaman,
                            style: const TextStyle(
                              fontSize: 16,
                              color: Color(0xFF1E293B),
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),

                        const SizedBox(height: 18),

                        // Jam mulai dan selesai
                        Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'Jam mulai',
                                    style: TextStyle(
                                      fontSize: 16,
                                      color: Color(0xFF1E293B),
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                  const SizedBox(height: 10),
                                  Row(
                                    children: [
                                      Expanded(
                                        child: Container(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 10,
                                            vertical: 10,
                                          ),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFFF1F5F1),
                                            borderRadius: BorderRadius.circular(
                                              10,
                                            ),
                                            border: Border.all(
                                              color: const Color(0xFFE2E8F0),
                                              width: 1.2,
                                            ),
                                          ),
                                          child: Text(
                                            _jamMulaiHour.toString().padLeft(
                                              2,
                                              '0',
                                            ),
                                            textAlign: TextAlign.center,
                                            style: const TextStyle(
                                              fontSize: 16,
                                              color: Color(0xFF1E293B),
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ),
                                      ),
                                      const SizedBox(width: 10),
                                      const Text(
                                        ':',
                                        style: TextStyle(
                                          fontSize: 20,
                                          fontWeight: FontWeight.bold,
                                          color: Color(0xFF1E293B),
                                        ),
                                      ),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: Container(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 10,
                                            vertical: 10,
                                          ),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFFF1F5F1),
                                            borderRadius: BorderRadius.circular(
                                              10,
                                            ),
                                            border: Border.all(
                                              color: const Color(0xFFE2E8F0),
                                              width: 1.2,
                                            ),
                                          ),
                                          child: Text(
                                            _jamMulaiMinute.toString().padLeft(
                                              2,
                                              '0',
                                            ),
                                            textAlign: TextAlign.center,
                                            style: const TextStyle(
                                              fontSize: 16,
                                              color: Color(0xFF1E293B),
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: 14),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  const Text(
                                    'Jam selesai',
                                    style: TextStyle(
                                      fontSize: 16,
                                      color: Color(0xFF1E293B),
                                      fontWeight: FontWeight.w600,
                                    ),
                                  ),
                                  const SizedBox(height: 10),
                                  Row(
                                    children: [
                                      Expanded(
                                        child: Container(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 10,
                                            vertical: 10,
                                          ),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFFF1F5F1),
                                            borderRadius: BorderRadius.circular(
                                              10,
                                            ),
                                            border: Border.all(
                                              color: const Color(0xFFE2E8F0),
                                              width: 1.2,
                                            ),
                                          ),
                                          child: Text(
                                            _jamSelesaiHour.toString().padLeft(
                                              2,
                                              '0',
                                            ),
                                            textAlign: TextAlign.center,
                                            style: const TextStyle(
                                              fontSize: 16,
                                              color: Color(0xFF1E293B),
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ),
                                      ),
                                      const SizedBox(width: 10),
                                      const Text(
                                        ':',
                                        style: TextStyle(
                                          fontSize: 20,
                                          fontWeight: FontWeight.bold,
                                          color: Color(0xFF1E293B),
                                        ),
                                      ),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: Container(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 10,
                                            vertical: 10,
                                          ),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFFF1F5F1),
                                            borderRadius: BorderRadius.circular(
                                              10,
                                            ),
                                            border: Border.all(
                                              color: const Color(0xFFE2E8F0),
                                              width: 1.2,
                                            ),
                                          ),
                                          child: Text(
                                            _jamSelesaiMinute
                                                .toString()
                                                .padLeft(2, '0'),
                                            textAlign: TextAlign.center,
                                            style: const TextStyle(
                                              fontSize: 16,
                                              color: Color(0xFF1E293B),
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),

                        const SizedBox(height: 18),

                        // Duration info
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(
                            horizontal: 14,
                            vertical: 12,
                          ),
                          decoration: BoxDecoration(
                            color: const Color(0xFFDCFCE7),
                            borderRadius: BorderRadius.circular(18),
                          ),
                          child: Row(
                            children: [
                              const Icon(
                                Icons.access_time_rounded,
                                color: Color(0xFF0A6332),
                                size: 20,
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  'Total durasi peminjaman : $_durasiJam jam',
                                  style: const TextStyle(
                                    fontSize: 16,
                                    fontWeight: FontWeight.w700,
                                    color: Color(0xFF0A6332),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),

                        const SizedBox(height: 18),

                        // Keterangan
                        const Text(
                          'Keterangan',
                          style: TextStyle(
                            fontSize: 16,
                            color: Color(0xFF1E293B),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: const Color(0xFFF1F5F1),
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(
                              color: const Color(0xFFE2E8F0),
                              width: 1.2,
                            ),
                          ),
                          child: TextField(
                            controller: _notesController,
                            minLines: 4,
                            maxLines: 6,
                            maxLength: 5000,
                            buildCounter: (
                              context, {
                              required currentLength,
                              required isFocused,
                              maxLength,
                            }) => null,
                            decoration: const InputDecoration(
                              hintText: 'Masukkan keterangan...',
                              hintStyle: TextStyle(
                                color: Color(0xFF64748B),
                                fontSize: 14,
                              ),
                              border: InputBorder.none,
                            ),
                            style: const TextStyle(
                              fontSize: 14,
                              color: Color(0xFF1E293B),
                            ),
                          ),
                        ),
                        const SizedBox(height: 16),
                        const Text(
                          'Lampiran PDF (opsional)',
                          style: TextStyle(
                            fontSize: 16,
                            color: Color(0xFF1E293B),
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: const Color(0xFFE2E8F0)),
                          ),
                          child: Row(
                            children: [
                              const Icon(
                                Icons.picture_as_pdf_outlined,
                                color: Color(0xFFB91C1C),
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Text(
                                  _lampiranPdf?.name ??
                                      'Belum ada file yang dipilih',
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontSize: 13,
                                    color: Color(0xFF475569),
                                  ),
                                ),
                              ),
                              TextButton(
                                onPressed: _pilihLampiranPdf,
                                child: Text(
                                  _lampiranPdf == null ? 'Pilih' : 'Ganti',
                                ),
                              ),
                              if (_lampiranPdf != null)
                                IconButton(
                                  tooltip: 'Hapus lampiran',
                                  onPressed: () {
                                    setState(() {
                                      _lampiranPdf = null;
                                      _lampiranPdfBytes = null;
                                    });
                                  },
                                  icon: const Icon(
                                    Icons.close_rounded,
                                    color: Color(0xFF64748B),
                                  ),
                                ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 6),
                        const Text(
                          'Format PDF, ukuran maksimal 10 MB.',
                          style: TextStyle(
                            fontSize: 12,
                            color: Color(0xFF64748B),
                          ),
                        ),

                        const SizedBox(height: 24),

                        // Buttons
                        Row(
                          children: [
                            Expanded(
                              child: SizedBox(
                                height: 50,
                                child: OutlinedButton.icon(
                                  onPressed: () => Navigator.pop(context),
                                  style: OutlinedButton.styleFrom(
                                    side: const BorderSide(
                                      color: Color(0xFFC62828),
                                      width: 1.2,
                                    ),
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                    backgroundColor: Colors.white,
                                  ),
                                  icon: const Icon(
                                    Icons.arrow_back_rounded,
                                    size: 20,
                                    color: Color(0xFFC62828),
                                  ),
                                  label: const Text(
                                    'Kembali',
                                    style: TextStyle(
                                      fontSize: 16,
                                      fontWeight: FontWeight.w800,
                                      color: Color(0xFFC62828),
                                    ),
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: SizedBox(
                                height: 50,
                                child: ElevatedButton.icon(
                                  onPressed: () {
                                    final selectedResponsibleIndex =
                                        _responsiblePeople.indexWhere(
                                          (person) =>
                                              person.idNumber ==
                                              _pilihanPenanggungJawabId,
                                        );
                                    final selectedResponsible =
                                        selectedResponsibleIndex < 0
                                        ? null
                                        : _responsiblePeople[selectedResponsibleIndex];
                                    final kegiatan = _kegiatanController.text
                                        .trim();
                                    if (kegiatan.isEmpty ||
                                        selectedResponsible == null) {
                                      ScaffoldMessenger.of(context)
                                          .showSnackBar(
                                            const SnackBar(
                                              content: Text(
                                                'Pilih kegiatan dan penanggung jawab.',
                                              ),
                                            ),
                                          );
                                      return;
                                    }
                                    final previous = ModalRoute.of(context)
                                        ?.settings
                                        .arguments;
                                    final arguments = previous is Map
                                        ? Map<String, dynamic>.from(previous)
                                        : <String, dynamic>{};
                                    arguments.addAll({
                                      'kegiatan': kegiatan,
                                      'jenisKegiatan': 'akademik',
                                      'penanggungJawab':
                                          selectedResponsible.name,
                                      'penanggungJawabId':
                                          selectedResponsible.idNumber,
                                      'tanggal': _tanggalPeminjaman,
                                      'tanggalApi': _tanggalApi(),
                                      'jamMulai':
                                          '${_jamMulaiHour.toString().padLeft(2, '0')}:'
                                          '${_jamMulaiMinute.toString().padLeft(2, '0')}',
                                      'jamSelesai':
                                          '${_jamSelesaiHour.toString().padLeft(2, '0')}:'
                                          '${_jamSelesaiMinute.toString().padLeft(2, '0')}',
                                      'durasiJam': _durasiJam,
                                      'keterangan': _notesController.text
                                          .trim(),
                                      'lampiranPdfBytes': _lampiranPdfBytes,
                                      'lampiranPdfNama': _lampiranPdf?.name,
                                    });
                                    Navigator.pushNamed(
                                      context,
                                      AppRoutes.pengajuanRuangTahap3,
                                      arguments: arguments,
                                    );
                                  },
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: const Color(0xFF0A6332),
                                    foregroundColor: Colors.white,
                                    elevation: 0,
                                    shape: RoundedRectangleBorder(
                                      borderRadius: BorderRadius.circular(12),
                                    ),
                                  ),
                                  icon: const Icon(
                                    Icons.arrow_forward_rounded,
                                    size: 20,
                                  ),
                                  label: const Text(
                                    'Lanjut isi form',
                                    style: TextStyle(
                                      fontSize: 16,
                                      fontWeight: FontWeight.w800,
                                    ),
                                  ),
                                ),
                              ),
                            ),
                          ],
                        ),

                        const SizedBox(height: 24),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildResponsibleDropdown() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(
          width: double.infinity,
          padding: const EdgeInsets.symmetric(horizontal: 12),
          decoration: BoxDecoration(
            color: const Color(0xFFF1F5F1),
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: const Color(0xFFE2E8F0), width: 1.2),
          ),
          child: DropdownButtonHideUnderline(
            child: DropdownButton<String>(
              isExpanded: true,
              value: _pilihanPenanggungJawabId,
              hint: Text(
                _isLoadingResponsiblePeople
                    ? 'Memuat penanggung jawab...'
                    : 'Pilih penanggung jawab',
              ),
              icon: const Icon(
                Icons.expand_more_rounded,
                color: Color(0xFF64748B),
                size: 24,
              ),
              style: const TextStyle(
                fontSize: 16,
                color: Color(0xFF1E293B),
                fontWeight: FontWeight.w600,
              ),
              onChanged:
                  _isLoadingResponsiblePeople || _responsiblePeople.isEmpty
                  ? null
                  : (value) {
                      setState(() => _pilihanPenanggungJawabId = value);
                    },
              items: _responsiblePeople
                  .map(
                    (person) => DropdownMenuItem<String>(
                      value: person.idNumber,
                      child: Text(person.name),
                    ),
                  )
                  .toList(growable: false),
            ),
          ),
        ),
        if (_isLoadingResponsiblePeople) ...[
          const SizedBox(height: 8),
          const LinearProgressIndicator(minHeight: 2),
        ],
        if (_responsiblePeopleError != null) ...[
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: Text(
                  _responsiblePeopleError!,
                  style: const TextStyle(
                    color: Color(0xFFB91C1C),
                    fontSize: 12,
                  ),
                ),
              ),
              TextButton(
                onPressed: _loadResponsiblePeople,
                child: const Text('Coba lagi'),
              ),
            ],
          ),
        ] else if (!_isLoadingResponsiblePeople &&
            _responsiblePeople.isEmpty) ...[
          const SizedBox(height: 8),
          const Text(
            'Belum ada penanggung jawab aktif.',
            style: TextStyle(color: Color(0xFF64748B), fontSize: 12),
          ),
        ],
      ],
    );
  }
}
