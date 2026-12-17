import 'dart:async';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';

import '../models/student.dart';
import '../services/api_error.dart';
import '../services/api_service.dart';

class StudentsScreen extends StatefulWidget {
  const StudentsScreen({super.key});

  @override
  State<StudentsScreen> createState() => _StudentsScreenState();
}

class _StudentsScreenState extends State<StudentsScreen> {
  final _searchController = TextEditingController();
  final _scrollController = ScrollController();
  Timer? _searchDebounce;
  List<Student> _students = const [];
  int _currentPage = 1;
  int _lastPage = 1;
  int _total = 0;
  int _requestVersion = 0;
  bool _isLoading = true;
  bool _isLoadingMore = false;
  bool _isOffline = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    _loadStudents();
  }

  @override
  void dispose() {
    _searchDebounce?.cancel();
    _searchController.dispose();
    _scrollController
      ..removeListener(_onScroll)
      ..dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 200) {
      _loadMore();
    }
  }

  void _onSearchChanged(String _) {
    _searchDebounce?.cancel();
    _searchDebounce = Timer(
      const Duration(milliseconds: 350),
      () => _loadStudents(),
    );
  }

  Future<void> _loadStudents({bool loadMore = false}) async {
    if (loadMore && (_isLoadingMore || _currentPage >= _lastPage)) return;

    final requestVersion = ++_requestVersion;
    final nextPage = loadMore ? _currentPage + 1 : 1;
    if (mounted) {
      setState(() {
        _error = null;
        if (loadMore) {
          _isLoadingMore = true;
        } else {
          _isLoading = true;
          _isOffline = false;
        }
      });
    }

    try {
      final result = await ApiService.instance.getStudents(
        page: nextPage,
        search: _searchController.text,
      );
      if (!mounted || requestVersion != _requestVersion) return;
      setState(() {
        _students = loadMore
            ? [..._students, ...result.students]
            : result.students;
        _currentPage = result.currentPage;
        _lastPage = result.lastPage;
        _total = result.total;
        _isOffline = result.isOffline;
      });
    } on DioException catch (error) {
      if (!mounted || requestVersion != _requestVersion) return;
      setState(() => _error = apiErrorMessage(error));
    } finally {
      if (mounted && requestVersion == _requestVersion) {
        setState(() {
          _isLoading = false;
          _isLoadingMore = false;
        });
      }
    }
  }

  Future<void> _loadMore() => _loadStudents(loadMore: true);

  Future<void> _createStudent() async {
    final created = await Navigator.pushNamed<Student>(
      context,
      '/students/form',
    );
    if (created != null && mounted) await _loadStudents();
  }

  Future<void> _openStudent(Student student) async {
    await Navigator.pushNamed<void>(
      context,
      '/students/detail',
      arguments: student,
    );
    if (mounted) await _loadStudents();
  }

  Future<void> _deleteStudent(Student student) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Delete student?'),
        content: Text(
          'Delete ${student.name} and their CampusConnect account? '
          'This cannot be undone.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Delete'),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    final index = _students.indexWhere((item) => item.id == student.id);
    if (index < 0) return;
    setState(() {
      _students = [..._students]..removeAt(index);
      _total--;
      _error = null;
    });

    try {
      await ApiService.instance.deleteStudent(student.id);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Student deleted.')),
        );
      }
    } on DioException catch (error) {
      if (!mounted) return;
      setState(() {
        final restored = [..._students]..insert(index, student);
        _students = restored;
        _total++;
        _error = apiErrorMessage(error);
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('Students ($_total)'),
        actions: [
          IconButton(
            tooltip: 'Refresh students',
            onPressed: _isLoading ? null : () => _loadStudents(),
            icon: const Icon(Icons.refresh),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _createStudent,
        icon: const Icon(Icons.person_add_alt_1),
        label: const Text('Add student'),
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
            child: TextField(
              controller: _searchController,
              onChanged: _onSearchChanged,
              decoration: InputDecoration(
                hintText: 'Search name, email, course, or student number',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: _searchController.text.isEmpty
                    ? null
                    : IconButton(
                        tooltip: 'Clear search',
                        onPressed: () {
                          _searchController.clear();
                          _loadStudents();
                        },
                        icon: const Icon(Icons.clear),
                      ),
              ),
            ),
          ),
          if (_isOffline)
            MaterialBanner(
              content: const Text(
                'Offline: showing the last synced student list.',
              ),
              actions: [
                TextButton(
                  onPressed: () => _loadStudents(),
                  child: const Text('Retry'),
                ),
              ],
            ),
          if (_error != null)
            MaterialBanner(
              content: Text(_error!),
              actions: [
                TextButton(
                  onPressed: () => _loadStudents(),
                  child: const Text('Retry'),
                ),
              ],
            ),
          Expanded(child: _buildList()),
        ],
      ),
    );
  }

  Widget _buildList() {
    if (_isLoading && _students.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null && _students.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.cloud_off_outlined, size: 48),
              const SizedBox(height: 12),
              Text(_error!, textAlign: TextAlign.center),
              const SizedBox(height: 12),
              FilledButton(
                onPressed: () => _loadStudents(),
                child: const Text('Try again'),
              ),
            ],
          ),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: () => _loadStudents(),
      child: ListView.builder(
        controller: _scrollController,
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 96),
        itemCount: _students.isEmpty ? 1 : _students.length + 1,
        itemBuilder: (context, index) {
          if (_students.isEmpty) {
            return const SizedBox(
              height: 240,
              child: Center(child: Text('No students found.')),
            );
          }
          if (index == _students.length) {
            if (_isLoadingMore) {
              return const Padding(
                padding: EdgeInsets.all(16),
                child: Center(child: CircularProgressIndicator()),
              );
            }
            if (_currentPage < _lastPage) {
              return Center(
                child: TextButton(
                  onPressed: _loadMore,
                  child: const Text('Load more'),
                ),
              );
            }
            return const SizedBox(height: 16);
          }

          final student = _students[index];
          return Card(
            child: ListTile(
              onTap: () => _openStudent(student),
              leading: CircleAvatar(
                child: Text(
                  student.name.isEmpty ? '?' : student.name[0].toUpperCase(),
                ),
              ),
              title: Text(student.name),
              subtitle: Text(
                [
                  student.email,
                  if (student.course != null) student.course!,
                  if (student.studentNumber != null) student.studentNumber!,
                ].join(' • '),
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
              trailing: IconButton(
                tooltip: 'Delete ${student.name}',
                onPressed: () => _deleteStudent(student),
                icon: const Icon(Icons.delete_outline),
              ),
            ),
          );
        },
      ),
    );
  }
}
