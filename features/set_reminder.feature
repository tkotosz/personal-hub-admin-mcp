Feature: Set reminder
  Rules:
    - A reminder is created with the owner's local time zone and stable retry key.

  Scenario: The owner sets a dentist reminder
    When the owner sets a reminder titled "Dentist" for "2027-01-15"
    Then the reminder creation is returned

  Scenario: A reused key with different values is a conflict
    When the owner retries a reminder key with changed details
    Then the reused reminder key is refused as a conflict
