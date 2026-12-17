import 'package:dio/dio.dart';
import 'package:flutter/material.dart';

import '../models/campus_event.dart';
import '../services/api_error.dart';
import '../services/api_service.dart';
import '../widgets/event_card.dart';
import '../widgets/loading_error_widget.dart';

class EventsScreen extends StatefulWidget {
  const EventsScreen({super.key});

  @override
  State<EventsScreen> createState() => _EventsScreenState();
}

class _EventsScreenState extends State<EventsScreen> {
  List<CampusEvent> _events = const [];
  bool _isLoading = true;
  bool _hasLoaded = false;
  String? _error;
  int? _rsvpingEventId;

  @override
  void initState() {
    super.initState();
    _loadEvents();
  }

  Future<void> _loadEvents() async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final events = await ApiService.instance.getEvents();
      if (!mounted) return;
      setState(() {
        _events = events;
        _hasLoaded = true;
      });
    } on DioException catch (error) {
      if (mounted) setState(() => _error = apiErrorMessage(error));
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  Future<void> _rsvp(CampusEvent event) async {
    setState(() => _rsvpingEventId = event.id);
    try {
      final result = await ApiService.instance.rsvpToEvent(event.id);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(result['event_title'] as String? ?? 'RSVP confirmed.'),
        ),
      );
      await _loadEvents();
    } on DioException catch (error) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(apiErrorMessage(error, fallback: 'RSVP failed.')),
          ),
        );
      }
    } finally {
      if (mounted) setState(() => _rsvpingEventId = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    return LoadingErrorWidget(
      isLoading: _isLoading,
      error: _error,
      hasData: _hasLoaded,
      onRetry: _loadEvents,
      emptyMessage: 'No campus events are scheduled.',
      child: RefreshIndicator(
        onRefresh: _loadEvents,
        child: ListView.builder(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(16),
          itemCount: _events.isEmpty ? 1 : _events.length,
          itemBuilder: (context, index) => _events.isEmpty
              ? const SizedBox(
                  height: 240,
                  child: Center(child: Text('No campus events are scheduled.')),
                )
              : EventCard(
                  event: _events[index],
                  isRsvping: _rsvpingEventId == _events[index].id,
                  onRsvp: () => _rsvp(_events[index]),
                ),
        ),
      ),
    );
  }
}
