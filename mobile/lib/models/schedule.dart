class ScheduleData {
  const ScheduleData({
    required this.student,
    required this.weeklySchedule,
    required this.summary,
  });

  final Map<String, dynamic> student;
  final List<DaySchedule> weeklySchedule;
  final Map<String, dynamic> summary;

  factory ScheduleData.fromJson(Map<String, dynamic> json) {
    return ScheduleData(
      student: Map<String, dynamic>.from(json['student'] as Map? ?? const {}),
      weeklySchedule: (json['weekly_schedule'] as List? ?? const [])
          .map(
            (day) =>
                DaySchedule.fromJson(Map<String, dynamic>.from(day as Map)),
          )
          .toList(),
      summary: Map<String, dynamic>.from(json['summary'] as Map? ?? const {}),
    );
  }
}

class DaySchedule {
  const DaySchedule({required this.day, required this.classes});

  final String day;
  final List<Map<String, dynamic>> classes;

  factory DaySchedule.fromJson(Map<String, dynamic> json) {
    return DaySchedule(
      day: json['day'] as String? ?? '',
      classes: (json['classes'] as List? ?? const [])
          .map((entry) => Map<String, dynamic>.from(entry as Map))
          .toList(),
    );
  }
}
