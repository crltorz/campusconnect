import 'package:dio/dio.dart';
import 'package:flutter/material.dart';

import '../models/schedule.dart';
import '../services/api_error.dart';
import '../services/api_service.dart';
import '../widgets/loading_error_widget.dart';

class ScheduleScreen extends StatefulWidget {
  const ScheduleScreen({super.key});

  @override
  State<ScheduleScreen> createState() => _ScheduleScreenState();
}

class _ScheduleScreenState extends State<ScheduleScreen> {
  ScheduleData? _schedule;
  bool _isLoading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadSchedule();
  }

  Future<void> _loadSchedule() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final schedule = await ApiService.instance.getSchedule();
      if (mounted) setState(() => _schedule = schedule);
    } on DioException catch (error) {
      if (mounted) setState(() => _error = apiErrorMessage(error));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final schedule = _schedule;
    final days = schedule?.weeklySchedule ?? const <DaySchedule>[];

    return LoadingErrorWidget(
      isLoading: _isLoading,
      error: _error,
      hasData: schedule != null,
      onRetry: _loadSchedule,
      emptyMessage: 'Your schedule is not available.',
      child: schedule == null
          ? const SizedBox.shrink()
          : DefaultTabController(
              length: days.length,
              child: Column(
                children: [
                  Padding(
                    padding: const EdgeInsets.all(16),
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            '${schedule.summary['total_subjects'] ?? 0} subjects',
                            style: Theme.of(context).textTheme.titleMedium,
                          ),
                        ),
                        Text(
                          '${schedule.summary['semester'] ?? ''} ${schedule.summary['school_year'] ?? ''}',
                        ),
                      ],
                    ),
                  ),
                  if (days.isEmpty)
                    const Expanded(
                      child: Center(child: Text('No schedule days.')),
                    )
                  else ...[
                    TabBar(
                      isScrollable: true,
                      tabs: days.map((day) => Tab(text: day.day)).toList(),
                    ),
                    Expanded(
                      child: TabBarView(
                        children: days
                            .map((day) => _DayScheduleView(day: day))
                            .toList(),
                      ),
                    ),
                  ],
                ],
              ),
            ),
    );
  }
}

class _DayScheduleView extends StatelessWidget {
  const _DayScheduleView({required this.day});

  final DaySchedule day;

  @override
  Widget build(BuildContext context) {
    if (day.classes.isEmpty) {
      return Center(child: Text('No classes on ${day.day}.'));
    }

    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: day.classes.length,
      separatorBuilder: (_, _) => const SizedBox(height: 8),
      itemBuilder: (context, index) {
        final entry = day.classes[index];
        final title =
            entry['subject_name'] as String? ??
            entry['subject_code'] as String? ??
            'Class';
        final room = entry['room'] as String? ?? 'Room not specified';
        final start = entry['time_start'] as String? ?? '';
        final end = entry['time_end'] as String? ?? '';

        return Card(
          child: ListTile(
            leading: const CircleAvatar(child: Icon(Icons.school_outlined)),
            title: Text(title),
            subtitle: Text('${entry['subject_code'] ?? ''} · $room'),
            trailing: Text('$start\n$end', textAlign: TextAlign.end),
          ),
        );
      },
    );
  }
}
