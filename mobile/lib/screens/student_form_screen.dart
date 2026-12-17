import 'package:dio/dio.dart';
import 'package:flutter/material.dart';

import '../models/student.dart';
import '../services/api_error.dart';
import '../services/api_service.dart';

class StudentFormScreen extends StatefulWidget {
  const StudentFormScreen({super.key, this.student});

  final Student? student;

  @override
  State<StudentFormScreen> createState() => _StudentFormScreenState();
}

class _StudentFormScreenState extends State<StudentFormScreen> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _nameController;
  late final TextEditingController _emailController;
  late final TextEditingController _studentNumberController;
  late final TextEditingController _courseController;
  final _passwordController = TextEditingController();
  final _passwordConfirmationController = TextEditingController();
  late int _yearLevel;
  bool _isSaving = false;
  String? _error;
  Map<String, String> _fieldErrors = const {};

  bool get _isEditing => widget.student != null;

  @override
  void initState() {
    super.initState();
    final student = widget.student;
    _nameController = TextEditingController(text: student?.name ?? '');
    _emailController = TextEditingController(text: student?.email ?? '');
    _studentNumberController = TextEditingController(
      text: student?.studentNumber ?? '',
    );
    _courseController = TextEditingController(text: student?.course ?? '');
    _yearLevel = student?.yearLevel ?? 1;
  }

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _studentNumberController.dispose();
    _courseController.dispose();
    _passwordController.dispose();
    _passwordConfirmationController.dispose();
    super.dispose();
  }

  Future<void> _saveStudent() async {
    setState(() {
      _fieldErrors = const {};
      _error = null;
    });
    if (!(_formKey.currentState?.validate() ?? false)) return;

    setState(() => _isSaving = true);
    final data = <String, dynamic>{
      'name': _nameController.text.trim(),
      'email': _emailController.text.trim(),
      'student_number': _studentNumberController.text.trim().isEmpty
          ? null
          : _studentNumberController.text.trim(),
      'course': _courseController.text.trim(),
      'year_level': _yearLevel,
      if (!_isEditing) ...{
        'password': _passwordController.text,
        'password_confirmation': _passwordConfirmationController.text,
      },
    };

    try {
      final student = _isEditing
          ? await ApiService.instance.updateStudent(widget.student!.id, data)
          : await ApiService.instance.createStudent(data);
      if (mounted) Navigator.pop(context, student);
    } on DioException catch (error) {
      if (mounted) {
        setState(() {
          _fieldErrors = apiValidationErrors(error);
          _error = _fieldErrors.isEmpty
              ? apiErrorMessage(error, fallback: 'Could not save this student.')
              : null;
        });
      }
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text(_isEditing ? 'Edit student' : 'Add student'),
        actions: [
          TextButton(
            onPressed: _isSaving ? null : _saveStudent,
            child: _isSaving
                ? const SizedBox.square(
                    dimension: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : const Text('Save'),
          ),
        ],
      ),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            if (_error != null) ...[
              Text(
                _error!,
                style: TextStyle(color: Theme.of(context).colorScheme.error),
              ),
              const SizedBox(height: 16),
            ],
            TextFormField(
              controller: _nameController,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.next,
              decoration: InputDecoration(
                labelText: 'Full name *',
                prefixIcon: const Icon(Icons.person_outline),
                errorText: _fieldErrors['name'],
              ),
              validator: (value) => value == null || value.trim().isEmpty
                  ? 'Name is required.'
                  : null,
            ),
            const SizedBox(height: 16),
            TextFormField(
              controller: _emailController,
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.next,
              decoration: InputDecoration(
                labelText: 'Email *',
                prefixIcon: const Icon(Icons.email_outlined),
                errorText: _fieldErrors['email'],
              ),
              validator: (value) {
                if (value == null || value.trim().isEmpty) {
                  return 'Email is required.';
                }
                if (!value.contains('@')) return 'Enter a valid email.';
                return null;
              },
            ),
            const SizedBox(height: 16),
            TextFormField(
              controller: _courseController,
              textCapitalization: TextCapitalization.characters,
              textInputAction: TextInputAction.next,
              decoration: InputDecoration(
                labelText: 'Course *',
                prefixIcon: const Icon(Icons.school_outlined),
                errorText: _fieldErrors['course'],
              ),
              validator: (value) => value == null || value.trim().isEmpty
                  ? 'Course is required.'
                  : null,
            ),
            const SizedBox(height: 16),
            DropdownButtonFormField<int>(
              initialValue: _yearLevel,
              decoration: InputDecoration(
                labelText: 'Year level *',
                prefixIcon: const Icon(Icons.format_list_numbered),
                errorText: _fieldErrors['year_level'],
              ),
              items: List.generate(
                5,
                (index) => DropdownMenuItem(
                  value: index + 1,
                  child: Text('Year ${index + 1}'),
                ),
              ),
              onChanged: _isSaving
                  ? null
                  : (value) {
                      if (value != null) setState(() => _yearLevel = value);
                    },
            ),
            const SizedBox(height: 16),
            TextFormField(
              controller: _studentNumberController,
              textInputAction: _isEditing
                  ? TextInputAction.done
                  : TextInputAction.next,
              decoration: InputDecoration(
                labelText: 'Student number (optional)',
                prefixIcon: const Icon(Icons.badge_outlined),
                errorText: _fieldErrors['student_number'] ??
                    _fieldErrors['student_id'],
              ),
            ),
            if (!_isEditing) ...[
              const SizedBox(height: 16),
              TextFormField(
                controller: _passwordController,
                obscureText: true,
                decoration: InputDecoration(
                  labelText: 'Initial password *',
                  prefixIcon: const Icon(Icons.lock_outline),
                  errorText: _fieldErrors['password'],
                ),
                validator: (value) {
                  if (value == null || value.isEmpty) {
                    return 'An initial password is required.';
                  }
                  if (value.length < 8) {
                    return 'Use at least 8 characters.';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 16),
              TextFormField(
                controller: _passwordConfirmationController,
                obscureText: true,
                decoration: InputDecoration(
                  labelText: 'Confirm initial password *',
                  prefixIcon: const Icon(Icons.lock_outline),
                  errorText: _fieldErrors['password_confirmation'],
                ),
                validator: (value) =>
                    value != _passwordController.text
                    ? 'Passwords do not match.'
                    : null,
              ),
            ],
            const SizedBox(height: 28),
            FilledButton.icon(
              onPressed: _isSaving ? null : _saveStudent,
              icon: const Icon(Icons.save_outlined),
              label: Text(_isEditing ? 'Save changes' : 'Create account'),
            ),
          ],
        ),
      ),
    );
  }
}
