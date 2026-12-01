import 'package:file_selector/file_selector.dart';
import 'package:flutter/material.dart';

import '../../data/layanan/layanan_peminjaman.dart';
import '../../inti/rute/rute_aplikasi.dart';

class FormPeminjaman extends StatefulWidget {
  const FormPeminjaman({super.key, required this.jenis, this.pilihanAwal});
  final String jenis;
  final String? pilihanAwal;

  @override
  State<FormPeminjaman> createState() => _FormPeminjamanState();
}

class _FormPeminjamanState extends State<FormPeminjaman> {
  final _api = LayananPeminjaman();
  final _form = GlobalKey<FormState>();
  final _nama = TextEditingController();
  final _catatan = TextEditingController();
  late Future<DataFormPeminjaman> _data;
  String? _fasilitas, _pj, _pesan;
  String _kategori = 'akademik';
  DateTime? _tanggal;
  TimeOfDay? _mulai, _selesai;
  XFile? _surat;
  bool _sibuk = false;
  bool get _ruangan => widget.jenis == 'ruangan';

  @override
  void initState() {
    super.initState();
    _data = _muat();
  }

  Future<DataFormPeminjaman> _muat() async {
    final data = await _api.pilihan(widget.jenis);
    final matches = data.fasilitas.where(
      (f) => f.kode == widget.pilihanAwal || f.nama == widget.pilihanAwal,
    );
    _fasilitas = widget.pilihanAwal != null && matches.length == 1
        ? matches.first.id
        : null;
    return data;
  }

  @override
  void dispose() {
    _nama.dispose();
    _catatan.dispose();
    super.dispose();
  }

  String _jam(TimeOfDay jam) =>
      '${jam.hour.toString().padLeft(2, '0')}:${jam.minute.toString().padLeft(2, '0')}';
  String get _hari => _tanggal!.toIso8601String().substring(0, 10);

  Future<void> _pilihTanggal() async {
    final hari = DateUtils.dateOnly(
      DateTime.now().toUtc().add(const Duration(hours: 7)),
    );
    final tanggal = await showDatePicker(
      context: context,
      firstDate: hari,
      lastDate: DateTime(2100),
      initialDate: _tanggal ?? hari,
    );
    if (mounted && tanggal != null) setState(() => _tanggal = tanggal);
  }

  Future<void> _pilihJam(bool mulai) async {
    final jam = await showTimePicker(
      context: context,
      initialTime:
          (mulai ? _mulai : _selesai) ?? const TimeOfDay(hour: 8, minute: 0),
    );
    if (mounted && jam != null) {
      setState(() {
        if (mulai) {
          _mulai = jam;
        } else {
          _selesai = jam;
        }
      });
    }
  }

  Future<void> _pilihSurat() async {
    try {
      final file = await openFile(
        acceptedTypeGroups: [
          const XTypeGroup(
            label: 'PDF',
            extensions: ['pdf'],
            mimeTypes: ['application/pdf'],
            uniformTypeIdentifiers: ['com.adobe.pdf'],
          ),
        ],
      );
      if (file == null) return;
      final size = await file.length();
      if (!mounted) return;
      setState(() {
        if (size > 2 * 1024 * 1024 || size == 0) {
          _pesan = 'Pilih PDF yang berisi dokumen dan berukuran maksimal 2 MB.';
        } else {
          _surat = file;
          _pesan = null;
        }
      });
    } catch (_) {
      if (mounted) setState(() => _pesan = 'Berkas tidak dapat dibuka.');
    }
  }

