import 'package:dio/dio.dart';
import 'package:flutter/material.dart';

import '../services/api_error.dart';
import '../services/auth_service.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  final _nameController = TextEditingController();
  final _studentIdController = TextEditingController();
  Map<String, dynamic>? _user;
  bool _isEditing = false;
  bool _isSaving = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadUser();
  }

  @override
  void dispose() {
    _nameController.dispose();
    _studentIdController.dispose();
    super.dispose();
  }

  Future<void> _loadUser() async {
    final cachedUser = await AuthService.instance.getCachedUser();
    if (cachedUser != null && mounted) _applyUser(cachedUser);

    try {
      final user = await AuthService.instance.getMe();
      if (mounted) _applyUser(user);
    } on DioException catch (error) {
      if (mounted) setState(() => _error = apiErrorMessage(error));
    }
  }

  void _applyUser(Map<String, dynamic> user) {
    setState(() {
      _user = user;
      _nameController.text = user['name'] as String? ?? '';
      _studentIdController.text = user['student_id'] as String? ?? '';
    });
  }

  Future<void> _saveProfile() async {
    if (_nameController.text.trim().isEmpty) {
      setState(() => _error = 'Name is required.');
      return;
    }

    setState(() {
      _isSaving = true;
      _error = null;
    });

    try {
      final user = await AuthService.instance.updateProfile(
        name: _nameController.text.trim(),
        studentId: _studentIdController.text.trim(),
      );
      if (!mounted) return;
      _applyUser(user);
      setState(() => _isEditing = false);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Profile updated successfully.')),
      );
    } on DioException catch (error) {
      if (mounted) {
        setState(
          () => _error = apiErrorMessage(
            error,
            fallback: 'Profile update failed.',
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _isSaving = false);
    }
  }

  Future<void> _logout() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Log Out'),
        content: const Text('Are you sure you want to sign out?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Cancel'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Log Out'),
          ),
        ],
      ),
    );
    if (confirmed != true) return;

    try {
      await AuthService.instance.logout();
    } on DioException {
      // Local credentials are cleared in AuthService.logout even when the API fails.
    } finally {
      if (mounted) {
        Navigator.pushNamedAndRemoveUntil(context, '/login', (_) => false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final user = _user;

    return Scaffold(
      appBar: AppBar(
        title: const Text('My Profile'),
        actions: [
          if (user != null && !_isEditing)
            IconButton(
              tooltip: 'Edit profile',
              icon: const Icon(Icons.edit_outlined),
              onPressed: () => setState(() {
                _isEditing = true;
                _error = null;
              }),
            ),
          if (_isEditing)
            TextButton(
              onPressed: _isSaving ? null : _saveProfile,
              child: _isSaving
                  ? const SizedBox.square(
                      dimension: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Text('Save'),
            ),
          if (_isEditing)
            TextButton(
              onPressed: _isSaving
                  ? null
                  : () {
                      if (user != null) _applyUser(user);
                      setState(() => _isEditing = false);
                    },
              child: const Text('Cancel'),
            ),
        ],
      ),
      body: user == null
          ? Center(
              child: _error == null
                  ? const CircularProgressIndicator()
                  : Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error!, textAlign: TextAlign.center),
                        TextButton(
                          onPressed: _loadUser,
                          child: const Text('Retry'),
                        ),
                      ],
                    ),
            )
          : ListView(
              padding: const EdgeInsets.all(24),
              children: [
                Center(
                  child: CircleAvatar(
                    radius: 40,
                    child: Text(
                      (_nameController.text.isEmpty
                              ? '?'
                              : _nameController.text[0])
                          .toUpperCase(),
                      style: Theme.of(context).textTheme.headlineMedium,
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                Center(
                  child: Chip(
                    label: Text(
                      (user['role'] as String? ?? 'student').toUpperCase(),
                    ),
                  ),
                ),
                if (_error != null) ...[
                  const SizedBox(height: 12),
                  Text(
                    _error!,
                    style: TextStyle(
                      color: Theme.of(context).colorScheme.error,
                    ),
                  ),
                ],
                const SizedBox(height: 20),
                TextFormField(
                  controller: _nameController,
                  enabled: _isEditing,
                  decoration: const InputDecoration(
                    labelText: 'Name',
                    prefixIcon: Icon(Icons.person_outline),
                  ),
                ),
                const SizedBox(height: 14),
                TextFormField(
                  initialValue: user['email'] as String? ?? '',
                  enabled: false,
                  decoration: const InputDecoration(
                    labelText: 'Email',
                    prefixIcon: Icon(Icons.email_outlined),
                  ),
                ),
                const SizedBox(height: 14),
                TextFormField(
                  controller: _studentIdController,
                  enabled: _isEditing,
                  decoration: const InputDecoration(
                    labelText: 'Student ID',
                    prefixIcon: Icon(Icons.badge_outlined),
                  ),
                ),
                const SizedBox(height: 28),
                if (user['role'] == 'admin') ...[
                  OutlinedButton.icon(
                    onPressed: () =>
                        Navigator.pushNamed(context, '/students'),
                    icon: const Icon(Icons.groups_outlined),
                    label: const Text('Manage students'),
                  ),
                  const SizedBox(height: 12),
                ],
                OutlinedButton.icon(
                  onPressed: _logout,
                  icon: const Icon(Icons.logout),
                  label: const Text('Sign Out'),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: Theme.of(context).colorScheme.error,
                  ),
                ),
              ],
            ),
    );
  }
}
