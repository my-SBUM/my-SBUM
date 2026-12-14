import 'package:flutter/material.dart';
import 'package:my_sbum/model/catatan_pengajuan.dart';

class ApprovalProgressCard extends StatelessWidget {
  const ApprovalProgressCard({super.key, required this.record});

  final RequestRecord record;

  static const _stages = ['Penanggung Jawab', 'PIC', 'Admin SBUM'];

  List<ApprovalStage> get _displayStages {
    if (record.approvalStages.isNotEmpty) return record.approvalStages;

    final fallbackStatus = switch (record.status) {
      'Diterima' => 'disetujui',
      'Menunggu' => 'menunggu',
      _ => 'belum_diketahui',
    };
    return _stages
        .map((stage) => ApprovalStage(stage: stage, status: fallbackStatus))
        .toList(growable: false);
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(22),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Tahap Persetujuan',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w800,
              color: Color(0xFF0F2D44),
            ),
          ),
          const SizedBox(height: 12),
          for (var index = 0; index < _displayStages.length; index++) ...[
            if (index > 0) const Divider(height: 18, color: Color(0xFFEDEFF2)),
            _ApprovalStageRow(stage: _displayStages[index]),
          ],
        ],
      ),
    );
  }
}

class _ApprovalStageRow extends StatelessWidget {
  const _ApprovalStageRow({required this.stage});

  final ApprovalStage stage;

  @override
  Widget build(BuildContext context) {
    final (label, color, icon) = switch (stage.status) {
      'disetujui' => (
        'Disetujui',
        const Color(0xFF15803D),
        Icons.check_circle_rounded,
      ),
      'ditolak' => ('Ditolak', const Color(0xFFDC2626), Icons.cancel_rounded),
      'menunggu' => (
        'Menunggu',
        const Color(0xFFD97706),
        Icons.schedule_rounded,
      ),
      _ => (
        'Belum tercatat',
        const Color(0xFF64748B),
        Icons.help_outline_rounded,
      ),
    };

    return Row(
      children: [
        Icon(icon, size: 20, color: color),
        const SizedBox(width: 10),
        Expanded(
          child: Text(
            stage.stage,
            style: const TextStyle(
              fontSize: 14,
              fontWeight: FontWeight.w600,
              color: Color(0xFF334155),
            ),
          ),
        ),
        Text(
          label,
          style: TextStyle(
            fontSize: 13,
            fontWeight: FontWeight.w700,
            color: color,
          ),
        ),
      ],
    );
  }
}
