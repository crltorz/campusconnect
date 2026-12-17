import 'package:dio/dio.dart';
import 'package:flutter/material.dart';

import '../models/app_notification.dart';
import '../services/api_error.dart';
import '../services/api_service.dart';
import '../widgets/loading_error_widget.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({this.onUnreadCountChanged, super.key});

  final ValueChanged<int>? onUnreadCountChanged;

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  List<AppNotification> _notifications = const [];
  int _unreadCount = 0;
  bool _isLoading = true;
  bool _hasLoaded = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadNotifications();
  }

  Future<void> _loadNotifications() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final result = await ApiService.instance.getNotifications();
      if (!mounted) return;
      setState(() {
        _notifications = result.notifications;
        _unreadCount = result.unreadCount;
        _hasLoaded = true;
      });
      widget.onUnreadCountChanged?.call(_unreadCount);
    } on DioException catch (error) {
      if (mounted) setState(() => _error = apiErrorMessage(error));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _markAsRead(AppNotification notification) async {
    if (notification.isRead) return;

    try {
      await ApiService.instance.markNotificationRead(notification.id);
      if (!mounted) return;
      setState(() {
        _notifications = _notifications
            .map((item) => item.id == notification.id ? item.markRead() : item)
            .toList();
        _unreadCount = (_unreadCount - 1).clamp(0, 1 << 31);
      });
      widget.onUnreadCountChanged?.call(_unreadCount);
    } on DioException catch (error) {
      if (mounted) {
        _showError(apiErrorMessage(error, fallback: 'Could not mark as read.'));
      }
    }
  }

  Future<void> _delete(AppNotification notification) async {
    try {
      await ApiService.instance.deleteNotification(notification.id);
      if (!mounted) return;
      setState(() {
        _notifications = _notifications
            .where((item) => item.id != notification.id)
            .toList();
        if (!notification.isRead) {
          _unreadCount = (_unreadCount - 1).clamp(0, 1 << 31);
        }
      });
      widget.onUnreadCountChanged?.call(_unreadCount);
    } on DioException catch (error) {
      if (mounted) {
        _showError(
          apiErrorMessage(error, fallback: 'Could not delete notification.'),
        );
      }
    }
  }

  void _showError(String message) {
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(message)));
  }

  @override
  Widget build(BuildContext context) {
    return LoadingErrorWidget(
      isLoading: _isLoading,
      error: _error,
      hasData: _hasLoaded,
      onRetry: _loadNotifications,
      emptyMessage: 'No notifications.',
      child: RefreshIndicator(
        onRefresh: _loadNotifications,
        child: ListView.builder(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(12),
          itemCount: _notifications.isEmpty ? 1 : _notifications.length,
          itemBuilder: (context, index) {
            if (_notifications.isEmpty) {
              return const SizedBox(
                height: 240,
                child: Center(child: Text('No notifications.')),
              );
            }

            final notification = _notifications[index];
            return Card(
              color: notification.isRead
                  ? null
                  : Theme.of(context).colorScheme.primaryContainer,
              child: ListTile(
                leading: Icon(
                  notification.isRead
                      ? Icons.notifications_none
                      : Icons.notifications_active_outlined,
                ),
                title: Text(notification.title),
                subtitle: Text(notification.message),
                onTap: () => _markAsRead(notification),
                trailing: IconButton(
                  tooltip: 'Delete notification',
                  icon: const Icon(Icons.delete_outline),
                  onPressed: () => _delete(notification),
                ),
              ),
            );
          },
        ),
      ),
    );
  }
}
