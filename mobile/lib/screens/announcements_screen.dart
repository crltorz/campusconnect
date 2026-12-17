import 'package:dio/dio.dart';
import 'package:flutter/material.dart';

import '../models/announcement.dart';
import '../services/api_error.dart';
import '../services/api_service.dart';
import '../widgets/announcement_card.dart';
import '../widgets/loading_error_widget.dart';

class AnnouncementsScreen extends StatefulWidget {
  const AnnouncementsScreen({super.key});

  @override
  State<AnnouncementsScreen> createState() => _AnnouncementsScreenState();
}

class _AnnouncementsScreenState extends State<AnnouncementsScreen> {
  List<Announcement> _announcements = const [];
  bool _isLoading = true;
  bool _hasLoaded = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadAnnouncements();
  }

  Future<void> _loadAnnouncements() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final announcements = await ApiService.instance.getAnnouncements();
      if (!mounted) return;
      setState(() {
        _announcements = announcements;
        _hasLoaded = true;
      });
    } on DioException catch (error) {
      if (mounted) setState(() => _error = apiErrorMessage(error));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return LoadingErrorWidget(
      isLoading: _isLoading,
      error: _error,
      hasData: _hasLoaded,
      onRetry: _loadAnnouncements,
      emptyMessage: 'No announcements are available.',
      child: RefreshIndicator(
        onRefresh: _loadAnnouncements,
        child: ListView.builder(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(16),
          itemCount: _announcements.isEmpty ? 1 : _announcements.length,
          itemBuilder: (context, index) => _announcements.isEmpty
              ? const SizedBox(
                  height: 240,
                  child: Center(child: Text('No announcements are available.')),
                )
              : AnnouncementCard(announcement: _announcements[index]),
        ),
      ),
    );
  }
}
