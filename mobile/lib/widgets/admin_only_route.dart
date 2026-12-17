import 'package:flutter/material.dart';

import '../services/auth_service.dart';

class AdminOnlyRoute extends StatefulWidget {
  const AdminOnlyRoute({super.key, required this.child});

  final Widget child;

  @override
  State<AdminOnlyRoute> createState() => _AdminOnlyRouteState();
}

class _AdminOnlyRouteState extends State<AdminOnlyRoute> {
  late Future<Map<String, dynamic>?> _userFuture;

  @override
  void initState() {
    super.initState();
    _userFuture = AuthService.instance.getCachedUser();
  }

  void _retry() {
    setState(() => _userFuture = AuthService.instance.getCachedUser());
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<Map<String, dynamic>?>(
      future: _userFuture,
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const Scaffold(
            body: Center(child: CircularProgressIndicator()),
          );
        }

        if (snapshot.hasError) {
          return Scaffold(
            appBar: AppBar(title: const Text('Student management')),
            body: Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text('Unable to verify administrator access.'),
                  const SizedBox(height: 12),
                  FilledButton(
                    onPressed: _retry,
                    child: const Text('Try again'),
                  ),
                ],
              ),
            ),
          );
        }

        if (snapshot.data?['role'] != 'admin') {
          return Scaffold(
            appBar: AppBar(title: const Text('Access denied')),
            body: const Center(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Text(
                  'Only administrators can manage student accounts.',
                  textAlign: TextAlign.center,
                ),
              ),
            ),
          );
        }

        return widget.child;
      },
    );
  }
}
