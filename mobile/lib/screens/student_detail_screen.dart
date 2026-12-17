import 'package:flutter/material.dart';

import '../models/student.dart';

class StudentDetailScreen extends StatefulWidget {
  const StudentDetailScreen({super.key, required this.student});

  final Student student;

  @override
  State<StudentDetailScreen> createState() => _StudentDetailScreenState();
}

class _StudentDetailScreenState extends State<StudentDetailScreen> {
  late Student _student = widget.student;

  Future<void> _editStudent() async {
    final updated = await Navigator.pushNamed<Student>(
      context,
      '/students/form',
      arguments: _student,
    );
    if (updated != null && mounted) setState(() => _student = updated);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Student details'),
        actions: [
          IconButton(
            tooltip: 'Edit student',
            onPressed: _editStudent,
            icon: const Icon(Icons.edit_outlined),
          ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          Center(
            child: CircleAvatar(
              radius: 42,
              child: Text(
                _student.name.isEmpty ? '?' : _student.name[0].toUpperCase(),
                style: Theme.of(context).textTheme.headlineMedium,
              ),
            ),
          ),
          const SizedBox(height: 12),
          Center(
            child: Text(
              _student.name,
              style: Theme.of(context).textTheme.headlineSmall,
              textAlign: TextAlign.center,
            ),
          ),
          const SizedBox(height: 24),
          Card(
            child: Column(
              children: [
                _detailRow(Icons.email_outlined, 'Email', _student.email),
                _detailRow(
                  Icons.badge_outlined,
                  'Student number',
                  _student.studentNumber ?? 'Not provided',
                ),
                _detailRow(
                  Icons.school_outlined,
                  'Course',
                  _student.course ?? 'Not provided',
                ),
                _detailRow(
                  Icons.format_list_numbered,
                  'Year level',
                  _student.yearLevel == null
                      ? 'Not provided'
                      : 'Year ${_student.yearLevel}',
                ),
                _detailRow(
                  Icons.calendar_today_outlined,
                  'Created',
                  _student.createdAt.toLocal().toString().split(' ').first,
                  isLast: true,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _detailRow(
    IconData icon,
    String label,
    String value, {
    bool isLast = false,
  }) {
    return ListTile(
      leading: Icon(icon),
      title: Text(label, style: Theme.of(context).textTheme.labelMedium),
      subtitle: Text(value),
      shape: isLast
          ? null
          : Border(
              bottom: BorderSide(color: Theme.of(context).dividerColor),
            ),
    );
  }
}