  Future<void> _kirim(DataFormPeminjaman data) async {
    if (_sibuk || !_form.currentState!.validate()) return;
    if (_tanggal == null ||
        _mulai == null ||
        _selesai == null ||
        _surat == null) {
      setState(
        () => _pesan =
            'Lengkapi tanggal, jam mulai, jam selesai, dan surat permohonan.',
      );
      return;
    }
    if (_jam(_mulai!).compareTo(_jam(_selesai!)) >= 0) {
      setState(() => _pesan = 'Jam selesai harus setelah jam mulai.');
      return;
    }
    final item = data.fasilitas.firstWhere((f) => f.id == _fasilitas);
    final fields = {
      'jenis': widget.jenis,
      'fasilitas_id': item.id,
      'tanggal': _hari,
      'jam_mulai': _jam(_mulai!),
      'jam_selesai': _jam(_selesai!),
      'name_kegiatan': _nama.text.trim(),
      'jenis_kegiatan': _kategori,
      'keterangan': _catatan.text.trim(),
      if (data.perluPj) 'pj': _pj!,
    };
    setState(() {
      _sibuk = true;
      _pesan = null;
    });
    try {
      await _api.cekJadwal(fields);
      if (!mounted) return;
      final lanjut = await showDialog<bool>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('Konfirmasi pengajuan'),
          content: Text(
            '${item.kode} · ${item.nama}\n${_nama.text.trim()}\n$_hari, ${_jam(_mulai!)}–${_jam(_selesai!)} WIB\nSurat: ${_surat!.name}',
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: const Text('Ubah'),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(ctx, true),
              child: const Text('Kirim'),
            ),
          ],
        ),
      );
      if (!mounted || lanjut != true) return;
      final id = await _api.ajukan(fields, _surat!);
      if (mounted) {
        Navigator.pushNamedAndRemoveUntil(
          context,
          AppRoutes.pengajuanBerhasil,
          (_) => false,
          arguments: id,
        );
      }
    } catch (error) {
      if (mounted) setState(() => _pesan = error.toString());
    } finally {
      if (mounted) setState(() => _sibuk = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text('Pengajuan ${_ruangan ? 'ruangan' : 'alat'}')),
      body: SafeArea(
        child: FutureBuilder<DataFormPeminjaman>(
          future: _data,
          builder: (context, snapshot) {
            if (snapshot.connectionState != ConnectionState.done) {
              return const Center(child: CircularProgressIndicator());
            }
            final data = snapshot.data;
            if (data == null || data.fasilitas.isEmpty) {
              return Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      snapshot.error?.toString() ??
                          'Belum ada ${widget.jenis} yang tersedia.',
                    ),
                    TextButton(
                      onPressed: () => setState(() => _data = _muat()),
                      child: const Text('Muat ulang'),
                    ),
                  ],
                ),
              );
            }
            return AbsorbPointer(
              absorbing: _sibuk,
              child: Form(
                key: _form,
                child: ListView(
                  padding: const EdgeInsets.all(20),
                  children: [
                    DropdownButtonFormField<String>(
                      initialValue: _fasilitas,
                      isExpanded: true,
                      decoration: InputDecoration(
                        labelText: _ruangan ? 'Ruangan' : 'Unit alat',
                      ),
                      items: [
                        for (final f in data.fasilitas)
                          DropdownMenuItem(
                            value: f.id,
                            child: Text('${f.kode} · ${f.nama}'),
                          ),
                      ],
                      onChanged: (v) => _fasilitas = v,
                      validator: (v) => v == null ? 'Pilih fasilitas.' : null,
                    ),
                    TextFormField(
                      controller: _nama,
                      maxLength: 255,
                      decoration: const InputDecoration(
                        labelText: 'Nama kegiatan',
                      ),
                      validator: (v) => (v ?? '').trim().isEmpty
                          ? 'Isi nama kegiatan.'
                          : null,
                    ),
                    DropdownButtonFormField<String>(
                      initialValue: _kategori,
                      decoration: const InputDecoration(
                        labelText: 'Jenis kegiatan',
                      ),
                      items: const [
                        DropdownMenuItem(
                          value: 'akademik',
                          child: Text('Akademik'),
                        ),
                        DropdownMenuItem(
                          value: 'non-akademik',
                          child: Text('Non-akademik'),
                        ),
                      ],
                      onChanged: (v) => _kategori = v!,
                    ),
                    if (data.perluPj)
                      DropdownButtonFormField<String>(
                        isExpanded: true,
                        decoration: const InputDecoration(
                          labelText: 'Dosen penanggung jawab',
                        ),
                        items: [
                          for (final d in data.dosen)
                            DropdownMenuItem(value: d.id, child: Text(d.nama)),
                        ],
                        onChanged: (v) => _pj = v,
                        validator: (v) =>
                            v == null ? 'Pilih dosen penanggung jawab.' : null,
                      ),
                    ListTile(
                      title: const Text('Tanggal peminjaman'),
                      subtitle: Text(
                        _tanggal == null ? 'Pilih tanggal' : _hari,
                      ),
                      onTap: _pilihTanggal,
                    ),
                    Row(
                      children: [
                        for (final mulai in [true, false])
                          Expanded(
                            child: OutlinedButton(
                              onPressed: () => _pilihJam(mulai),
                              child: Text(
                                mulai
                                    ? (_mulai == null
                                          ? 'Jam mulai'
                                          : _jam(_mulai!))
                                    : (_selesai == null
                                          ? 'Jam selesai'
                                          : _jam(_selesai!)),
                              ),
                            ),
                          ),
                      ],
                    ),
                    TextFormField(
                      controller: _catatan,
                      maxLength: 3000,
                      decoration: const InputDecoration(
                        labelText: 'Keterangan (opsional)',
                      ),
                    ),
                    OutlinedButton.icon(
                      onPressed: _pilihSurat,
                      icon: const Icon(Icons.attach_file),
                      label: Text(
                        _surat?.name ?? 'Lampirkan surat PDF (maks. 2 MB)',
                      ),
                    ),
                    if (_pesan != null)
                      Text(
                        _pesan!,
                        style: TextStyle(
                          color: Theme.of(context).colorScheme.error,
                        ),
                      ),
                    const SizedBox(height: 16),
                    FilledButton(
                      onPressed: _sibuk ? null : () => _kirim(data),
                      child: Text(
                        _sibuk ? 'Memproses…' : 'Cek jadwal dan lanjutkan',
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}
