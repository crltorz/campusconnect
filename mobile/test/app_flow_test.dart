import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:campusconnect_mobile/main.dart';

void main() {
  testWidgets('fresh launch routes to login', (tester) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const CampusConnectApp());
    await tester.pumpAndSettle();

    expect(find.text('Sign in to your account'), findsOneWidget);
  });

  testWidgets('login form validates before sending a request', (tester) async {
    SharedPreferences.setMockInitialValues({});
    await tester.pumpWidget(const CampusConnectApp());
    await tester.pumpAndSettle();

    await tester.tap(find.text('Log In'));
    await tester.pumpAndSettle();

    expect(find.text('Email is required'), findsOneWidget);
    expect(find.text('Password is required'), findsOneWidget);
  });

  testWidgets('students cannot open student-management routes', (tester) async {
    SharedPreferences.setMockInitialValues({
      'user_data': jsonEncode({'id': 5, 'role': 'student'}),
    });
    await tester.pumpWidget(const CampusConnectApp());
    await tester.pumpAndSettle();

    navigatorKey.currentState!.pushNamed('/students');
    await tester.pumpAndSettle();

    expect(
      find.text('Only administrators can manage student accounts.'),
      findsOneWidget,
    );
    expect(find.text('Add student'), findsNothing);
  });
}
