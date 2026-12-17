import 'package:flutter/material.dart';

import '../models/campus_event.dart';

class EventCard extends StatelessWidget {
  const EventCard({
    required this.event,
    required this.isRsvping,
    required this.onRsvp,
    super.key,
  });

  final CampusEvent event;
  final bool isRsvping;
  final VoidCallback onRsvp;

  @override
  Widget build(BuildContext context) {
    final seats = event.seatsAvailable;

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(event.title, style: Theme.of(context).textTheme.titleMedium),
            const SizedBox(height: 8),
            Text(event.description),
            const SizedBox(height: 12),
            _EventDetail(icon: Icons.calendar_today, text: event.date),
            _EventDetail(
              icon: Icons.schedule,
              text: event.timeStart.isEmpty
                  ? 'Time to be announced'
                  : event.timeStart,
            ),
            _EventDetail(
              icon: Icons.location_on_outlined,
              text: event.location,
            ),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: Text(
                    seats == null
                        ? '${event.rsvpCount} attending'
                        : '$seats seats available',
                  ),
                ),
                FilledButton.tonal(
                  onPressed: isRsvping || event.isFull || event.isRsvped
                      ? null
                      : onRsvp,
                  child: isRsvping
                      ? const SizedBox.square(
                          dimension: 18,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : Text(
                          event.isRsvped
                              ? 'Going'
                              : event.isFull
                              ? 'Full'
                              : 'RSVP',
                        ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _EventDetail extends StatelessWidget {
  const _EventDetail({required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        children: [
          Icon(icon, size: 16),
          const SizedBox(width: 8),
          Expanded(child: Text(text)),
        ],
      ),
    );
  }
}
