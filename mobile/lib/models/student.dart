class Student {
  const Student({
    required this.id,
    required this.name,
    required this.email,
    required this.studentNumber,
    required this.course,
    required this.yearLevel,
    required this.createdAt,
  });

  final int id;
  final String name;
  final String email;
  final String? studentNumber;
  final String? course;
  final int? yearLevel;
  final DateTime createdAt;

  factory Student.fromJson(Map<String, dynamic> json) {
    return Student(
      id: (json['id'] as num).toInt(),
      name: json['name'] as String,
      email: json['email'] as String,
      studentNumber:
          (json['student_number'] ?? json['student_id']) as String?,
      course: json['course'] as String?,
      yearLevel: (json['year_level'] as num?)?.toInt(),
      createdAt: DateTime.parse(json['created_at'] as String),
    );
  }

  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
    'email': email,
    'student_number': studentNumber,
    'course': course,
    'year_level': yearLevel,
    'created_at': createdAt.toIso8601String(),
  };
}

class StudentPage {
  const StudentPage({
    required this.students,
    required this.currentPage,
    required this.lastPage,
    required this.total,
    this.isOffline = false,
  });

  final List<Student> students;
  final int currentPage;
  final int lastPage;
  final int total;
  final bool isOffline;

  bool get hasMore => currentPage < lastPage;

  factory StudentPage.fromJson(Map<String, dynamic> json) => StudentPage(
    students: (json['students'] as List)
        .map(
          (item) => Student.fromJson(Map<String, dynamic>.from(item as Map)),
        )
        .toList(),
    currentPage: (json['current_page'] as num).toInt(),
    lastPage: (json['last_page'] as num).toInt(),
    total: (json['total'] as num).toInt(),
    isOffline: json['is_offline'] as bool? ?? false,
  );

  Map<String, dynamic> toJson() => {
    'students': students.map((student) => student.toJson()).toList(),
    'current_page': currentPage,
    'last_page': lastPage,
    'total': total,
  };

  StudentPage asOffline() => StudentPage(
    students: students,
    currentPage: currentPage,
    lastPage: lastPage,
    total: total,
    isOffline: true,
  );
}
