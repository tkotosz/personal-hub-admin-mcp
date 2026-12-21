Feature: Get agenda
  Rules:
    - Reminders in the requested local date range are listed with overdue state.

  Scenario: The owner checks the next week
    When the owner asks for their agenda from "2026-12-21" through "2026-12-28"
    Then the agenda reply includes the configured local date range

  Scenario: Invalid local date is refused
    When the owner asks for their agenda from "2026-02-30" through "2026-03-01"
    Then the agenda request is refused as invalid input
